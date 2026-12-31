<?php

namespace App\Http\Controllers\Client;

use App\Models\AuditLog;
use App\Models\Enquiry;
use App\Models\SmartLink;
use App\Services\Analytics\AnalyticsService;
use App\Services\SmartLink\SmartLinkResolver;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class WorkspaceController extends ClientBaseController
{
    public function smartLinks(Request $request): View
    {
        $tenant = $this->currentTenant($request);
        $links = $tenant->smartLinks()->with(['digitalCard', 'nfcDevices'])->latest()->paginate(15);
        $cards = $tenant->digitalCards()->orderBy('full_name')->get();
        return view('client.smart-links.index', compact('tenant', 'links', 'cards'));
    }

    public function storeSmartLink(Request $request, SmartLinkResolver $resolver, SubscriptionService $subService): RedirectResponse
    {
        $tenant = $this->currentTenant($request);
        if (!$request->user()->isSuperAdmin() && !$subService->canCreateSmartLink($tenant)) {
            return back()->withErrors(['limit' => 'Your current plan limit for smart links has been reached.']);
        }

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'destination_type' => ['required', 'in:' . implode(',', array_keys(SmartLink::TYPES))],
            'destination_value' => ['nullable', 'string', 'max:500'],
            'digital_card_id' => ['nullable', 'integer'],
            'source_channel' => ['required', 'in:NFC,QR,DIRECT'],
        ]);

        $cardId = null;
        if ($validated['destination_type'] === 'DIGITAL_CARD') {
            $card = $tenant->digitalCards()->find($validated['digital_card_id'] ?? 0);
            if (!$card) {
                return back()->withErrors(['digital_card_id' => 'Please select one of your digital visiting cards.']);
            }
            $cardId = $card->id;
        } elseif ($validated['destination_type'] === 'WHATSAPP') {
            if (!$resolver->resolveWhatsAppUrl($validated['destination_value'] ?? '')) {
                return back()->withErrors(['destination_value' => 'Please provide a valid phone number with country code or WhatsApp link.']);
            }
        } else {
            if (!$resolver->validateSafeUrl($validated['destination_value'] ?? '')) {
                return back()->withErrors(['destination_value' => 'Please enter a valid http:// or https:// destination URL.']);
            }
        }

        $link = SmartLink::create([
            'tenant_id' => $tenant->id,
            'code' => $resolver->generateUniqueCode(8),
            'label' => $validated['label'],
            'destination_type' => $validated['destination_type'],
            'destination_value' => $validated['destination_value'] ?? null,
            'digital_card_id' => $cardId,
            'source_channel' => $validated['source_channel'],
            'is_active' => true,
        ]);

        AuditLog::record('smart_link.created', $link, $tenant->id);
        return back()->with('status', 'Smart link created.');
    }

    public function updateSmartLink(Request $request, SmartLink $smartLink, SmartLinkResolver $resolver): RedirectResponse
    {
        Gate::authorize('update', $smartLink);
        $tenant = $this->currentTenant($request);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'destination_type' => ['required', 'in:' . implode(',', array_keys(SmartLink::TYPES))],
            'destination_value' => ['nullable', 'string', 'max:500'],
            'digital_card_id' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $cardId = null;
        if ($validated['destination_type'] === 'DIGITAL_CARD') {
            $card = $tenant->digitalCards()->find($validated['digital_card_id'] ?? 0);
            if (!$card) {
                return back()->withErrors(['digital_card_id' => 'Please select a valid card belonging to your account.']);
            }
            $cardId = $card->id;
        } elseif ($validated['destination_type'] === 'WHATSAPP') {
            if (!$resolver->resolveWhatsAppUrl($validated['destination_value'] ?? '')) {
                return back()->withErrors(['destination_value' => 'Invalid WhatsApp phone number or URL.']);
            }
        } elseif (!$resolver->validateSafeUrl($validated['destination_value'] ?? '')) {
            return back()->withErrors(['destination_value' => 'Destination must be a valid http:// or https:// URL.']);
        }

        $smartLink->update([
            'label' => $validated['label'],
            'destination_type' => $validated['destination_type'],
            'destination_value' => $validated['destination_value'] ?? null,
            'digital_card_id' => $cardId,
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLog::record('smart_link.updated', $smartLink, $tenant->id);
        return back()->with('status', 'Smart link destination updated. The permanent NFC URL remains unchanged.');
    }

    public function nfcDevices(Request $request): View
    {
        $tenant = $this->currentTenant($request);
        $devices = $tenant->nfcDevices()->with('smartLink')->latest()->paginate(15);
        $links = $tenant->smartLinks()->orderBy('label')->get();
        return view('client.nfc.index', compact('tenant', 'devices', 'links'));
    }

    public function qrCodes(Request $request): View
    {
        $tenant = $this->currentTenant($request);
        $cards = $tenant->digitalCards()->with('template')->get();
        $links = $tenant->smartLinks()->get();
        return view('client.qr.index', compact('tenant', 'cards', 'links'));
    }

    public function analytics(Request $request, AnalyticsService $analytics): View
    {
        $tenant = $this->currentTenant($request);
        $days = in_array((int) $request->query('days', 30), [7, 14, 30, 90], true) ? (int) $request->query('days', 30) : 30;
        $summary = $analytics->summaryForTenant($tenant->id, $days);
        $cards = $tenant->digitalCards()->orderByDesc('view_count_total')->get();
        $links = $tenant->smartLinks()->orderByDesc('click_count_total')->get();
        return view('client.analytics.index', compact('tenant', 'summary', 'days', 'cards', 'links'));
    }

    public function subscription(Request $request): View
    {
        $tenant = $this->currentTenant($request);
        $subscriptions = $tenant->subscriptions()->with(['plan', 'items'])->latest('starts_at')->get();
        $activeSub = $tenant->activeSubscription();
        return view('client.subscription.index', compact('tenant', 'subscriptions', 'activeSub'));
    }

    public function enquiries(Request $request): View
    {
        $tenant = $this->currentTenant($request);
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $cardId = $request->query('card_id');

        $enquiries = $tenant->enquiries()
            ->with(['card', 'service'])
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('message', 'like', "%{$q}%");
            }))
            ->when($status && array_key_exists($status, Enquiry::STATUSES), fn ($query) => $query->where('status', $status))
            ->when($cardId, fn ($query) => $query->where('digital_card_id', (int) $cardId))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $cards = $tenant->digitalCards()->orderBy('full_name')->get();
        $newCount = $tenant->enquiries()->where('status', 'NEW')->count();

        return view('client.enquiries.index', compact('tenant', 'enquiries', 'cards', 'q', 'status', 'cardId', 'newCount'));
    }

    public function updateEnquiryStatus(Request $request, Enquiry $enquiry): RedirectResponse
    {
        Gate::authorize('update', $enquiry);
        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(Enquiry::STATUSES))],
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

    public function settings(Request $request): View
    {
        $tenant = $this->currentTenant($request);
        $user = $request->user();
        return view('client.settings.index', compact('tenant', 'user'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $tenant = $this->currentTenant($request);
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'business_name' => ['required', 'string', 'max:160'],
            'industry' => ['nullable', 'string', 'max:120'],
            'website' => ['nullable', 'url', 'max:255'],
            'current_password' => ['nullable', 'string'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update(['name' => $validated['name'], 'phone' => $validated['phone'] ?? null]);
        $tenant->update([
            'name' => $validated['business_name'],
            'industry' => $validated['industry'] ?? null,
            'website' => $validated['website'] ?? null,
        ]);

        if (!empty($validated['new_password'])) {
            if (!Hash::check((string) ($validated['current_password'] ?? ''), $user->password)) {
                return back()->withErrors(['current_password' => 'Current password is incorrect.']);
            }
            $user->update(['password' => Hash::make($validated['new_password'])]);
        }

        return back()->with('status', 'Account settings updated.');
    }
}
