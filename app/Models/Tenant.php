<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name', 'slug', 'contact_name', 'email', 'phone', 'website',
    'industry', 'storage_limit_mb', 'storage_used_bytes', 'status', 'notes',
])]
class Tenant extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'storage_limit_mb' => 'integer',
            'storage_used_bytes' => 'integer',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'memberships')
            ->withPivot(['role', 'is_primary'])
            ->withTimestamps();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function latestSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany('starts_at');
    }

    public function digitalCards(): HasMany
    {
        return $this->hasMany(DigitalCard::class);
    }

    public function smartLinks(): HasMany
    {
        return $this->hasMany(SmartLink::class);
    }

    public function nfcDevices(): HasMany
    {
        return $this->hasMany(NfcDevice::class);
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    public function dailyAnalytics(): HasMany
    {
        return $this->hasMany(DailyAnalytics::class);
    }

    public function hasActiveSubscription(): bool
    {
        if ($this->status !== 'ACTIVE') {
            return false;
        }

        $now = now();

        return $this->subscriptions()
            ->where('status', 'ACTIVE')
            ->where('starts_at', '<=', $now)
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $now)
                    ->orWhere('grace_ends_at', '>=', $now);
            })
            ->exists();
    }

    public function activeSubscription(): ?Subscription
    {
        $now = now();

        return $this->subscriptions()
            ->with(['plan', 'items'])
            ->where('status', 'ACTIVE')
            ->where('starts_at', '<=', $now)
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $now)
                    ->orWhere('grace_ends_at', '>=', $now);
            })
            ->latest('ends_at')
            ->first();
    }

    public function storageLimitBytes(): int
    {
        return $this->storage_limit_mb * 1024 * 1024;
    }

    public function storageUsedPercent(): float
    {
        $limit = $this->storageLimitBytes();
        if ($limit <= 0) {
            return 100.0;
        }

        return min(100.0, round(($this->storage_used_bytes / $limit) * 100, 1));
    }
}
