<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'tenant_id', 'code', 'label', 'destination_type', 'destination_value',
    'digital_card_id', 'source_channel', 'is_active', 'click_count_total', 'notes',
])]
class SmartLink extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPES = [
        'DIGITAL_CARD' => 'Digital Visiting Card',
        'GOOGLE_REVIEW' => 'Google Review Page',
        'INSTAGRAM' => 'Instagram Profile',
        'WHATSAPP' => 'WhatsApp Chat',
        'FACEBOOK' => 'Facebook Page',
        'LINKEDIN' => 'LinkedIn Profile',
        'WEBSITE' => 'Website URL',
        'CUSTOM_URL' => 'Custom URL',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'click_count_total' => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function digitalCard(): BelongsTo
    {
        return $this->belongsTo(DigitalCard::class);
    }

    public function nfcDevices(): HasMany
    {
        return $this->hasMany(NfcDevice::class);
    }

    public function publicUrl(): string
    {
        return route('public.smart-link', ['code' => $this->code]);
    }
}
