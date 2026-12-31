@extends('layouts.panel')
@section('title', 'Overview')
@section('topbar-actions')
    <a href="{{ route('client.cards.index') }}" class="btn btn-primary btn-sm"><x-icon name="card" class="icon-sm" /> My Cards</a>
@endsection

@section('content')
@if(!$tenant->hasActiveSubscription())
    <div class="alert alert-warn">Your subscription is currently inactive or expired. Public visiting cards and NFC smart links are paused until renewed.</div>
@endif

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-label">Digital Cards</div>
        <div class="stat-value">{{ $publishedCount }} / {{ $cardsCount }}</div>
        <div class="stat-meta">Published of total cards</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Today's Interactions</div>
        <div class="stat-value">{{ number_format($summary['today']) }}</div>
        <div class="stat-meta">Views, taps &amp; clicks today</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">14-Day Total</div>
        <div class="stat-value">{{ number_format($summary['period_total']) }}</div>
        <div class="stat-meta">Tracked card &amp; link events</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Active Smart Links</div>
        <div class="stat-value">{{ $smartLinksCount }}</div>
        <div class="stat-meta">{{ $nfcCount }} active NFC devices</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">New Enquiries</div>
        <div class="stat-value">{{ $newEnquiriesCount }}</div>
        <div class="stat-meta"><a href="{{ route('client.enquiries.index') }}" style="color:var(--accent);">View inbox →</a></div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Interaction Activity (Last 14 Days)</h2>
                <p class="card-subtitle">Daily aggregated counts — privacy-safe, zero visitor tracking</p>
            </div>
            <a href="{{ route('client.analytics.index') }}" class="btn btn-secondary btn-sm">Details</a>
        </div>
        <div class="card-pad">
            @php $max = max(1, collect($summary['timeline'])->max('total')); @endphp
            <div class="mini-chart" role="img" aria-label="14 day interaction bar chart">
                @foreach($summary['timeline'] as $pt)
                    <div class="mini-bar-col" title="{{ $pt['date'] }}: {{ $pt['total'] }}">
                        <div class="mini-bar" style="height: {{ max(4, round(($pt['total'] / $max) * 100)) }}%;"></div>
                        <span class="mini-bar-label">{{ \Carbon\Carbon::parse($pt['date'])->format('d') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Subscription &amp; Storage</h2>
                <p class="card-subtitle">{{ $tenant->name }}</p>
            </div>
            <a href="{{ route('client.subscription.index') }}" class="btn btn-secondary btn-sm">Manage</a>
        </div>
        <div class="card-pad stack">
            @if($subscription)
                <div class="row-between">
                    <div>
                        <div style="font-weight:700;font-size:15px;">{{ $subscription->plan?->name }}</div>
                        <div class="muted" style="font-size:12.5px;">
                            Valid until {{ $subscription->ends_at ? $subscription->ends_at->format('d M Y') : 'Lifetime' }}
                        </div>
                    </div>
                    <span class="badge {{ $subscription->isCurrentlyValid() ? 'badge-ok' : 'badge-err' }}">{{ $subscription->isCurrentlyValid() ? 'ACTIVE' : $subscription->status }}</span>
                </div>
            @else
                <p class="muted" style="margin:0;">No active subscription on file.</p>
            @endif
            <div>
                <div class="row-between" style="font-size:12px;margin-bottom:5px;">
                    <span class="secondary">Media Storage</span>
                    <span>{{ round($tenant->storage_used_bytes / 1048576, 2) }} MB / {{ $tenant->storage_limit_mb }} MB</span>
                </div>
                <div style="height:8px;background:var(--surface-muted);border-radius:99px;overflow:hidden;">
                    <div style="height:100%;width:{{ $tenant->storageUsedPercent() }}%;background:var(--accent);"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="grid-2 mt-3">
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">My Digital Cards</h2>
            <a href="{{ route('client.cards.index') }}" class="btn btn-secondary btn-sm">All Cards</a>
        </div>
        @if($recentCards->isEmpty())
            <div class="empty-state">
                <p>No digital visiting cards yet. If your account only uses Google Review or Instagram stands, visit Smart Links.</p>
                <a href="{{ route('client.smart-links.index') }}" class="btn btn-secondary btn-sm">Open Smart Links</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>Name</th><th>Template</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @foreach($recentCards as $c)
                        <tr>
                            <td><strong>{{ $c->full_name }}</strong><div class="muted mono">/c/{{ $c->slug }}</div></td>
                            <td>{{ $c->template?->name }}</td>
                            <td><span class="badge {{ $c->status === 'PUBLISHED' ? 'badge-ok' : 'badge-warn' }}">{{ $c->status }}</span></td>
                            <td style="text-align:right;"><a href="{{ route('client.cards.edit', $c) }}" class="btn btn-secondary btn-sm">Edit</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">Recent Enquiries</h2>
            <a href="{{ route('client.enquiries.index') }}" class="btn btn-secondary btn-sm">Inbox</a>
        </div>
        @if($recentEnquiries->isEmpty())
            <div class="empty-state"><p>No enquiries received yet.</p></div>
        @else
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>From</th><th>Message</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach($recentEnquiries as $enq)
                        <tr>
                            <td><strong>{{ $enq->name }}</strong><div class="muted" style="font-size:11.5px;">{{ $enq->phone ?: $enq->email }}</div></td>
                            <td style="max-width:220px;">{{ \Illuminate\Support\Str::limit($enq->message, 58) }}</td>
                            <td><span class="badge {{ $enq->status === 'NEW' ? 'badge-accent' : 'badge-ok' }}">{{ $enq->status }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
