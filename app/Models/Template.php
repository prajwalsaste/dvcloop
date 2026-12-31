<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'key', 'name', 'description', 'default_palette', 'supported_sections',
    'preview_image', 'is_active', 'sort_order',
])]
class Template extends Model
{
    protected function casts(): array
    {
        return [
            'default_palette' => 'array',
            'supported_sections' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function cards(): HasMany
    {
        return $this->hasMany(DigitalCard::class);
    }
}
