<?php

namespace App\Services\Subscription;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Carbon\Carbon;

class SubscriptionService
{
    public function createOrRenew(Tenant $tenant, Plan $plan, array $data = [], ?int $actorId = null): Subscription
    {
        $startsAt = isset($data['starts_at']) ? Carbon::parse($data['starts_at']) : now();
        $endsAt = $data['ends_at'] ?? null;

        if (!$endsAt) {
            $endsAt = match ($plan->billing_cycle) {
                'MONTHLY' => (clone $startsAt)->addMonth(),
                'YEARLY' => (clone $startsAt)->addYear(),
                'LIFETIME' => null,
                default => (clone $startsAt)->addYear(),
            };
        } else {
            $endsAt = Carbon::parse($endsAt)->endOfDay();
        }

        $graceDays = (int) ($data['grace_period_days'] ?? $plan->grace_period_days ?? 7);
        $graceEndsAt = $endsAt ? (clone $endsAt)->addDays($graceDays) : null;

        $subscription = Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => $data['status'] ?? 'ACTIVE',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'grace_ends_at' => $graceEndsAt,
            'payment_reference' => $data['payment_reference'] ?? null,
            'amount_paid_cents' => $data['amount_paid_cents'] ?? $plan->price_cents,
            'currency' => $plan->currency,
            'notes' => $data['notes'] ?? null,
            'created_by' => $actorId,
        ]);

        // Keep tenant storage limit synced with active plan
        if ($tenant->storage_limit_mb < $plan->storage_mb) {
            $tenant->storage_limit_mb = $plan->storage_mb;
            $tenant->save();
        }

        return $subscription;
    }

    public function canCreateCard(Tenant $tenant): bool
    {
        $sub = $tenant->activeSubscription();
        if (!$sub || !$sub->plan) {
            return false;
        }
        if (!$sub->plan->includes_digital_card) {
            return false;
        }
        return $tenant->digitalCards()->count() < $sub->plan->max_cards;
    }

    public function canCreateSmartLink(Tenant $tenant): bool
    {
        $sub = $tenant->activeSubscription();
        if (!$sub || !$sub->plan) {
            return false;
        }
        if (!$sub->plan->includes_smart_links) {
            return false;
        }
        return $tenant->smartLinks()->count() < $sub->plan->max_smart_links;
    }
}
