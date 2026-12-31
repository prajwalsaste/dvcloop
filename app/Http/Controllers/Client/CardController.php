<?php

namespace App\Http\Controllers\Client;

use App\Models\AuditLog;
use App\Models\CardContact;
use App\Models\CardMedia;
use App\Models\CardSection;
use App\Models\CardService;
use App\Models\CardSocialLink;
use App\Models\DigitalCard;
use App\Models\Template;
use App\Services\Card\CardCacheService;
use App\Services\Card\CardSnapshotService;
use App\Services\Media\ImageOptimizationService;
use App\Services\SmartLink\SmartLinkResolver;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class CardController extends ClientBaseController
{
    public const VALID_POSITIONS = [
        'center 12%',
        'center 20%',
        'center center',
        'center 75%',
        'left center',
        'right center',
    ];

    public function index(Request $request): View
    {
        $tenant = $this->currentTenant($request);
        $cards = $tenant->digitalCards()->with('template')->latest('updated_at')->paginate(12);
        $templates = Template::query()->where('is_active', true)->orderBy('sort_order')->get();

        return view('client.cards.index', compact('tenant', 'cards', 'templates'));
    }

    public function templates(Request $request): View
    {
        $tenant = $this->currentTenant($request);
        $templates = Template::query()->where('is_active', true)->orderBy('sort_order')->get();
        $cards = $tenant->digitalCards()->with('template')->orderBy('id')->get();
        $activeCard = $request->query('card_id')
            ? $cards->firstWhere('id', (int) $request->query('card_id'))
            : $cards->first();

        return view('client.templates.index', compact('tenant', 'templates', 'cards', 'activeCard'));
    }

    public function store(Request $request, SubscriptionService $subService): RedirectResponse
    {
        $tenant = $this->currentTenant($request);
        if (!$request->user()->isSuperAdmin() && !$subService->canCreateCard($tenant)) {
            return back()->withErrors(['limit' => 'Your current plan limit for digital visiting cards has been reached or does not include cards.']);
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'designation' => ['nullable', 'string', 'max:160'],
            'company_name' => ['nullable', 'string', 'max:160'],
            'template_id' => ['required', 'exists:templates,id'],
            'slug' => ['nullable', 'string', 'max:100', 'alpha_dash', 'unique:digital_cards,slug'],
        ]);

        $slug = $validated['slug'] ?? $this->uniqueSlug($validated['full_name']);
        $template = Template::findOrFail($validated['template_id']);

        $card = DB::transaction(function () use ($tenant, $template, $validated, $slug) {
            $card = DigitalCard::create([
                'tenant_id' => $tenant->id,
                'template_id' => $template->id,
                'slug' => strtolower($slug),
                'status' => 'DRAFT',
                'full_name' => $validated['full_name'],
                'designation' => $validated['designation'] ?? null,
                'company_name' => $validated['company_name'] ?? $tenant->name,
                'tagline' => 'DIGITAL BUSINESS CARD',
                'services_heading' => 'Services',
                'about_heading' => 'About My Company',
                'work_heading' => 'Work & Insights',
                'connect_heading' => 'Connect With Me',
                'consultation_label' => 'Book a Consultation',
            ]);

            $sections = [
                ['hero', 'Hero Profile', 1],
                ['actions', 'Quick Actions', 2],
                ['feature_tiles', 'Feature Tiles', 3],
                ['services', 'Services & Products', 4],
                ['about', 'About Company', 5],
                ['gallery', 'Work & Insights Gallery', 6],
                ['enquiry', 'Send Enquiry', 7],
                ['socials', 'Social Footer', 8],
            ];
            foreach ($sections as [$key, $label, $order]) {
                CardSection::create([
                    'digital_card_id' => $card->id,
                    'tenant_id' => $tenant->id,
                    'section_key' => $key,
                    'label' => $label,
                    'is_enabled' => true,
                    'sort_order' => $order,
                ]);
            }

            if ($tenant->phone) {
                CardContact::create(['digital_card_id' => $card->id, 'tenant_id' => $tenant->id, 'type' => 'PHONE', 'label' => 'Call', 'value' => $tenant->phone, 'is_primary' => true, 'sort_order' => 1]);
            }
            if ($tenant->email) {
                CardContact::create(['digital_card_id' => $card->id, 'tenant_id' => $tenant->id, 'type' => 'EMAIL', 'label' => 'Email', 'value' => $tenant->email, 'is_primary' => true, 'sort_order' => 2]);
            }

            return $card;
        });

        AuditLog::record('card.created', $card, $tenant->id);

        return redirect()->route('client.cards.edit', $card)->with('status', 'Digital visiting card created as draft.');
    }

    public function edit(Request $request, DigitalCard $card): View
    {
        Gate::authorize('update', $card);
        $card->load(['template', 'contacts', 'socialLinks', 'services', 'galleryMedia', 'sections', 'tenant', 'smartLinks']);
        $templates = Template::query()->where('is_active', true)->orderBy('sort_order')->get();
        $tenant = $card->tenant;
        $maxUploadLabel = ImageOptimizationService::serverMaxUploadLabel();
        $maxUploadBytes = ImageOptimizationService::serverMaxUploadBytes();
        $isAdmin = $request->user()->isSuperAdmin();

        return view('client.cards.edit', compact('card', 'templates', 'tenant', 'maxUploadLabel', 'maxUploadBytes', 'isAdmin'));
    }

    public function update(
        Request $request,
        DigitalCard $card,
        SmartLinkResolver $urlValidator,
        CardSnapshotService $snapshots,
        ImageOptimizationService $images
    ): RedirectResponse|JsonResponse {
        Gate::authorize('update', $card);

        $validated = $request->validate([
            'template_id' => ['required', 'exists:templates,id'],
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:digital_cards,slug,' . $card->id],
            'full_name' => ['required', 'string', 'max:120'],
            'designation' => ['nullable', 'string', 'max:160'],
            'company_name' => ['nullable', 'string', 'max:160'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'company_description' => ['nullable', 'string', 'max:1200'],
            'about_heading' => ['nullable', 'string', 'max:80'],
            'about_cta_label' => ['nullable', 'string', 'max:60'],
            'about_cta_url' => ['nullable', 'string', 'max:500'],
            'services_heading' => ['nullable', 'string', 'max:80'],
            'work_heading' => ['nullable', 'string', 'max:80'],
            'connect_heading' => ['nullable', 'string', 'max:80'],
            'consultation_label' => ['nullable', 'string', 'max:80'],
            'consultation_url' => ['nullable', 'string', 'max:500'],
            'consultation_description' => ['nullable', 'string', 'max:200'],
            'services_tile_description' => ['nullable', 'string', 'max:200'],
            'google_review_url' => ['nullable', 'string', 'max:500'],
            'website_url' => ['nullable', 'string', 'max:500'],
            'location_label' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'google_maps_url' => ['nullable', 'string', 'max:500'],
            'custom_cta_label' => ['nullable', 'string', 'max:60'],
            'custom_cta_url' => ['nullable', 'string', 'max:500'],
            'profile_photo_position' => ['nullable', 'in:' . implode(',', self::VALID_POSITIONS)],
            'cover_photo_position' => ['nullable', 'in:' . implode(',', self::VALID_POSITIONS)],
            'primary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'background_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'text_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'phone' => ['nullable', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:160'],
            'services' => ['nullable', 'array', 'max:16'],
            'services.*.item_type' => ['nullable', 'in:service,product'],
            'services.*.title' => ['required_with:services', 'string', 'max:100'],
            'services.*.description' => ['nullable', 'string', 'max:500'],
            'services.*.price' => ['nullable', 'string', 'max:60'],
            'services.*.image_path' => ['nullable', 'string', 'max:500'],
            'services.*.image_fit' => ['nullable', 'in:cover,contain'],
            'services.*.image_position' => ['nullable', 'in:' . implode(',', array_keys(CardService::VALID_POSITIONS))],
            'services.*.url' => ['nullable', 'string', 'max:500'],
            'services.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'services.*.is_active' => ['nullable', 'boolean'],
            'services_present' => ['nullable', 'boolean'],
            'socials' => ['nullable', 'array', 'max:14'],
            'socials.*.platform' => ['required_with:socials', 'string', 'in:' . implode(',', array_keys(\App\Models\CardSocialLink::PLATFORMS))],
            'socials.*.label' => ['required_with:socials', 'string', 'max:60'],
            'socials.*.url' => ['required_with:socials', 'string', 'max:500'],
            'socials.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'socials.*.is_active' => ['nullable', 'boolean'],
            'socials_present' => ['nullable', 'boolean'],
            'sections' => ['nullable', 'array'],
            'sections.*.section_key' => ['required_with:sections', 'string', 'max:40'],
            'sections.*.is_enabled' => ['nullable', 'boolean'],
            'sections.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:99'],
            'profile_photo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'cover_photo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'company_logo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'about_photo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'action' => ['nullable', 'in:save_draft,publish'],
        ]);

        // Sanitize all URLs through strict protocol allowlist
        foreach (['about_cta_url', 'consultation_url', 'google_review_url', 'website_url', 'google_maps_url', 'custom_cta_url'] as $urlField) {
            if (!empty($validated[$urlField])) {
                $safe = $urlValidator->validateSafeUrl($validated[$urlField]);
                if ($safe === null) {
                    return back()->withErrors([$urlField => 'Please enter a valid http:// or https:// URL.'])->withInput();
                }
                $validated[$urlField] = $safe;
            }
        }

        // Process optional inline photo uploads immediately so nothing selected is ever lost
        $tenant = $card->tenant;
        $inlineMap = [
            'profile_photo_file' => ['collection' => 'profile', 'column' => 'profile_photo_path'],
            'cover_photo_file' => ['collection' => 'cover', 'column' => 'cover_photo_path'],
            'company_logo_file' => ['collection' => 'logo', 'column' => 'company_logo_path'],
            'about_photo_file' => ['collection' => 'about', 'column' => 'about_photo_path'],
        ];
        try {
            foreach ($inlineMap as $inputName => $cfg) {
                if ($request->hasFile($inputName)) {
                    $result = $images->storeOptimized($request->file($inputName), $tenant, $cfg['collection']);
                    $old = $card->{$cfg['column']};
                    $card->{$cfg['column']} = $result['path'];
                    $card->save();
                    $images->deleteStoredPath($old, $tenant);
                }
            }
        } catch (RuntimeException $e) {
            return back()->withErrors(['image' => $e->getMessage()])->withInput();
        }

        $previousSlug = $card->slug;
        $action = $validated['action'] ?? 'save_draft';

        // Validate each social link URL strictly against its chosen platform
        $socialsInput = [];
        foreach (array_values($validated['socials'] ?? []) as $idx => $s) {
            $platform = (string) ($s['platform'] ?? 'custom');
            $check = $urlValidator->validatePlatformUrl($platform, $s['url'] ?? '');
            if (!$check['ok']) {
                return back()->withErrors(["socials.{$idx}.url" => $check['error']])->withInput();
            }
            $socialsInput[] = [
                'platform' => $platform,
                'label' => $s['label'] ?? (\App\Models\CardSocialLink::PLATFORMS[$platform] ?? 'Link'),
                'url' => $check['url'],
                'sort_order' => (int) ($s['sort_order'] ?? ($idx + 1)),
                'is_active' => array_key_exists('is_active', $s) ? (bool) $s['is_active'] : true,
            ];
        }
        usort($socialsInput, fn ($a, $b) => $a['sort_order'] <=> $b['sort_order']);

        $servicesInput = [];
        foreach (array_values($validated['services'] ?? []) as $idx => $s) {
            $safeServiceUrl = null;
            if (!empty($s['url'])) {
                $safeServiceUrl = $urlValidator->validateSafeUrl($s['url']);
                if (!$safeServiceUrl) {
                    return back()->withErrors(["services.{$idx}.url" => 'Service link must start with https:// or http://.'])->withInput();
                }
            }
            $servicesInput[] = [
                'item_type' => in_array(($s['item_type'] ?? 'service'), ['service', 'product'], true) ? $s['item_type'] : 'service',
                'title' => $s['title'] ?? '',
                'description' => $s['description'] ?? null,
                'price' => isset($s['price']) && trim($s['price']) !== '' ? trim($s['price']) : null,
                'image_path' => !empty($s['image_path']) ? $s['image_path'] : null,
                'image_fit' => in_array(($s['image_fit'] ?? 'cover'), ['cover', 'contain'], true) ? ($s['image_fit'] ?? 'cover') : 'cover',
                'image_position' => array_key_exists(($s['image_position'] ?? 'center center'), CardService::VALID_POSITIONS) ? ($s['image_position'] ?? 'center center') : 'center center',
                'url' => $safeServiceUrl,
                'sort_order' => (int) ($s['sort_order'] ?? ($idx + 1)),
                'is_active' => array_key_exists('is_active', $s) ? (bool) $s['is_active'] : true,
            ];
        }
        usort($servicesInput, fn ($a, $b) => $a['sort_order'] <=> $b['sort_order']);

        $draftData = [
            'template_id' => (int) $validated['template_id'],
            'slug' => $validated['slug'],
            'fields' => collect($validated)->only(CardSnapshotService::EDITABLE_FIELDS)->all(),
            'contacts' => [
                'PHONE' => $validated['phone'] ?? null,
                'WHATSAPP' => $validated['whatsapp'] ?? null,
                'EMAIL' => $validated['email'] ?? null,
            ],
            'services_present' => $request->boolean('services_present') || !empty($servicesInput),
            'services' => $servicesInput,
            'socials_present' => $request->boolean('socials_present') || !empty($socialsInput),
            'socials' => $socialsInput,
            'sections' => array_values($validated['sections'] ?? []),
        ];

        if ($action === 'publish' || $card->status === 'DRAFT') {
            DB::transaction(function () use ($card, $draftData, $action, $request, $snapshots) {
                $card->fill($draftData['fields']);
                $card->template_id = $draftData['template_id'];
                $card->slug = $draftData['slug'];
                $card->draft_payload = null;
                $card->has_unpublished_changes = false;

                if ($action === 'publish') {
                    $card->status = 'PUBLISHED';
                    $card->published_at = now();
                    $card->current_revision = $card->current_revision + 1;
                }
                $card->save();

                // Sync contacts
                $card->contacts()->delete();
                $order = 1;
                foreach ($draftData['contacts'] as $type => $val) {
                    if ($val !== null && trim($val) !== '') {
                        CardContact::create([
                            'digital_card_id' => $card->id,
                            'tenant_id' => $card->tenant_id,
                            'type' => $type,
                            'label' => ucfirst(strtolower($type)),
                            'value' => trim($val),
                            'is_primary' => true,
                            'sort_order' => $order++,
                            'is_active' => true,
                        ]);
                    }
                }

                // Sync services & products (allows removing all items cleanly too)
                if ($draftData['services_present']) {
                    $card->services()->delete();
                    foreach ($draftData['services'] as $i => $sv) {
                        if (trim($sv['title']) === '') {
                            continue;
                        }
                        CardService::create([
                            'digital_card_id' => $card->id,
                            'tenant_id' => $card->tenant_id,
                            'item_type' => $sv['item_type'] ?? 'service',
                            'title' => $sv['title'],
                            'description' => $sv['description'],
                            'price' => $sv['price'] ?? null,
                            'image_path' => $sv['image_path'],
                            'image_fit' => $sv['image_fit'] ?? 'cover',
                            'image_position' => $sv['image_position'] ?? 'center center',
                            'url' => $sv['url'],
                            'sort_order' => (int) ($sv['sort_order'] ?? ($i + 1)),
                            'is_active' => array_key_exists('is_active', $sv) ? (bool) $sv['is_active'] : true,
                        ]);
                    }
                }

                // Sync socials (allows removing all items cleanly too)
                if ($draftData['socials_present']) {
                    $card->socialLinks()->delete();
                    foreach ($draftData['socials'] as $i => $so) {
                        CardSocialLink::create([
                            'digital_card_id' => $card->id,
                            'tenant_id' => $card->tenant_id,
                            'platform' => $so['platform'],
                            'label' => $so['label'],
                            'url' => $so['url'],
                            'sort_order' => (int) ($so['sort_order'] ?? ($i + 1)),
                            'is_active' => array_key_exists('is_active', $so) ? (bool) $so['is_active'] : true,
                        ]);
                    }
                }

                // Sync section visibility & ordering
                if (!empty($draftData['sections'])) {
                    foreach ($draftData['sections'] as $sec) {
                        CardSection::query()
                            ->where('digital_card_id', $card->id)
                            ->where('section_key', $sec['section_key'])
                            ->update([
                                'is_enabled' => !empty($sec['is_enabled']),
                                'sort_order' => (int) ($sec['sort_order'] ?? 0),
                            ]);
                    }
                }

                $snapshots->recordRevision($card, $action === 'publish' ? 'PUBLISHED' : 'DRAFT', $request->user()->id);
            });

            app(CardCacheService::class)->forgetCard($card, $previousSlug);
            AuditLog::record($action === 'publish' ? 'card.published' : 'card.draft_saved', $card, $card->tenant_id);

            $msg = $action === 'publish' ? 'Card published live! Your public URL is updated.' : 'Changes saved as draft.';
        } else {
            // Card is currently PUBLISHED and user chose "Save Draft" — keep live card untouched!
            $card->draft_payload = $draftData;
            $card->has_unpublished_changes = true;
            $card->save();
            AuditLog::record('card.draft_saved', $card, $card->tenant_id);
            $msg = 'Draft saved. Your live card stays unchanged until you click Publish Card.';
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $msg]);
        }

        return redirect()->route('client.cards.edit', $card)->with('status', $msg);
    }

    public function publish(Request $request, DigitalCard $card, CardCacheService $cache, CardSnapshotService $snapshots): RedirectResponse
    {
        Gate::authorize('publish', $card);

        DB::transaction(function () use ($card, $request, $snapshots) {
            if ($card->draft_payload) {
                $d = $card->draft_payload;
                $card->fill($d['fields'] ?? []);
                if (!empty($d['template_id'])) {
                    $card->template_id = (int) $d['template_id'];
                }
                if (!empty($d['slug'])) {
                    $card->slug = $d['slug'];
                }
                if (isset($d['contacts'])) {
                    $card->contacts()->delete();
                    $order = 1;
                    foreach ($d['contacts'] as $type => $val) {
                        if ($val !== null && trim($val) !== '') {
                            CardContact::create([
                                'digital_card_id' => $card->id,
                                'tenant_id' => $card->tenant_id,
                                'type' => $type,
                                'label' => ucfirst(strtolower($type)),
                                'value' => trim($val),
                                'is_primary' => true,
                                'sort_order' => $order++,
                                'is_active' => true,
                            ]);
                        }
                    }
                }
                if (!empty($d['services_present'])) {
                    $card->services()->delete();
                    foreach ($d['services'] ?? [] as $i => $sv) {
                        if (trim($sv['title'] ?? '') === '') {
                            continue;
                        }
                        CardService::create([
                            'digital_card_id' => $card->id,
                            'tenant_id' => $card->tenant_id,
                            'item_type' => $sv['item_type'] ?? 'service',
                            'title' => $sv['title'],
                            'description' => $sv['description'] ?? null,
                            'price' => $sv['price'] ?? null,
                            'image_path' => $sv['image_path'] ?? null,
                            'image_fit' => $sv['image_fit'] ?? 'cover',
                            'image_position' => $sv['image_position'] ?? 'center center',
                            'url' => $sv['url'] ?? null,
                            'sort_order' => (int) ($sv['sort_order'] ?? ($i + 1)),
                            'is_active' => array_key_exists('is_active', $sv) ? (bool) $sv['is_active'] : true,
                        ]);
                    }
                }
                if (!empty($d['socials_present'])) {
                    $card->socialLinks()->delete();
                    foreach ($d['socials'] ?? [] as $i => $so) {
                        CardSocialLink::create([
                            'digital_card_id' => $card->id,
                            'tenant_id' => $card->tenant_id,
                            'platform' => $so['platform'],
                            'label' => $so['label'],
                            'url' => $so['url'],
                            'sort_order' => (int) ($so['sort_order'] ?? ($i + 1)),
                            'is_active' => array_key_exists('is_active', $so) ? (bool) $so['is_active'] : true,
                        ]);
                    }
                }
                if (!empty($d['sections'])) {
                    foreach ($d['sections'] as $sec) {
                        CardSection::query()
                            ->where('digital_card_id', $card->id)
                            ->where('section_key', $sec['section_key'])
                            ->update([
                                'is_enabled' => !empty($sec['is_enabled']),
                                'sort_order' => (int) ($sec['sort_order'] ?? 0),
                            ]);
                    }
                }
                $card->draft_payload = null;
            }
            $card->has_unpublished_changes = false;
            $card->status = 'PUBLISHED';
            $card->published_at = now();
            $card->current_revision = $card->current_revision + 1;
            $card->save();

            $snapshots->recordRevision($card, 'PUBLISHED', $request->user()->id);
        });

        $cache->forgetCard($card);
        AuditLog::record('card.published', $card, $card->tenant_id);

        return back()->with('status', 'Card published live successfully!');
    }

    public function switchTemplate(Request $request, DigitalCard $card, CardCacheService $cache): RedirectResponse
    {
        Gate::authorize('update', $card);

        $validated = $request->validate([
            'template_id' => ['required', 'exists:templates,id'],
            'reset_colors' => ['nullable', 'boolean'],
        ]);

        $template = Template::findOrFail($validated['template_id']);
        $card->template_id = $template->id;

        if (!empty($validated['reset_colors'])) {
            $card->primary_color = null;
            $card->secondary_color = null;
            $card->accent_color = null;
            $card->background_color = null;
            $card->text_color = null;
        }

        $card->save();
        $cache->forgetCard($card);

        AuditLog::record('card.template_switched', $card, $card->tenant_id, ['template' => $template->key]);

        return back()->with('status', "Switched to {$template->name} template. All saved content was preserved.");
    }

    public function resetColors(DigitalCard $card, CardCacheService $cache): RedirectResponse
    {
        Gate::authorize('update', $card);

        $card->forceFill([
            'primary_color' => null,
            'secondary_color' => null,
            'accent_color' => null,
            'background_color' => null,
            'text_color' => null,
        ])->save();

        $cache->forgetCard($card);

        return back()->with('status', 'Template colors reset to defaults.');
    }

    public function uploadMedia(Request $request, DigitalCard $card, ImageOptimizationService $images, CardCacheService $cache): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $card);

        if (!$request->hasFile('image')) {
            $msg = 'No image file received. Check that the file is under ' . ImageOptimizationService::serverMaxUploadLabel() . '.';
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 422)
                : back()->withErrors(['image' => $msg]);
        }

        $file = $request->file('image');
        if (!$file->isValid()) {
            $msg = ImageOptimizationService::uploadErrorMessage($file->getError());
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 422)
                : back()->withErrors(['image' => $msg]);
        }

        $validated = $request->validate([
            'collection' => ['required', 'in:profile,cover,logo,about,gallery,service,product'],
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'alt_text' => ['nullable', 'string', 'max:160'],
            'service_id' => ['nullable', 'integer'],
        ], [
            'image.mimes' => 'Only JPG, PNG, and WebP images are allowed.',
            'image.max' => 'Image must be 8 MB or smaller.',
        ]);

        $tenant = $card->tenant;
        $col = $validated['collection'];

        try {
            $result = $images->storeOptimized($file, $tenant, $col);
        } catch (RuntimeException $e) {
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $e->getMessage()], 422)
                : back()->withErrors(['image' => $e->getMessage()]);
        }

        $oldPath = null;
        if ($col === 'profile') {
            $oldPath = $card->profile_photo_path;
            $card->update(['profile_photo_path' => $result['path']]);
        } elseif ($col === 'cover') {
            $oldPath = $card->cover_photo_path;
            $card->update(['cover_photo_path' => $result['path']]);
        } elseif ($col === 'logo') {
            $oldPath = $card->company_logo_path;
            $card->update(['company_logo_path' => $result['path']]);
        } elseif ($col === 'about') {
            $oldPath = $card->about_photo_path;
            $card->update(['about_photo_path' => $result['path']]);
        } elseif (in_array($col, ['service', 'product'], true)) {
            if (!empty($validated['service_id'])) {
                $service = $card->services()->findOrFail($validated['service_id']);
                $oldPath = $service->image_path;
                $service->update(['image_path' => $result['path']]);
            }
        } else {
            $media = CardMedia::create([
                'digital_card_id' => $card->id,
                'tenant_id' => $tenant->id,
                'collection' => 'gallery',
                'path' => $result['path'],
                'thumb_path' => $result['thumb_path'],
                'alt_text' => $validated['alt_text'] ?? $card->full_name,
                'width' => $result['width'],
                'height' => $result['height'],
                'mime_type' => $result['mime_type'],
                'file_size' => $result['file_size'],
                'sort_order' => ((int) $card->galleryMedia()->max('sort_order')) + 1,
            ]);
            $result['media_id'] = $media->id;
        }

        // Safely remove previous unreferenced file AFTER DB column is updated
        if ($oldPath) {
            $images->deleteStoredPath($oldPath, $tenant);
        }

        $cache->forgetCard($card);
        AuditLog::record('card.media_uploaded', $card, $card->tenant_id, ['collection' => $col]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'path' => $result['path'],
                'thumb_path' => $result['thumb_path'],
                'media_id' => $result['media_id'] ?? null,
                'delete_url' => !empty($result['media_id']) ? route('client.cards.media.delete', [$card->id, $result['media_id']]) : null,
                'size_kb' => round($result['file_size'] / 1024, 1),
                'message' => ucfirst($col) . ' image uploaded & optimized as WebP (' . round($result['file_size'] / 1024, 1) . ' KB).',
            ]);
        }

        return back()->with('status', ucfirst($col) . ' image uploaded, resized, and optimized as WebP.');
    }

    public function removeMediaSlot(Request $request, DigitalCard $card, ImageOptimizationService $images, CardCacheService $cache): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $card);

        $validated = $request->validate([
            'collection' => ['required', 'in:profile,cover,logo,about,service'],
            'service_id' => ['nullable', 'integer'],
        ]);

        $tenant = $card->tenant;
        $col = $validated['collection'];
        $oldPath = null;

        if ($col === 'profile') {
            $oldPath = $card->profile_photo_path;
            $card->update(['profile_photo_path' => null]);
        } elseif ($col === 'cover') {
            $oldPath = $card->cover_photo_path;
            $card->update(['cover_photo_path' => null]);
        } elseif ($col === 'logo') {
            $oldPath = $card->company_logo_path;
            $card->update(['company_logo_path' => null]);
        } elseif ($col === 'about') {
            $oldPath = $card->about_photo_path;
            $card->update(['about_photo_path' => null]);
        } elseif ($col === 'service' && !empty($validated['service_id'])) {
            $service = $card->services()->findOrFail($validated['service_id']);
            $oldPath = $service->image_path;
            $service->update(['image_path' => null]);
        }

        if ($oldPath) {
            $images->deleteStoredPath($oldPath, $tenant);
        }

        $cache->forgetCard($card);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => ucfirst($col) . ' image removed.']);
        }

        return back()->with('status', ucfirst($col) . ' image removed.');
    }

    public function deleteMedia(DigitalCard $card, CardMedia $media, ImageOptimizationService $images, CardCacheService $cache): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $card);
        if ($media->digital_card_id !== $card->id || $media->tenant_id !== $card->tenant_id) {
            abort(403);
        }

        $tenant = $card->tenant;
        $path = $media->path;
        $thumb = $media->thumb_path;
        $media->delete();

        $images->deleteStoredPath($path, $tenant);
        if ($thumb && $thumb !== $path) {
            $images->deleteStoredPath($thumb, $tenant);
        }
        $cache->forgetCard($card);

        if (request()->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Gallery image removed.']);
        }

        return back()->with('status', 'Gallery image removed.');
    }

    public function preview(Request $request, DigitalCard $card): View
    {
        Gate::authorize('view', $card);
        $card->load(['template', 'contacts', 'socialLinks', 'services', 'galleryMedia', 'sections']);

        // Clone in-memory for non-destructive draft preview inside editor
        $displayCard = clone $card;
        if ($request->boolean('draft') && $card->draft_payload) {
            $d = $card->draft_payload;
            $displayCard->fill($d['fields'] ?? []);
            if (!empty($d['slug'])) {
                $displayCard->slug = $d['slug'];
            }
            if (isset($d['contacts'])) {
                $contacts = collect();
                foreach ($d['contacts'] as $type => $val) {
                    if ($val !== null && trim($val) !== '') {
                        $contacts->push(new CardContact([
                            'type' => $type,
                            'label' => ucfirst(strtolower($type)),
                            'value' => trim($val),
                            'is_primary' => true,
                            'is_active' => true,
                        ]));
                    }
                }
                $displayCard->setRelation('contacts', $contacts);
                $displayCard->setRelation('activeContacts', $contacts);
            }
            if (!empty($d['services_present'])) {
                $svsAll = collect($d['services'] ?? [])->map(fn ($sv) => new CardService(array_merge($sv, ['is_active' => array_key_exists('is_active', $sv) ? (bool) $sv['is_active'] : true])));
                $svsActive = $svsAll->where('is_active', true)->values();
                $displayCard->setRelation('services', $svsAll);
                $displayCard->setRelation('activeServices', $svsActive);
            }
            if (!empty($d['socials_present'])) {
                $sosAll = collect($d['socials'] ?? [])->map(fn ($so) => new CardSocialLink(array_merge($so, ['is_active' => array_key_exists('is_active', $so) ? (bool) $so['is_active'] : true])));
                $sosActive = $sosAll->where('is_active', true)->values();
                $displayCard->setRelation('socialLinks', $sosAll);
                $displayCard->setRelation('activeSocialLinks', $sosActive);
            }
            if (!empty($d['sections'])) {
                $secMap = collect($d['sections'])->keyBy('section_key');
                $secs = $card->sections->map(function ($sec) use ($secMap) {
                    $override = $secMap->get($sec->section_key);
                    $copy = clone $sec;
                    if ($override) {
                        $copy->is_enabled = !empty($override['is_enabled']);
                        $copy->sort_order = (int) ($override['sort_order'] ?? $copy->sort_order);
                    }
                    return $copy;
                })->sortBy('sort_order')->values();
                $displayCard->setRelation('sections', $secs);
            }
        }

        $requestedKey = $request->query('template');
        $draftTplKey = $request->boolean('draft') && !empty($card->draft_payload['template_id'])
            ? Template::where('id', $card->draft_payload['template_id'])->value('key')
            : null;
        $templateKey = in_array($requestedKey, ['prestige', 'elite', 'nova'], true)
            ? $requestedKey
            : ($draftTplKey ?: ($card->template?->key ?? 'prestige'));

        $palette = $requestedKey && $requestedKey !== $card->template?->key
            ? (Template::where('key', $templateKey)->value('default_palette') ?? $displayCard->effectivePalette())
            : $displayCard->effectivePalette();

        return view("templates.{$templateKey}.card", [
            'card' => $displayCard,
            'isPreview' => true,
            'palette' => $palette,
        ]);
    }

    public function destroy(DigitalCard $card, CardCacheService $cache): RedirectResponse
    {
        Gate::authorize('delete', $card);
        $slug = $card->slug;
        $card->delete();
        $cache->forget($slug);
        AuditLog::record('card.deleted', $card, $card->tenant_id);

        return redirect()->route('client.cards.index')->with('status', 'Digital card removed.');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'card';
        $slug = $base;
        $i = 2;
        while (DigitalCard::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }
}
