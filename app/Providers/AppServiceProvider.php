<?php

namespace App\Providers;

use App\Models\DigitalCard;
use App\Models\Enquiry;
use App\Models\NfcDevice;
use App\Models\SmartLink;
use App\Models\Tenant;
use App\Policies\DigitalCardPolicy;
use App\Policies\EnquiryPolicy;
use App\Policies\NfcDevicePolicy;
use App\Policies\SmartLinkPolicy;
use App\Policies\TenantPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Gate::policy(DigitalCard::class, DigitalCardPolicy::class);
        Gate::policy(SmartLink::class, SmartLinkPolicy::class);
        Gate::policy(NfcDevice::class, NfcDevicePolicy::class);
        Gate::policy(Enquiry::class, EnquiryPolicy::class);
        Gate::policy(Tenant::class, TenantPolicy::class);

        RateLimiter::for('enquiry', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip() ?: 'anon');
        });

        RateLimiter::for('analytics-ping', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip() ?: 'anon');
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(10)->by($request->input('email', '') . '|' . ($request->ip() ?: 'anon'));
        });
    }
}
