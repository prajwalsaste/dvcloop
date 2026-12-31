<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tenant_id', 'smart_link_id', 'device_code', 'public_code',
    'product_type', 'label', 'status', 'activated_at', 'notes',
])]
class NfcDevice extends Model
{
    public const STATUSES = ['UNASSIGNED', 'ACTIVE', 'INACTIVE', 'LOST', 'REPLACED'];

    public const PRODUCT_TYPES = [
        'DIGITAL_CARD' => 'NFC Digital Visiting Card',
        'GOOGLE_REVIEW_CARD' => 'Google Review NFC Card',
        'GOOGLE_REVIEW_STAND' => 'Google Review NFC Stand',
        'INSTAGRAM_CARD' => 'Instagram NFC Card',
        'WHATSAPP_CARD' => 'WhatsApp NFC Card',
        'CUSTOM_SMART_LINK' => 'Custom Smart Link Card',
    ];

    protected function casts(): array
    {
        return [
            'activated_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function smartLink(): BelongsTo
    {
        return $this->belongsTo(SmartLink::class);
    }

    public function programmingUrl(): ?string
    {
        return $this->smartLink?->publicUrl();
    }
}
