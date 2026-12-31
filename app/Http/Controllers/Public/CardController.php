<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\DigitalCard;
use App\Models\Enquiry;
use App\Models\Plan;
use App\Models\Template;
use App\Services\Analytics\AnalyticsService;
use App\Services\Card\CardCacheService;
use App\Services\Card\VCardService;
use App\Services\SmartLink\QrCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CardController extends Controller
{
    public function home(): View
    {
        $templates = Template::query()->where('is_active', true)->orderBy('sort_order')->get();
        $plans = Plan::query()->where('is_active', true)->orderBy('sort_order')->get();
        return view('public.home', compact('templates', 'plans'));
    }

    public function show(string $slug, CardCacheService $cache, AnalyticsService $analytics): View|Response
    {
        $resolved = $cache->get($slug);

        if (!$resolved || $resolved['state'] === 'not_found') {
            abort(404);
        }

        if ($resolved['state'] === 'inactive') {
            return response()->view('public.inactive', [
                'reason' => $resolved['reason'] ?? 'inactive',
                'cardName' => $resolved['card_name'] ?? 'Digital Visiting Card',
            ], 403);
        }

        /** @var DigitalCard $card */
        $card = $resolved['card'];
        $templateKey = $resolved['template_key'] ?: 'prestige';
        if (!in_array($templateKey, ['prestige', 'elite', 'nova'], true)) {
            $templateKey = 'prestige';
        }

        $analytics->record($card->tenant_id, 'card', $card->id, 'view');

        return view("templates.{$templateKey}.card", [
            'card' => $card,
            'isPreview' => false,
            'palette' => $card->effectivePalette(),
        ]);
    }

    public function vcard(string $slug, CardCacheService $cache, VCardService $vcard, AnalyticsService $analytics): Response
    {
        $resolved = $cache->get($slug);
        if (!$resolved || $resolved['state'] !== 'live') {
            abort(404);
        }

        /** @var DigitalCard $card */
        $card = $resolved['card'];
        $analytics->record($card->tenant_id, 'card', $card->id, 'save_contact');

        $content = $vcard->generate($card);
        $filename = $vcard->filename($card);

        return response($content, 200, [
            'Content-Type' => 'text/vcard; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function qr(Request $request, string $slug, CardCacheService $cache, QrCodeService $qr): Response
    {
        $resolved = $cache->get($slug);
        if (!$resolved || $resolved['state'] !== 'live') {
            abort(404);
        }

        /** @var DigitalCard $card */
        $card = $resolved['card'];
        $format = strtolower((string) $request->query('format', 'svg'));
        $download = $request->boolean('download');
        $url = $card->publicUrl();

        $palette = $card->effectivePalette();
        $darkColor = $card->template?->key === 'elite' ? '#10100F' : ($palette['primary'] ?? '#10204A');

        if ($format === 'png') {
            $bytes = $qr->png($url, 10);
            $headers = [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'public, max-age=3600',
            ];
            if ($download) {
                $headers['Content-Disposition'] = 'attachment; filename="' . $card->slug . '-qr.png"';
            }
            return response($bytes, 200, $headers);
        }

        $svg = $qr->svg($url, 6, $darkColor);
        $headers = [
            'Content-Type' => 'image/svg+xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ];
        if ($download) {
            $headers['Content-Disposition'] = 'attachment; filename="' . $card->slug . '-qr.svg"';
        }
        return response($svg, 200, $headers);
    }

    public function storeEnquiry(Request $request, string $slug, CardCacheService $cache, AnalyticsService $analytics): RedirectResponse|JsonResponse
    {
        $resolved = $cache->get($slug);
        if (!$resolved || $resolved['state'] !== 'live') {
            abort(404);
        }

        /** @var DigitalCard $card */
        $card = $resolved['card'];

        $wa = $card->primaryContact('WHATSAPP');
        $waDigits = $wa ? preg_replace('/\D+/', '', $wa) : '';
        $ownerEmail = $card->primaryContact('EMAIL');

        if ($waDigits === '' && !$ownerEmail) {
            $msg = 'No WhatsApp number or email address is configured for enquiries on this card.';
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 422)
                : back()->withErrors(['enquiry' => $msg]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:160'],
            'service_id' => ['nullable', 'integer'],
            'service_title' => ['nullable', 'string', 'max:120'],
            'channel' => ['nullable', 'in:whatsapp,email'],
            'message' => ['required', 'string', 'min:5', 'max:1500'],
            'website_hp' => ['nullable', 'max:0'], // lightweight honeypot
        ], [
            'phone.required' => 'Please enter your mobile number.',
            'website_hp.max' => 'Spam check triggered.',
        ]);

        // Resolve interested service title strictly from published card services
        $serviceTitle = null;
        if (!empty($validated['service_id'])) {
            $serviceTitle = $card->activeServices->firstWhere('id', (int) $validated['service_id'])?->title;
        }
        if (!$serviceTitle && !empty($validated['service_title'])) {
            $serviceTitle = $card->activeServices->firstWhere('title', trim($validated['service_title']))?->title;
        }

        $channel = $validated['channel'] ?? ($waDigits !== '' ? 'whatsapp' : 'email');
        if ($channel === 'whatsapp' && $waDigits === '') {
            $channel = 'email';
        }
        if ($channel === 'email' && !$ownerEmail) {
            $channel = 'whatsapp';
        }

        $lines = [
            "Hello {$card->full_name},",
            '',
            $serviceTitle ? "Enquiry for: {$serviceTitle}" : 'New card enquiry',
            "Name: {$validated['name']}",
            "Phone: {$validated['phone']}",
        ];
        if (!empty($validated['email'])) {
            $lines[] = "Email: {$validated['email']}";
        }
        $lines[] = '';
        $lines[] = "Message: {$validated['message']}";
        $bodyText = implode("\n", $lines);

        if ($channel === 'whatsapp') {
            $dispatchUrl = 'https://wa.me/' . $waDigits . '?text=' . rawurlencode($bodyText);
            $channelLabel = 'WhatsApp';
        } else {
            $subject = $serviceTitle
                ? "Enquiry about {$serviceTitle} — {$validated['name']}"
                : "New Enquiry from {$validated['name']}";
            $dispatchUrl = 'mailto:' . $ownerEmail
                . '?subject=' . rawurlencode($subject)
                . '&body=' . rawurlencode($bodyText);
            $channelLabel = 'Email';
        }

        // Privacy-first: record ONLY an anonymous aggregate counter; do NOT store personal enquiry details in DB.
        $analytics->record($card->tenant_id, 'card', $card->id, 'enquiry');

        $successMessage = "Ready to send via {$channelLabel}. No personal data was stored on our server.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'channel' => $channel,
                'redirect_url' => $dispatchUrl,
                'message' => $successMessage,
            ]);
        }

        return redirect()->away($dispatchUrl);
    }

    public function trackEvent(Request $request, string $slug, CardCacheService $cache, AnalyticsService $analytics): JsonResponse
    {
        $resolved = $cache->get($slug);
        if (!$resolved || $resolved['state'] !== 'live') {
            return response()->json(['ok' => false], 404);
        }

        $validated = $request->validate([
            'event' => ['required', 'string', 'in:call,whatsapp,email,website,social,google_review,instagram,linkedin,consultation,share,location,save_contact'],
        ]);

        $analytics->record($resolved['tenant_id'], 'card', $resolved['card_id'], $validated['event']);

        return response()->json(['ok' => true]);
    }
}
