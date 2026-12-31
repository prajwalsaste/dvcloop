<?php

namespace App\Http\Controllers\Client;

use App\Services\Analytics\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends ClientBaseController
{
    public function index(Request $request, AnalyticsService $analytics): View
    {
        $tenant = $this->currentTenant($request);
        $summary = $analytics->summaryForTenant($tenant->id, 14);
        $subscription = $tenant->activeSubscription() ?? $tenant->latestSubscription()->with('plan')->first();

        $cardsCount = $tenant->digitalCards()->count();
        $publishedCount = $tenant->digitalCards()->where('status', 'PUBLISHED')->count();
        $smartLinksCount = $tenant->smartLinks()->where('is_active', true)->count();
        $nfcCount = $tenant->nfcDevices()->where('status', 'ACTIVE')->count();
        $newEnquiriesCount = $tenant->enquiries()->where('status', 'NEW')->count();

        $recentCards = $tenant->digitalCards()->with('template')->latest('updated_at')->take(3)->get();
        $recentEnquiries = $tenant->enquiries()->with('card')->latest()->take(5)->get();

        return view('client.dashboard', compact(
            'tenant', 'summary', 'subscription', 'cardsCount', 'publishedCount',
            'smartLinksCount', 'nfcCount', 'newEnquiriesCount', 'recentCards', 'recentEnquiries'
        ));
    }
}
