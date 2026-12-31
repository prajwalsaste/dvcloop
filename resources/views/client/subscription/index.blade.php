@extends('layouts.panel')
@section('title', 'Subscription')

@section('content')
<div class="card card-pad mb-3">
    <div class="row-between">
        <div>
            <div class="muted" style="font-size:12px;">Current Plan</div>
            <h2 style="margin:2px 0;font-size:20px;">{{ $activeSub?->plan?->name ?? 'No Active Subscription' }}</h2>
            @if($activeSub)
                <div class="secondary" style="font-size:13px;">
                    Valid from {{ $activeSub->starts_at->format('d M Y') }} until {{ $activeSub->ends_at ? $activeSub->ends_at->format('d M Y') : 'Lifetime' }}
                    @if($activeSub->isInGracePeriod()) · <strong style="color:var(--warn-fg);">Grace period active</strong> @endif
                </div>
            @endif
        </div>
        <span class="badge {{ $activeSub?->isCurrentlyValid() ? 'badge-ok' : 'badge-err' }}">{{ $activeSub?->isCurrentlyValid() ? 'ACTIVE' : 'INACTIVE' }}</span>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2 class="card-title">Subscription &amp; Renewal History</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Plan</th><th>Start</th><th>Expiry</th><th>Payment Ref</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($subscriptions as $s)
                <tr>
                    <td><strong>{{ $s->plan?->name }}</strong></td>
                    <td>{{ $s->starts_at->format('d M Y') }}</td>
                    <td>{{ $s->ends_at ? $s->ends_at->format('d M Y') : 'Lifetime' }}</td>
                    <td class="mono">{{ $s->payment_reference ?: '—' }}</td>
                    <td><span class="badge {{ $s->isCurrentlyValid() ? 'badge-ok' : 'badge-warn' }}">{{ $s->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty-state">No subscription records yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
