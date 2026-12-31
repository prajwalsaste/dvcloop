<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['digital_card_id', 'tenant_id', 'platform', 'label', 'url', 'sort_order', 'is_active'])]
class CardSocialLink extends Model
{
    public const PLATFORMS = [
        'instagram' => 'Instagram',
        'facebook' => 'Facebook',
        'linkedin' => 'LinkedIn',
        'youtube' => 'YouTube',
        'x' => 'X (Twitter)',
        'github' => 'GitHub',
        'telegram' => 'Telegram',
        'website' => 'Website',
        'whatsapp' => 'WhatsApp',
        'google_maps' => 'Google Maps',
        'google_review' => 'Google Review',
        'custom' => 'Custom Link',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(DigitalCard::class, 'digital_card_id');
    }

    public function iconName(): string
    {
        return match ($this->platform) {
            'website' => 'globe',
            'google_review' => 'star',
            'google_maps' => 'map-pin',
            'instagram', 'facebook', 'linkedin', 'youtube', 'x', 'github', 'whatsapp', 'telegram' => $this->platform,
            default => 'link',
        };
    }
}
