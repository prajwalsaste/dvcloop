@extends('layouts.panel')
@section('title', 'Admin Dashboard')
@section('topbar-actions')
    <a href="{{ route('admin.clients.onboard') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="icon-sm" /> Onboard Client</a>
@endsection

@section('content')
<div class="stat-grid">
    <div class="stat-card"><div class="stat-label">Total Clients</div><div class="stat-value">{{ number_format($metrics['total_clients']) }}</div><div class="stat-meta">Registered tenants</div></div>
    <div class="stat-card"><div class="stat-label">Active Visiting Cards</div><div class="stat-value">{{ number_format($metrics['active_cards']) }}</div><div class="stat-meta">Published live cards</div></div>
    <div class="stat-card"><div class="stat-label">Active NFC Devices</div><div class="stat-value">{{ number_format($metrics['active_nfc']) }}</div><div class="stat-meta">Assigned &amp; active</div></div>
    <div class="stat-card"><div class="stat-label">Today's Interactions</div><div class="stat-value">{{ number_format($metrics['today_interactions']) }}</div><div class="stat-meta">All cards &amp; smart links</div></div>
    <div class="stat-card"><div class="stat-label">Monthly Interactions</div><div class="stat-value">{{ number_format($metrics['monthly_interactions']) }}</div><div class="stat-meta">Current month total</div></div>
    <div class="stat-card"><div class="stat-label">Active Subscriptions</div><div class="stat-value">{{ number_format($metrics['active_subscriptions']) }}</div><div class="stat-meta">{{ $metrics['expiring_subscriptions'] }} expiring in 30d</div></div>
</div>

<div class="grid-2 mb-3">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Platform Activity (Last 14 Days)</h2>
                <p class="card-subtitle">Calculated from real daily_analytics records</p>
            </div>
            <a href="{{ route('admin.analytics.index') }}" class="btn btn-secondary btn-sm">Full Report</a>
        </div>
        <div class="card-pad">
            @php $max = max(1, collect($summary['timeline'])->max('total')); @endphp
            <div class="mini-chart">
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
            <h2 class="card-title">Expiring Within 30 Days</h2>
            <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-secondary btn-sm">Subscriptions</a>
        </div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Client</th><th>Plan</th><th>Expires</th></tr></thead>
                <tbody>
                @forelse($expiringSubs as $s)
                    <tr>
                        <td><a href="{{ route('admin.clients.show', $s->tenant_id) }}" style="font-weight:600;color:var(--accent);">{{ $s->tenant?->name }}</a></td>
                        <td>{{ $s->plan?->name }}</td>
                        <td><span class="badge badge-warn">{{ $s->ends_at?->format('d M Y') }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="muted">No subscriptions expiring in the next 30 days.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h2 class="card-title">Recently Onboarded Clients</h2>
        <a href="{{ route('admin.clients.index') }}" class="btn btn-secondary btn-sm">All Clients</a>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Business</th><th>Plan</th><th>Cards</th><th>Status</th><th>Onboarded</th><th></th></tr></thead>
            <tbody>
            @forelse($recentClients as $c)
                <tr>
                    <td><strong>{{ $c->name }}</strong><div class="muted" style="font-size:11.5px;">{{ $c->contact_name }} · {{ $c->email }}</div></td>
                    <td>{{ $c->latestSubscription?->plan?->name ?? '—' }}</td>
                    <td>{{ $c->digitalCards->count() }}</td>
                    <td><span class="badge {{ $c->status === 'ACTIVE' ? 'badge-ok' : 'badge-err' }}">{{ $c->status }}</span></td>
                    <td class="muted">{{ $c->created_at->format('d M Y') }}</td>
                    <td style="text-align:right;"><a href="{{ route('admin.clients.show', $c) }}" class="btn btn-secondary btn-sm">Manage</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-state">No clients yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
