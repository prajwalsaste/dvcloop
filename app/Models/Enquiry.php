<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'digital_card_id', 'service_id', 'name', 'email', 'phone', 'message', 'status', 'notes'])]
class Enquiry extends Model
{
    public const STATUSES = [
        'NEW' => 'New',
        'CONTACTED' => 'Contacted',
        'IN_PROGRESS' => 'In Progress',
        'CONVERTED' => 'Converted',
        'CLOSED' => 'Closed',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(DigitalCard::class, 'digital_card_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(CardService::class, 'service_id');
    }
}
