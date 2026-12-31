<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'digital_card_id', 'tenant_id', 'collection', 'path', 'thumb_path',
    'alt_text', 'width', 'height', 'mime_type', 'file_size', 'sort_order',
])]
class CardMedia extends Model
{
    protected $table = 'card_media';

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'file_size' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(DigitalCard::class, 'digital_card_id');
    }
}
