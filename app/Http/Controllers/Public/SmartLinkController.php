<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SmartLink;
use App\Services\Analytics\AnalyticsService;
use App\Services\SmartLink\QrCodeService;
use App\Services\SmartLink\SmartLinkResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SmartLinkController extends Controller
{
    public function resolve(string $code, SmartLinkResolver $resolver, AnalyticsService $analytics): RedirectResponse|Response
    {
        $link = SmartLink::query()
            ->with(['tenant', 'digitalCard'])
            ->where('code', strtoupper($code))
            ->first();

        if (!$link) {
            return response()->view('public.inactive', [
                'reason' => 'not_found',
                'cardName' => 'Smart Link',
            ], 404);
        }

        if (!$link->is_active) {
            return response()->view('public.inactive', [
                'reason' => 'disabled',
                'cardName' => $link->label,
            ], 403);
        }

        if (!$link->tenant || $link->tenant->status !== 'ACTIVE' || !$link->tenant->hasActiveSubscription()) {
            return response()->view('public.inactive', [
                'reason' => 'expired',
                'cardName' => $link->label,
            ], 403);
        }

        $destination = $resolver->buildDestinationUrl($link);
        if (!$destination) {
            return response()->view('public.inactive', [
                'reason' => 'unconfigured',
                'cardName' => $link->label,
            ], 422);
        }

        $eventType = $resolver->analyticsEventFor($link);
        $analytics->record($link->tenant_id, 'smart_link', $link->id, $eventType);

        // Temporary 302 redirect so editable NFC smart links are never permanently cached by browsers
        return redirect()->away($destination, 302, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function qr(Request $request, string $code, QrCodeService $qr): Response
    {
        $link = SmartLink::query()->where('code', strtoupper($code))->firstOrFail();
        $url = $link->publicUrl();
        $format = strtolower((string) $request->query('format', 'svg'));
        $download = $request->boolean('download');

        if ($format === 'png') {
            $headers = [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'public, max-age=3600',
            ];
            if ($download) {
                $headers['Content-Disposition'] = 'attachment; filename="taploop-' . strtolower($link->code) . '.png"';
            }
            return response($qr->png($url, 10), 200, $headers);
        }

        $headers = [
            'Content-Type' => 'image/svg+xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ];
        if ($download) {
            $headers['Content-Disposition'] = 'attachment; filename="taploop-' . strtolower($link->code) . '.svg"';
        }
        return response($qr->svg($url, 6, '#10204A'), 200, $headers);
    }
}
