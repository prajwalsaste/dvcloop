<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\Request;

abstract class ClientBaseController extends Controller
{
    protected function currentTenant(Request $request): Tenant
    {
        $user = $request->user();
        $tenant = $user->primaryTenant();

        if (!$tenant) {
            abort(403, 'No business account is associated with your login.');
        }

        return $tenant;
    }
}
