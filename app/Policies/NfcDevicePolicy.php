<?php

namespace App\Policies;

use App\Models\NfcDevice;
use App\Models\User;

class NfcDevicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->status === 'ACTIVE';
    }

    public function view(User $user, NfcDevice $device): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        return $device->tenant_id !== null && $user->belongsToTenant($device->tenant_id);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, NfcDevice $device): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        return $device->tenant_id !== null && $user->belongsToTenant($device->tenant_id);
    }

    public function delete(User $user, NfcDevice $device): bool
    {
        return $user->isSuperAdmin();
    }
}
