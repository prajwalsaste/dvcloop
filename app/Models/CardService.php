<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'digital_card_id', 'tenant_id', 'item_type', 'title', 'description',
    'price', 'image_path', 'image_fit', 'image_position', 'url',
    'sort_order', 'is_active',
])]
class CardService extends Model
{
    public const VALID_POSITIONS = [
        'center center' => 'Center',
        'center top' => 'Top',
        'center bottom' => 'Bottom',
        'left center' => 'Left',
        'right center' => 'Right',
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
}
