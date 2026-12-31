<?php

namespace App\Policies;

use App\Models\DigitalCard;
use App\Models\User;

class DigitalCardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->status === 'ACTIVE';
    }

    public function view(User $user, DigitalCard $card): bool
    {
        return $user->belongsToTenant($card->tenant_id);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isClientAdmin();
    }

    public function update(User $user, DigitalCard $card): bool
    {
        return $user->belongsToTenant($card->tenant_id);
    }

    public function delete(User $user, DigitalCard $card): bool
    {
        return $user->belongsToTenant($card->tenant_id);
    }

    public function publish(User $user, DigitalCard $card): bool
    {
        return $user->belongsToTenant($card->tenant_id);
    }
}
