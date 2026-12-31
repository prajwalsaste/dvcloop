<?php

namespace App\Services\Analytics;

use App\Models\DailyAnalytics;
use App\Models\DigitalCard;
use App\Models\SmartLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class AnalyticsService
{
    public const VALID_EVENTS = [
        'view', 'tap', 'qr_scan', 'save_contact', 'call', 'whatsapp',
        'email', 'website', 'social', 'google_review', 'instagram',
        'linkedin', 'consultation', 'enquiry', 'share', 'location',
    ];

    public function record(int $tenantId, string $entityType, int $entityId, string $eventType): void
    {
        if (!in_array($eventType, self::VALID_EVENTS, true)) {
            return;
        }

        try {
            $today = now()->toDateString();

            $updated = DailyAnalytics::query()
                ->where('date', $today)
                ->where('entity_type', $entityType)
                ->where('entity_id', $entityId)
                ->where('event_type', $eventType)
                ->increment('count');

            if ($updated === 0) {
                DB::table('daily_analytics')->insertOrIgnore([
                    'tenant_id' => $tenantId,
                    'date' => $today,
                    'entity_type' => $entityType,
                    'entity_id' => $entityId,
                    'event_type' => $eventType,
                    'count' => 1,
                ]);
            }

            if ($entityType === 'card' && $eventType === 'view') {
                DigitalCard::query()->where('id', $entityId)->increment('view_count_total');
            } elseif ($entityType === 'smart_link' && in_array($eventType, ['tap', 'qr_scan', 'google_review', 'instagram', 'whatsapp', 'linkedin', 'website'], true)) {
                SmartLink::query()->where('id', $entityId)->increment('click_count_total');
            }
        } catch (Throwable $e) {
            // Analytics failures must never break public card viewing or NFC redirects
            Log::warning('Analytics write failed: ' . $e->getMessage());
        }
    }

    public function summaryForTenant(?int $tenantId, int $days = 30): array
    {
        $from = now()->subDays($days - 1)->toDateString();
        $today = now()->toDateString();

        $base = DailyAnalytics::query()->where('date', '>=', $from);
        if ($tenantId !== null) {
            $base->where('tenant_id', $tenantId);
        }

        $todayTotal = (clone $base)->where('date', $today)->sum('count');
        $periodTotal = (clone $base)->sum('count');

        $byEvent = (clone $base)
            ->selectRaw('event_type, SUM(count) as total')
            ->groupBy('event_type')
            ->pluck('total', 'event_type')
            ->map(fn ($v) => (int) $v)
            ->all();

        $series = (clone $base)
            ->selectRaw('date, SUM(count) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->date->toDateString() => (int) $r->total])
            ->all();

        $timeline = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $timeline[] = [
                'date' => $d,
                'label' => now()->subDays($i)->format('d M'),
                'total' => $series[$d] ?? 0,
            ];
        }

        return [
            'today' => (int) $todayTotal,
            'period_total' => (int) $periodTotal,
            'by_event' => $byEvent,
            'timeline' => $timeline,
        ];
    }
}
