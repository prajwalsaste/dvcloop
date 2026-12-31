@extends('layouts.panel')
@section('title', 'Analytics')
@section('topbar-actions')
    <div class="row">
        @foreach([7, 14, 30, 90] as $d)
            <a href="{{ route('client.analytics.index', ['days' => $d]) }}" class="btn {{ $days === $d ? 'btn-primary' : 'btn-secondary' }} btn-sm">{{ $d }}d</a>
        @endforeach
    </div>
@endsection

@section('content')
<div class="stat-grid">
    <div class="stat-card"><div class="stat-label">Today</div><div class="stat-value">{{ number_format($summary['today']) }}</div></div>
    <div class="stat-card"><div class="stat-label">Last {{ $days }} Days</div><div class="stat-value">{{ number_format($summary['period_total']) }}</div></div>
    <div class="stat-card"><div class="stat-label">Save Contact Clicks</div><div class="stat-value">{{ number_format($summary['by_event']['save_contact'] ?? 0) }}</div></div>
    <div class="stat-card"><div class="stat-label">WhatsApp Clicks</div><div class="stat-value">{{ number_format($summary['by_event']['whatsapp'] ?? 0) }}</div></div>
    <div class="stat-card"><div class="stat-label">Google Review Clicks</div><div class="stat-value">{{ number_format($summary['by_event']['google_review'] ?? 0) }}</div></div>
</div>

<div class="card mb-3">
    <div class="card-head">
        <div>
            <h2 class="card-title">Daily Interactions ({{ $days }} Days)</h2>
            <p class="card-subtitle">Aggregated link &amp; card interaction counters. Raw IP addresses and visitor identities are not stored.</p>
        </div>
    </div>
    <div class="card-pad">
        @php $max = max(1, collect($summary['timeline'])->max('total')); @endphp
        <div class="mini-chart">
            @foreach(collect($summary['timeline'])->slice(-20) as $pt)
                <div class="mini-bar-col" title="{{ $pt['date'] }}: {{ $pt['total'] }}">
                    <div class="mini-bar" style="height: {{ max(4, round(($pt['total'] / $max) * 100)) }}%;"></div>
                    <span class="mini-bar-label">{{ \Carbon\Carbon::parse($pt['date'])->format('d') }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><h2 class="card-title">Card Breakdown</h2></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Card</th><th>Slug</th><th>Views</th></tr></thead>
                <tbody>
                @forelse($cards as $c)
                    <tr><td><strong>{{ $c->full_name }}</strong></td><td class="mono">/c/{{ $c->slug }}</td><td>{{ number_format($c->view_count_total) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="muted">No cards.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h2 class="card-title">Smart Link Interactions</h2></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Link</th><th>Channel</th><th>Hits</th></tr></thead>
                <tbody>
                @forelse($links as $l)
                    <tr><td><strong>{{ $l->label }}</strong></td><td><span class="badge">{{ $l->source_channel }}</span></td><td>{{ number_format($l->click_count_total) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="muted">No smart links.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
