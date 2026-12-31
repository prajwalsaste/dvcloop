<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'date', 'entity_type', 'entity_id', 'event_type', 'count'])]
class DailyAnalytics extends Model
{
    public $timestamps = false;

    protected $table = 'daily_analytics';

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'entity_id' => 'integer',
            'count' => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
