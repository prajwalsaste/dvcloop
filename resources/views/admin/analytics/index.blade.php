@extends('layouts.panel')
@section('title', 'Platform Analytics')
@section('topbar-actions')
    <div class="row">
        @foreach([7, 14, 30, 90] as $d)
            <a href="{{ route('admin.analytics.index', ['days' => $d]) }}" class="btn {{ $days === $d ? 'btn-primary' : 'btn-secondary' }} btn-sm">{{ $d }}d</a>
        @endforeach
    </div>
@endsection

@section('content')
<div class="stat-grid">
    <div class="stat-card"><div class="stat-label">Today</div><div class="stat-value">{{ number_format($summary['today']) }}</div></div>
    <div class="stat-card"><div class="stat-label">{{ $days }}-Day Total</div><div class="stat-value">{{ number_format($summary['period_total']) }}</div></div>
    <div class="stat-card"><div class="stat-label">Card Views</div><div class="stat-value">{{ number_format($summary['by_event']['view'] ?? 0) }}</div></div>
    <div class="stat-card"><div class="stat-label">Save Contacts</div><div class="stat-value">{{ number_format($summary['by_event']['save_contact'] ?? 0) }}</div></div>
    <div class="stat-card"><div class="stat-label">Google Reviews</div><div class="stat-value">{{ number_format($summary['by_event']['google_review'] ?? 0) }}</div></div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><h2 class="card-title">Top Digital Cards</h2></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Card</th><th>Client</th><th>Views</th></tr></thead>
                <tbody>
                @foreach($topCards as $c)
                    <tr><td><strong>{{ $c->full_name }}</strong></td><td>{{ $c->tenant?->name }}</td><td>{{ number_format($c->view_count_total) }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h2 class="card-title">Top Smart Links</h2></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Link</th><th>Type</th><th>Hits</th></tr></thead>
                <tbody>
                @foreach($topLinks as $l)
                    <tr><td><strong>{{ $l->label }}</strong></td><td><span class="badge">{{ $l->destination_type }}</span></td><td>{{ number_format($l->click_count_total) }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
