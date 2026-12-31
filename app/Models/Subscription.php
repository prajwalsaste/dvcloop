<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tenant_id', 'plan_id', 'status', 'starts_at', 'ends_at', 'grace_ends_at',
    'payment_reference', 'amount_paid_cents', 'currency', 'notes', 'created_by',
])]
class Subscription extends Model
{
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'amount_paid_cents' => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SubscriptionItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isCurrentlyValid(): bool
    {
        if ($this->status !== 'ACTIVE') {
            return false;
        }

        $now = now();
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->ends_at === null || $this->ends_at->gte($now)) {
            return true;
        }

        return $this->grace_ends_at !== null && $this->grace_ends_at->gte($now);
    }

    public function isInGracePeriod(): bool
    {
        $now = now();
        return $this->status === 'ACTIVE'
            && $this->ends_at !== null
            && $this->ends_at->lt($now)
            && $this->grace_ends_at !== null
            && $this->grace_ends_at->gte($now);
    }
}
