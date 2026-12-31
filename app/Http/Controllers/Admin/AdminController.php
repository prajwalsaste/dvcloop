<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CardContact;
use App\Models\CardSection;
use App\Models\DailyAnalytics;
use App\Models\DigitalCard;
use App\Models\Membership;
use App\Models\NfcDevice;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\SmartLink;
use App\Models\Subscription;
use App\Models\SubscriptionItem;
use App\Models\Template;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Analytics\AnalyticsService;
use App\Services\Card\CardCacheService;
use App\Services\SmartLink\SmartLinkResolver;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(AnalyticsService $analytics): View
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();

        $metrics = [
            'total_clients' => Tenant::count(),
            'active_cards' => DigitalCard::where('status', 'PUBLISHED')->count(),
            'active_nfc' => NfcDevice::where('status', 'ACTIVE')->count(),
            'today_interactions' => (int) DailyAnalytics::where('date', $today)->sum('count'),
            'monthly_interactions' => (int) DailyAnalytics::where('date', '>=', $monthStart)->sum('count'),
            'active_subscriptions' => Subscription::where('status', 'ACTIVE')
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
                ->count(),
            'expiring_subscriptions' => Subscription::where('status', 'ACTIVE')
                ->whereNotNull('ends_at')
                ->whereBetween('ends_at', [now(), now()->addDays(30)])
                ->count(),
        ];

        $summary = $analytics->summaryForTenant(null, 14);
        $recentClients = Tenant::with(['latestSubscription.plan', 'digitalCards'])
            ->latest()
            ->take(6)
            ->get();
        $expiringSubs = Subscription::with(['tenant', 'plan'])
            ->where('status', 'ACTIVE')
            ->whereNotNull('ends_at')
            ->whereBetween('ends_at', [now(), now()->addDays(30)])
            ->orderBy('ends_at')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('metrics', 'summary', 'recentClients', 'expiringSubs'));
    }

    // ---- Clients ----
    public function clients(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $clients = Tenant::query()
            ->with(['latestSubscription.plan', 'digitalCards.template', 'smartLinks', 'nfcDevices'])
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('contact_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            }))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.clients.index', compact('clients', 'q', 'status'));
    }

    public function editClient(Tenant $tenant): View
    {
        $tenant->load(['users', 'digitalCards.template', 'latestSubscription.plan']);
        return view('admin.clients.edit', compact('tenant'));
    }

    public function updateClient(Request $request, Tenant $tenant, CardCacheService $cache): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'contact_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'url', 'max:255'],
            'industry' => ['nullable', 'string', 'max:120'],
            'storage_limit_mb' => ['required', 'integer', 'min:10', 'max:5000'],
            'status' => ['required', 'in:ACTIVE,SUSPENDED,INACTIVE'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $tenant->update($validated);
        foreach ($tenant->digitalCards as $card) {
            $cache->forgetCard($card);
        }

        AuditLog::record('tenant.updated', $tenant, $tenant->id);

        return redirect()->route('admin.clients.index')->with('status', "Client {$tenant->name} updated.");
    }

    public function createCardForClient(Request $request, Tenant $tenant): RedirectResponse
    {
        $template = Template::where('is_active', true)->orderBy('sort_order')->firstOrFail();
        $baseSlug = Str::slug($tenant->contact_name ?: $tenant->name) ?: 'card';
        $slug = $baseSlug;
        $i = 2;
        while (DigitalCard::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$i}";
            $i++;
        }

        $card = DB::transaction(function () use ($tenant, $template, $slug) {
            $card = DigitalCard::create([
                'tenant_id' => $tenant->id,
                'template_id' => $template->id,
                'slug' => $slug,
                'status' => 'DRAFT',
                'full_name' => $tenant->contact_name ?: $tenant->name,
                'company_name' => $tenant->name,
                'tagline' => 'DIGITAL BUSINESS CARD',
                'services_heading' => 'Services',
                'about_heading' => 'About My Company',
                'work_heading' => 'Work & Insights',
                'connect_heading' => 'Connect With Me',
                'consultation_label' => 'Book a Consultation',
                'website_url' => $tenant->website,
            ]);

            if ($tenant->phone) {
                CardContact::create(['digital_card_id' => $card->id, 'tenant_id' => $tenant->id, 'type' => 'PHONE', 'label' => 'Call', 'value' => $tenant->phone, 'is_primary' => true, 'sort_order' => 1]);
                CardContact::create(['digital_card_id' => $card->id, 'tenant_id' => $tenant->id, 'type' => 'WHATSAPP', 'label' => 'WhatsApp', 'value' => $tenant->phone, 'is_primary' => true, 'sort_order' => 2]);
            }
            if ($tenant->email) {
                CardContact::create(['digital_card_id' => $card->id, 'tenant_id' => $tenant->id, 'type' => 'EMAIL', 'label' => 'Email', 'value' => $tenant->email, 'is_primary' => true, 'sort_order' => 3]);
            }

            foreach (['hero', 'actions', 'feature_tiles', 'services', 'about', 'gallery', 'enquiry', 'socials'] as $idx => $key) {
                CardSection::create([
                    'digital_card_id' => $card->id,
                    'tenant_id' => $tenant->id,
                    'section_key' => $key,
                    'label' => ucwords(str_replace('_', ' ', $key)),
                    'is_enabled' => true,
                    'sort_order' => $idx + 1,
                ]);
            }

            return $card;
        });

        AuditLog::record('card.created_by_admin', $card, $tenant->id);

        return redirect()->route('client.cards.edit', $card)
            ->with('status', "Card created for {$tenant->name}. Upload photos, choose a template, and click Publish Card.");
    }

    public function showClient(Tenant $tenant): View
    {
        $tenant->load(['users', 'subscriptions.plan', 'subscriptions.items', 'digitalCards.template', 'smartLinks.nfcDevices', 'nfcDevices', 'enquiries']);
        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();
        $unassignedDevices = NfcDevice::where('status', 'UNASSIGNED')->orderBy('device_code')->get();
        return view('admin.clients.show', compact('tenant', 'plans', 'unassignedDevices'));
    }

    public function toggleClientStatus(Tenant $tenant, CardCacheService $cache): RedirectResponse
    {
        $newStatus = $tenant->status === 'ACTIVE' ? 'SUSPENDED' : 'ACTIVE';
        $tenant->update(['status' => $newStatus]);

        // Immediately invalidate all public cards belonging to this tenant
        foreach ($tenant->digitalCards as $card) {
            $cache->forgetCard($card);
        }

        AuditLog::record('tenant.status_changed', $tenant, $tenant->id, ['status' => $newStatus]);
        return back()->with('status', "Client status updated to {$newStatus}.");
    }

    // ---- 3-Step Quick Client Onboarding ----
    public function showOnboarding(): View
    {
        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();
        $templates = Template::where('is_active', true)->orderBy('sort_order')->get();
        $unassignedDevices = NfcDevice::where('status', 'UNASSIGNED')->orderBy('device_code')->get();
        $maxUploadLabel = \App\Services\Media\ImageOptimizationService::serverMaxUploadLabel();
        $maxUploadBytes = \App\Services\Media\ImageOptimizationService::serverMaxUploadBytes();
        return view('admin.clients.onboard', compact('plans', 'templates', 'unassignedDevices', 'maxUploadLabel', 'maxUploadBytes'));
    }

    public function storeOnboarding(
        Request $request,
        SubscriptionService $subService,
        SmartLinkResolver $resolver,
        CardCacheService $cache,
        \App\Services\Media\ImageOptimizationService $images
    ): RedirectResponse {
        $validated = $request->validate([
            // Step 1: Essentials
            'contact_name' => ['required', 'string', 'max:120'],
            'business_name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'login_password' => ['nullable', 'string', 'min:8'],
            'plan_id' => ['nullable', 'exists:plans,id'],
            // Step 2: Card, Photos & Details
            'create_card' => ['nullable', 'boolean'],
            'template_id' => ['nullable', 'exists:templates,id'],
            'card_designation' => ['nullable', 'string', 'max:160'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'url', 'max:255'],
            'google_review_url' => ['nullable', 'url', 'max:500'],
            'address' => ['nullable', 'string', 'max:500'],
            'card_slug' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:digital_cards,slug'],
            'profile_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'company_logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            // Step 3: Optional NFC & Smart Link
            'nfc_device_id' => ['nullable', 'exists:nfc_devices,id'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'publish_immediately' => ['nullable', 'boolean'],
            'smart_link_type' => ['nullable', 'in:' . implode(',', array_keys(SmartLink::TYPES))],
            'smart_link_destination' => ['nullable', 'string', 'max:500'],
            'smart_link_label' => ['nullable', 'string', 'max:120'],
            'smart_link_channel' => ['nullable', 'in:NFC,QR,DIRECT'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
        ], [
            'profile_photo.mimes' => 'Profile photo must be JPG, PNG, or WebP.',
            'company_logo.mimes' => 'Company logo must be JPG, PNG, or WebP.',
        ]);

        $plan = !empty($validated['plan_id'])
            ? Plan::findOrFail($validated['plan_id'])
            : (Plan::where('slug', 'professional-card')->first() ?? Plan::where('is_active', true)->orderBy('sort_order')->firstOrFail());

        $createCard = $request->has('create_card') ? $request->boolean('create_card') : true;
        $publishNow = $request->has('publish_immediately') ? $request->boolean('publish_immediately') : true;
        $plainPassword = !empty($validated['login_password']) ? $validated['login_password'] : Str::password(12);

        $createdCard = null;
        $createdLink = null;

        try {
            $tenant = DB::transaction(function () use (
                $validated, $plan, $createCard, $publishNow, $plainPassword,
                $request, $subService, $resolver, $images, &$createdCard, &$createdLink
            ) {
                $baseSlug = Str::slug($validated['business_name']) ?: 'client';
                $tenantSlug = $baseSlug;
                $n = 2;
                while (Tenant::withTrashed()->where('slug', $tenantSlug)->exists()) {
                    $tenantSlug = "{$baseSlug}-{$n}";
                    $n++;
                }

                $tenant = Tenant::create([
                    'name' => $validated['business_name'],
                    'slug' => $tenantSlug,
                    'contact_name' => $validated['contact_name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'website' => $validated['website'] ?? null,
                    'storage_limit_mb' => max(50, $plan->storage_mb),
                    'status' => 'ACTIVE',
                ]);

                $user = User::create([
                    'name' => $validated['contact_name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'role' => User::ROLE_CLIENT_ADMIN,
                    'status' => 'ACTIVE',
                    'password' => Hash::make($plainPassword),
                ]);

                Membership::create([
                    'tenant_id' => $tenant->id,
                    'user_id' => $user->id,
                    'role' => User::ROLE_CLIENT_ADMIN,
                    'is_primary' => true,
                ]);

                $sub = $subService->createOrRenew($tenant, $plan, [
                    'starts_at' => $validated['starts_at'] ?? now()->toDateString(),
                    'ends_at' => $validated['ends_at'] ?? null,
                    'payment_reference' => $validated['payment_reference'] ?? null,
                    'status' => 'ACTIVE',
                ], $request->user()->id);

                if ($createCard) {
                    $templateId = !empty($validated['template_id'])
                        ? (int) $validated['template_id']
                        : (int) Template::where('key', 'prestige')->value('id');

                    $cardSlug = !empty($validated['card_slug']) ? $validated['card_slug'] : Str::slug($validated['contact_name']);
                    if (!$cardSlug) {
                        $cardSlug = 'card-' . Str::lower(Str::random(5));
                    }
                    $orig = $cardSlug;
                    $i = 2;
                    while (DigitalCard::withTrashed()->where('slug', $cardSlug)->exists()) {
                        $cardSlug = "{$orig}-{$i}";
                        $i++;
                    }

                    $profilePath = null;
                    if ($request->hasFile('profile_photo')) {
                        $profilePath = $images->storeOptimized($request->file('profile_photo'), $tenant, 'profile')['path'];
                    }
                    $logoPath = null;
                    if ($request->hasFile('company_logo')) {
                        $logoPath = $images->storeOptimized($request->file('company_logo'), $tenant, 'logo')['path'];
                    }

                    $createdCard = DigitalCard::create([
                        'tenant_id' => $tenant->id,
                        'template_id' => $templateId,
                        'slug' => $cardSlug,
                        'status' => $publishNow ? 'PUBLISHED' : 'DRAFT',
                        'full_name' => $validated['contact_name'],
                        'designation' => $validated['card_designation'] ?? null,
                        'company_name' => $validated['business_name'],
                        'tagline' => 'DIGITAL BUSINESS CARD',
                        'bio' => $validated['bio'] ?? null,
                        'services_heading' => 'Services',
                        'about_heading' => 'About My Company',
                        'work_heading' => 'Work & Insights',
                        'connect_heading' => 'Connect With Me',
                        'consultation_label' => 'Book a Consultation',
                        'google_review_url' => $validated['google_review_url'] ?? null,
                        'website_url' => $validated['website'] ?? null,
                        'address' => $validated['address'] ?? null,
                        'profile_photo_path' => $profilePath,
                        'company_logo_path' => $logoPath,
                        'published_at' => $publishNow ? now() : null,
                    ]);

                    $waPhone = !empty($validated['whatsapp']) ? $validated['whatsapp'] : $validated['phone'];
                    CardContact::create(['digital_card_id' => $createdCard->id, 'tenant_id' => $tenant->id, 'type' => 'PHONE', 'label' => 'Call', 'value' => $validated['phone'], 'is_primary' => true, 'sort_order' => 1]);
                    CardContact::create(['digital_card_id' => $createdCard->id, 'tenant_id' => $tenant->id, 'type' => 'WHATSAPP', 'label' => 'WhatsApp', 'value' => $waPhone, 'is_primary' => true, 'sort_order' => 2]);
                    CardContact::create(['digital_card_id' => $createdCard->id, 'tenant_id' => $tenant->id, 'type' => 'EMAIL', 'label' => 'Email', 'value' => $validated['email'], 'is_primary' => true, 'sort_order' => 3]);

                    foreach (['hero', 'actions', 'feature_tiles', 'services', 'about', 'gallery', 'enquiry', 'socials'] as $idx => $key) {
                        CardSection::create([
                            'digital_card_id' => $createdCard->id,
                            'tenant_id' => $tenant->id,
                            'section_key' => $key,
                            'label' => ucwords(str_replace('_', ' ', $key)),
                            'is_enabled' => true,
                            'sort_order' => $idx + 1,
                        ]);
                    }
                }

                // Always generate a permanent smart link when creating a card or explicit link type
                $slType = $validated['smart_link_type'] ?? ($createdCard ? 'DIGITAL_CARD' : ($validated['google_review_url'] ? 'GOOGLE_REVIEW' : null));
                if ($slType) {
                    $dest = $validated['smart_link_destination'] ?? null;
                    if ($slType === 'GOOGLE_REVIEW' && empty($dest)) {
                        $dest = $validated['google_review_url'] ?? null;
                    }
                    if ($slType === 'DIGITAL_CARD' || !empty($dest)) {
                        $createdLink = SmartLink::create([
                            'tenant_id' => $tenant->id,
                            'code' => $resolver->generateUniqueCode(8),
                            'label' => !empty($validated['smart_link_label']) ? $validated['smart_link_label'] : ($validated['business_name'] . ' Smart Link'),
                            'destination_type' => $slType,
                            'destination_value' => $slType === 'DIGITAL_CARD' ? null : $dest,
                            'digital_card_id' => $slType === 'DIGITAL_CARD' ? $createdCard?->id : null,
                            'source_channel' => $validated['smart_link_channel'] ?? 'NFC',
                            'is_active' => true,
                        ]);
                    }
                }

                if (!empty($validated['nfc_device_id'])) {
                    $device = NfcDevice::where('id', $validated['nfc_device_id'])
                        ->where('status', 'UNASSIGNED')
                        ->first();
                    if ($device) {
                        $device->update([
                            'tenant_id' => $tenant->id,
                            'smart_link_id' => $createdLink?->id,
                            'status' => 'ACTIVE',
                            'activated_at' => now(),
                        ]);
                    }
                }

                AuditLog::record('tenant.onboarded', $tenant, $tenant->id, ['plan' => $plan->slug, 'created_card' => (bool) $createdCard]);

                return $tenant;
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['profile_photo' => $e->getMessage()])->withInput();
        }

        if ($createdCard) {
            $cache->forgetCard($createdCard);
        }

        return redirect()->route('admin.clients.show', $tenant)
            ->with('status', $createdCard && $createdCard->status === 'PUBLISHED'
                ? "Done! {$tenant->name}'s card is live with permanent smart link and QR code."
                : "Client {$tenant->name} created successfully!");
    }

    // ---- Digital Cards ----
    public function cards(Request $request): View
    {
        $status = $request->query('status');
        $cards = DigitalCard::with(['tenant', 'template'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();
        return view('admin.cards.index', compact('cards', 'status'));
    }

    public function toggleCardStatus(DigitalCard $card, CardCacheService $cache): RedirectResponse
    {
        $next = $card->status === 'PUBLISHED' ? 'DISABLED' : 'PUBLISHED';
        $card->update([
            'status' => $next,
            'published_at' => $next === 'PUBLISHED' ? ($card->published_at ?? now()) : $card->published_at,
        ]);
        $cache->forgetCard($card);
        AuditLog::record('card.status_changed', $card, $card->tenant_id, ['status' => $next]);
        return back()->with('status', "Card status changed to {$next}.");
    }

    // ---- NFC Devices ----
    public function nfcDevices(Request $request): View
    {
        $status = $request->query('status');
        $devices = NfcDevice::with(['tenant', 'smartLink'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();
        $tenants = Tenant::orderBy('name')->get();
        $links = SmartLink::with('tenant')->orderBy('label')->get();
        return view('admin.nfc.index', compact('devices', 'tenants', 'links', 'status'));
    }

    public function storeNfcDevice(Request $request, SmartLinkResolver $resolver): RedirectResponse
    {
        $validated = $request->validate([
            'device_code' => ['required', 'string', 'max:40', 'unique:nfc_devices,device_code'],
            'product_type' => ['required', 'in:' . implode(',', array_keys(NfcDevice::PRODUCT_TYPES))],
            'label' => ['nullable', 'string', 'max:120'],
            'tenant_id' => ['nullable', 'exists:tenants,id'],
            'smart_link_id' => ['nullable', 'exists:smart_links,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $status = !empty($validated['tenant_id']) ? 'ACTIVE' : 'UNASSIGNED';

        $device = NfcDevice::create([
            'device_code' => strtoupper($validated['device_code']),
            'public_code' => $resolver->generateUniqueCode(6),
            'product_type' => $validated['product_type'],
            'label' => $validated['label'] ?? null,
            'tenant_id' => $validated['tenant_id'] ?? null,
            'smart_link_id' => $validated['smart_link_id'] ?? null,
            'status' => $status,
            'activated_at' => $status === 'ACTIVE' ? now() : null,
            'notes' => $validated['notes'] ?? null,
        ]);

        AuditLog::record('nfc.created', $device, $device->tenant_id);
        return back()->with('status', "NFC device {$device->device_code} added to inventory.");
    }

    public function updateNfcDevice(Request $request, NfcDevice $device): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['nullable', 'exists:tenants,id'],
            'smart_link_id' => ['nullable', 'exists:smart_links,id'],
            'status' => ['required', 'in:' . implode(',', NfcDevice::STATUSES)],
            'label' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        // Prevent cross-tenant mismatch between assigned client and smart link
        if (!empty($validated['smart_link_id']) && !empty($validated['tenant_id'])) {
            $link = SmartLink::find($validated['smart_link_id']);
            if ($link && $link->tenant_id !== (int) $validated['tenant_id']) {
                return back()->withErrors(['smart_link_id' => 'Selected smart link does not belong to the selected client.']);
            }
        }

        if ($validated['status'] === 'ACTIVE' && !$device->activated_at) {
            $validated['activated_at'] = now();
        }

        $device->update($validated);
        AuditLog::record('nfc.updated', $device, $device->tenant_id, ['status' => $device->status]);
        return back()->with('status', "NFC device {$device->device_code} updated.");
    }

    // ---- Smart Links ----
    public function smartLinks(): View
    {
        $links = SmartLink::with(['tenant', 'digitalCard', 'nfcDevices'])->latest()->paginate(20);
        $tenants = Tenant::orderBy('name')->get();
        $cards = DigitalCard::orderBy('full_name')->get();
        return view('admin.smart-links.index', compact('links', 'tenants', 'cards'));
    }

    public function storeSmartLink(Request $request, SmartLinkResolver $resolver): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'exists:tenants,id'],
            'label' => ['required', 'string', 'max:120'],
            'destination_type' => ['required', 'in:' . implode(',', array_keys(SmartLink::TYPES))],
            'destination_value' => ['nullable', 'string', 'max:500'],
            'digital_card_id' => ['nullable', 'exists:digital_cards,id'],
            'source_channel' => ['required', 'in:NFC,QR,DIRECT'],
        ]);

        if ($validated['destination_type'] === 'DIGITAL_CARD') {
            $card = DigitalCard::find($validated['digital_card_id'] ?? 0);
            if (!$card || $card->tenant_id !== (int) $validated['tenant_id']) {
                return back()->withErrors(['digital_card_id' => 'Selected card must belong to the chosen client.']);
            }
        } elseif ($validated['destination_type'] === 'WHATSAPP') {
            if (!$resolver->resolveWhatsAppUrl($validated['destination_value'] ?? '')) {
                return back()->withErrors(['destination_value' => 'Provide a valid WhatsApp phone number or URL.']);
            }
        } elseif (!$resolver->validateSafeUrl($validated['destination_value'] ?? '')) {
            return back()->withErrors(['destination_value' => 'Provide a valid http:// or https:// URL.']);
        }

        $link = SmartLink::create([
            'tenant_id' => (int) $validated['tenant_id'],
            'code' => $resolver->generateUniqueCode(8),
            'label' => $validated['label'],
            'destination_type' => $validated['destination_type'],
            'destination_value' => $validated['destination_value'] ?? null,
            'digital_card_id' => $validated['destination_type'] === 'DIGITAL_CARD' ? $validated['digital_card_id'] : null,
            'source_channel' => $validated['source_channel'],
            'is_active' => true,
        ]);

        AuditLog::record('smart_link.created', $link, $link->tenant_id);
        return back()->with('status', "Smart link {$link->code} created.");
    }

    public function toggleSmartLink(SmartLink $smartLink): RedirectResponse
    {
        $smartLink->update(['is_active' => !$smartLink->is_active]);
        AuditLog::record('smart_link.toggled', $smartLink, $smartLink->tenant_id, ['is_active' => $smartLink->is_active]);
        return back()->with('status', 'Smart link status updated.');
    }

    // ---- Templates ----
    public function templates(): View
    {
        $templates = Template::withCount('cards')->orderBy('sort_order')->get();
        return view('admin.templates.index', compact('templates'));
    }

    public function toggleTemplate(Template $template): RedirectResponse
    {
        $template->update(['is_active' => !$template->is_active]);
        AuditLog::record('template.toggled', $template, null, ['is_active' => $template->is_active]);
        return back()->with('status', "Template {$template->name} status updated.");
    }

    // ---- Subscriptions & Plans ----
    public function subscriptions(): View
    {
        $plans = Plan::withCount('subscriptions')->orderBy('sort_order')->get();
        $subscriptions = Subscription::with(['tenant', 'plan', 'items'])->latest('starts_at')->paginate(20);
        $tenants = Tenant::orderBy('name')->get();
        return view('admin.subscriptions.index', compact('plans', 'subscriptions', 'tenants'));
    }

    public function storeSubscription(Request $request, SubscriptionService $subService, CardCacheService $cache): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'exists:tenants,id'],
            'plan_id' => ['required', 'exists:plans,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $tenant = Tenant::findOrFail($validated['tenant_id']);
        $plan = Plan::findOrFail($validated['plan_id']);
        $sub = $subService->createOrRenew($tenant, $plan, $validated, $request->user()->id);

        foreach ($tenant->digitalCards as $card) {
            $cache->forgetCard($card);
        }

        AuditLog::record('subscription.created', $sub, $tenant->id, ['plan' => $plan->slug]);
        return back()->with('status', "Subscription activated for {$tenant->name}.");
    }

    public function storePlan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:80', 'alpha_dash', 'unique:plans,slug'],
            'description' => ['nullable', 'string', 'max:500'],
            'price_rupees' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'max:8'],
            'billing_cycle' => ['required', 'in:MONTHLY,YEARLY,LIFETIME'],
            'max_cards' => ['required', 'integer', 'min:0', 'max:500'],
            'max_smart_links' => ['required', 'integer', 'min:0', 'max:500'],
            'max_nfc_devices' => ['required', 'integer', 'min:0', 'max:500'],
            'storage_mb' => ['required', 'integer', 'min:5', 'max:5000'],
            'grace_period_days' => ['required', 'integer', 'min:0', 'max:90'],
        ]);

        Plan::create([
            'name' => $validated['name'],
            'slug' => strtolower($validated['slug']),
            'description' => $validated['description'] ?? null,
            'price_cents' => (int) round($validated['price_rupees'] * 100),
            'currency' => strtoupper($validated['currency']),
            'billing_cycle' => $validated['billing_cycle'],
            'max_cards' => $validated['max_cards'],
            'max_smart_links' => $validated['max_smart_links'],
            'max_nfc_devices' => $validated['max_nfc_devices'],
            'storage_mb' => $validated['storage_mb'],
            'includes_digital_card' => $validated['max_cards'] > 0,
            'includes_smart_links' => $validated['max_smart_links'] > 0,
            'includes_nfc' => $validated['max_nfc_devices'] > 0,
            'grace_period_days' => $validated['grace_period_days'],
            'is_active' => true,
        ]);

        return back()->with('status', 'Subscription plan created.');
    }

    // ---- Analytics ----
    public function analytics(Request $request, AnalyticsService $analytics): View
    {
        $days = in_array((int) $request->query('days', 30), [7, 14, 30, 90], true) ? (int) $request->query('days', 30) : 30;
        $summary = $analytics->summaryForTenant(null, $days);
        $topCards = DigitalCard::with('tenant')->orderByDesc('view_count_total')->take(10)->get();
        $topLinks = SmartLink::with('tenant')->orderByDesc('click_count_total')->take(10)->get();
        return view('admin.analytics.index', compact('summary', 'days', 'topCards', 'topLinks'));
    }

    // ---- Settings ----
    public function settings(): View
    {
        $settings = PlatformSetting::all()->pluck('value', 'key')->all();
        return view('admin.settings.index', compact('settings'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'brand_name' => ['required', 'string', 'max:100'],
            'support_email' => ['required', 'email', 'max:160'],
            'support_phone' => ['nullable', 'string', 'max:40'],
            'default_storage_mb' => ['required', 'integer', 'min:10', 'max:2000'],
            'log_retention_days' => ['required', 'integer', 'min:7', 'max:365'],
        ]);

        foreach ($validated as $k => $v) {
            PlatformSetting::setValue($k, (string) $v);
        }

        AuditLog::record('settings.updated', null, null, ['keys' => array_keys($validated)]);
        return back()->with('status', 'Platform settings saved.');
    }

    // ---- Enquiries (Cross-Client Super Admin) ----
    public function enquiries(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $tenantId = $request->query('tenant_id');
        $cardId = $request->query('card_id');

        $enquiries = \App\Models\Enquiry::query()
            ->with(['tenant', 'card', 'service'])
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('message', 'like', "%{$q}%");
            }))
            ->when($status && array_key_exists($status, \App\Models\Enquiry::STATUSES), fn ($query) => $query->where('status', $status))
            ->when($tenantId, fn ($query) => $query->where('tenant_id', (int) $tenantId))
            ->when($cardId, fn ($query) => $query->where('digital_card_id', (int) $cardId))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $tenants = Tenant::orderBy('name')->get();
        $cards = DigitalCard::orderBy('full_name')->get();
        $newCount = \App\Models\Enquiry::where('status', 'NEW')->count();

        return view('admin.enquiries.index', compact('enquiries', 'tenants', 'cards', 'q', 'status', 'tenantId', 'cardId', 'newCount'));
    }

    public function updateEnquiry(Request $request, \App\Models\Enquiry $enquiry): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(\App\Models\Enquiry::STATUSES))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $data = ['status' => $validated['status']];
        if ($request->has('notes')) {
            $data['notes'] = $validated['notes'];
        }
        $enquiry->update($data);
        AuditLog::record('enquiry.updated', $enquiry, $enquiry->tenant_id, ['status' => $enquiry->status]);
        return back()->with('status', 'Enquiry updated.');
    }

    // ---- Audit Logs ----
    public function auditLogs(): View
    {
        $logs = AuditLog::with(['user', 'tenant'])->latest('created_at')->paginate(30);
        return view('admin.audit-logs.index', compact('logs'));
    }
}
