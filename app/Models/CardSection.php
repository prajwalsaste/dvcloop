<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['digital_card_id', 'tenant_id', 'section_key', 'label', 'is_enabled', 'sort_order'])]
class CardSection extends Model
{
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(DigitalCard::class, 'digital_card_id');
    }
}
