<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name', 'slug', 'description', 'price_cents', 'currency', 'billing_cycle',
    'max_cards', 'max_smart_links', 'max_nfc_devices', 'storage_mb',
    'includes_digital_card', 'includes_smart_links', 'includes_nfc',
    'grace_period_days', 'is_active', 'sort_order',
])]
class Plan extends Model
{
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'max_cards' => 'integer',
            'max_smart_links' => 'integer',
            'max_nfc_devices' => 'integer',
            'storage_mb' => 'integer',
            'includes_digital_card' => 'boolean',
            'includes_smart_links' => 'boolean',
            'includes_nfc' => 'boolean',
            'grace_period_days' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function formattedPrice(): string
    {
        $amount = number_format($this->price_cents / 100, 0);
        $symbol = match ($this->currency) {
            'INR' => '₹',
            'USD' => '$',
            'EUR' => '€',
            default => $this->currency . ' ',
        };

        return $symbol . $amount;
    }
}
