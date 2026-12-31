<?php

namespace App\Policies;

use App\Models\Enquiry;
use App\Models\User;

class EnquiryPolicy
{
    public function view(User $user, Enquiry $enquiry): bool
    {
        return $user->belongsToTenant($enquiry->tenant_id);
    }

    public function update(User $user, Enquiry $enquiry): bool
    {
        return $user->belongsToTenant($enquiry->tenant_id);
    }

    public function delete(User $user, Enquiry $enquiry): bool
    {
        return $user->belongsToTenant($enquiry->tenant_id);
    }
}
