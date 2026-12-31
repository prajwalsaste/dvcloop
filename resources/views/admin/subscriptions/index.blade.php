@extends('layouts.panel')
@section('title', 'Subscriptions & Plans')

@section('content')
<div class="grid-2 mb-3">
    <div class="card">
        <div class="card-head"><h2 class="card-title">Activate / Renew Client Subscription</h2></div>
        <div class="card-pad">
            <form action="{{ route('admin.subscriptions.store') }}" method="POST" class="stack">
                @csrf
                <div class="form-grid">
                    <div class="field"><label>Client</label><select name="tenant_id" required>@foreach($tenants as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></div>
                    <div class="field"><label>Plan</label><select name="plan_id" required>@foreach($plans as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->formattedPrice() }})</option>@endforeach</select></div>
                    <div class="field"><label>Starts At</label><input type="date" name="starts_at" value="{{ now()->toDateString() }}" required></div>
                    <div class="field"><label>Ends At</label><input type="date" name="ends_at" value="{{ now()->addYear()->toDateString() }}"></div>
                </div>
                <div class="field"><label>Manual Payment Reference</label><input type="text" name="payment_reference" placeholder="UPI / Bank Ref"></div>
                <button type="submit" class="btn btn-primary btn-sm">Activate Subscription</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">Create Configurable Plan</h2></div>
        <div class="card-pad">
            <form action="{{ route('admin.plans.store') }}" method="POST" class="form-grid-3">
                @csrf
                <div class="field"><label>Name</label><input type="text" name="name" required placeholder="Agency Pack"></div>
                <div class="field"><label>Slug</label><input type="text" name="slug" required placeholder="agency-pack"></div>
                <div class="field"><label>Price (INR)</label><input type="number" name="price_rupees" required min="0" step="1" value="3999"></div>
                <input type="hidden" name="currency" value="INR">
                <div class="field"><label>Cycle</label><select name="billing_cycle"><option value="YEARLY">Yearly</option><option value="MONTHLY">Monthly</option><option value="LIFETIME">Lifetime</option></select></div>
                <div class="field"><label>Max Cards</label><input type="number" name="max_cards" value="5" min="0"></div>
                <div class="field"><label>Max Links</label><input type="number" name="max_smart_links" value="10" min="0"></div>
                <div class="field"><label>Max NFC</label><input type="number" name="max_nfc_devices" value="5" min="0"></div>
                <div class="field"><label>Storage (MB)</label><input type="number" name="storage_mb" value="100" min="5"></div>
                <div class="field"><label>Grace Days</label><input type="number" name="grace_period_days" value="7" min="0"></div>
                <div class="col-span-2"><button type="submit" class="btn btn-secondary btn-sm">Save Plan</button></div>
            </form>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-head"><h2 class="card-title">Active Plans Catalog</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Plan</th><th>Price</th><th>Cycle</th><th>Limits</th><th>Subscriptions</th></tr></thead>
            <tbody>
            @foreach($plans as $p)
                <tr>
                    <td><strong>{{ $p->name }}</strong></td>
                    <td>{{ $p->formattedPrice() }}</td>
                    <td>{{ $p->billing_cycle }}</td>
                    <td>{{ $p->max_cards }} cards · {{ $p->max_smart_links }} links · {{ $p->max_nfc_devices }} NFC · {{ $p->storage_mb }} MB</td>
                    <td>{{ $p->subscriptions_count }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2 class="card-title">Subscription Records</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Client</th><th>Plan</th><th>Start</th><th>Expiry</th><th>Ref</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($subscriptions as $s)
                <tr>
                    <td><strong>{{ $s->tenant?->name }}</strong></td>
                    <td>{{ $s->plan?->name }}</td>
                    <td>{{ $s->starts_at->format('d M Y') }}</td>
                    <td>{{ $s->ends_at ? $s->ends_at->format('d M Y') : 'Lifetime' }}</td>
                    <td class="mono">{{ $s->payment_reference ?: '—' }}</td>
                    <td><span class="badge {{ $s->isCurrentlyValid() ? 'badge-ok' : 'badge-err' }}">{{ $s->isCurrentlyValid() ? 'ACTIVE' : $s->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-state">No subscriptions recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($subscriptions->hasPages())<div class="pagination-wrap">{{ $subscriptions->links() }}</div>@endif
</div>
@endsection
