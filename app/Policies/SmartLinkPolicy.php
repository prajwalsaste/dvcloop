<?php

namespace App\Policies;

use App\Models\SmartLink;
use App\Models\User;

class SmartLinkPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->status === 'ACTIVE';
    }

    public function view(User $user, SmartLink $smartLink): bool
    {
        return $user->belongsToTenant($smartLink->tenant_id);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isClientAdmin();
    }

    public function update(User $user, SmartLink $smartLink): bool
    {
        return $user->belongsToTenant($smartLink->tenant_id);
    }

    public function delete(User $user, SmartLink $smartLink): bool
    {
        return $user->belongsToTenant($smartLink->tenant_id);
    }
}
