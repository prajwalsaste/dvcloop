<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['digital_card_id', 'tenant_id', 'version', 'type', 'template_key', 'snapshot', 'created_by'])]
class CardRevision extends Model
{
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'snapshot' => 'array',
        ];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(DigitalCard::class, 'digital_card_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
