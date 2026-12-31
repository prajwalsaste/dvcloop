@extends('layouts.panel')
@section('title', $tenant->name)
@section('topbar-actions')
    <a href="{{ route('admin.clients.index') }}" class="btn btn-secondary btn-sm">← Clients</a>
    <a href="{{ route('admin.clients.edit', $tenant) }}" class="btn btn-secondary btn-sm">Edit Client</a>
    @if($tenant->digitalCards->isNotEmpty())
        <a href="{{ route('client.cards.edit', $tenant->digitalCards->first()) }}" class="btn btn-primary btn-sm">Edit Card</a>
    @else
        <form action="{{ route('admin.clients.create-card', $tenant) }}" method="POST" style="display:inline;">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm">Create Card</button>
        </form>
    @endif
@endsection

@section('content')
@php
    $primaryCard = $tenant->digitalCards->first();
    $primaryLink = $tenant->smartLinks->first();
@endphp

@if($primaryCard)
<div class="card card-pad mb-3" style="background:var(--accent-soft);border-color:#c9d6f5;">
    <div class="row-between" style="gap:16px;align-items:center;">
        <div style="display:flex;align-items:center;gap:14px;">
            <img src="{{ route('public.card.qr', ['slug' => $primaryCard->slug]) }}" alt="QR Code" width="84" height="84" style="border-radius:10px;background:#fff;padding:5px;border:1px solid var(--border);">
            <div>
                <div style="font-weight:700;font-size:15px;">{{ $primaryCard->full_name }} — {{ $primaryCard->template?->name }} Card</div>
                <div class="mono" style="font-size:12.5px;margin:2px 0;">{{ $primaryCard->publicUrl() }}</div>
                @if($primaryLink)
                    <div class="secondary" style="font-size:12px;">Permanent NFC Link: <strong class="mono">{{ $primaryLink->publicUrl() }}</strong></div>
                @endif
            </div>
        </div>
        <div class="row">
            <a href="{{ route('client.cards.edit', $primaryCard) }}" class="btn btn-primary btn-sm">Edit Card</a>
            <a href="{{ $primaryCard->publicUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">View Live Card</a>
            <button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $primaryCard->publicUrl() }}">Copy Link</button>
            <a href="{{ route('public.card.qr', ['slug' => $primaryCard->slug, 'format' => 'png', 'download' => 1]) }}" class="btn btn-secondary btn-sm">QR PNG</a>
            <a href="{{ route('public.card.qr', ['slug' => $primaryCard->slug, 'format' => 'svg', 'download' => 1]) }}" class="btn btn-secondary btn-sm">QR SVG</a>
        </div>
    </div>
</div>
@endif

<div class="grid-2 mb-3">
    <div class="card card-pad">
        <div class="row-between mb-2">
            <h2 class="card-title">Business Details</h2>
            <form action="{{ route('admin.clients.status', $tenant) }}" method="POST">
                @csrf @method('PATCH')
                <button type="submit" class="btn {{ $tenant->status === 'ACTIVE' ? 'btn-danger' : 'btn-primary' }} btn-sm">
                    {{ $tenant->status === 'ACTIVE' ? 'Deactivate' : 'Activate' }}
                </button>
            </form>
        </div>
        <div style="display:grid;gap:6px;font-size:13px;">
            <div><strong>Contact:</strong> {{ $tenant->contact_name }}</div>
            <div><strong>Email:</strong> {{ $tenant->email }}</div>
            <div><strong>Phone:</strong> {{ $tenant->phone ?: '—' }}</div>
            <div><strong>Storage:</strong> {{ round($tenant->storage_used_bytes / 1048576, 2) }} MB / {{ $tenant->storage_limit_mb }} MB</div>
            <div><strong>Status:</strong> <span class="badge {{ $tenant->status === 'ACTIVE' ? 'badge-ok' : 'badge-err' }}">{{ $tenant->status }}</span></div>
        </div>
    </div>

    <div class="card card-pad">
        <h2 class="card-title mb-2">Renew / Change Plan</h2>
        <form action="{{ route('admin.subscriptions.store') }}" method="POST" class="stack">
            @csrf
            <input type="hidden" name="tenant_id" value="{{ $tenant->id }}">
            <div class="field">
                <label>Plan</label>
                <select name="plan_id" required>
                    @foreach($plans as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->formattedPrice() }})</option>
                    @endforeach
                </select>
            </div>
            <div class="form-grid">
                <div class="field"><label>Starts At</label><input type="date" name="starts_at" value="{{ now()->toDateString() }}" required></div>
                <div class="field"><label>Ends At</label><input type="date" name="ends_at" value="{{ now()->addYear()->toDateString() }}"></div>
            </div>
            <div class="field"><label>Payment Ref (Optional)</label><input type="text" name="payment_reference" placeholder="UPI / Invoice"></div>
            <button type="submit" class="btn btn-primary btn-sm">Activate Subscription</button>
        </form>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">Digital Visiting Cards ({{ $tenant->digitalCards->count() }})</h2>
            <form action="{{ route('admin.clients.create-card', $tenant) }}" method="POST">@csrf<button type="submit" class="btn btn-secondary btn-sm">+ Create Card</button></form>
        </div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Name</th><th>Template</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse($tenant->digitalCards as $c)
                    <tr>
                        <td><strong>{{ $c->full_name }}</strong><div class="mono muted">/c/{{ $c->slug }}</div></td>
                        <td>{{ $c->template?->name }}</td>
                        <td><span class="badge {{ $c->status === 'PUBLISHED' ? 'badge-ok' : 'badge-warn' }}">{{ $c->status }}</span></td>
                        <td style="text-align:right;white-space:nowrap;">
                            <a href="{{ route('client.cards.edit', $c) }}" class="btn btn-primary btn-sm">Edit Card</a>
                            <a href="{{ $c->publicUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">Live</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">No digital visiting card yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">Permanent Smart Links ({{ $tenant->smartLinks->count() }})</h2></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Label</th><th>NFC URL</th><th>Type</th><th>Hits</th></tr></thead>
                <tbody>
                @forelse($tenant->smartLinks as $l)
                    <tr>
                        <td><strong>{{ $l->label }}</strong></td>
                        <td><div class="row" style="gap:6px;"><span class="mono">/t/{{ $l->code }}</span><button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $l->publicUrl() }}">Copy</button></div></td>
                        <td><span class="badge badge-accent">{{ $l->destination_type }}</span></td>
                        <td>{{ $l->click_count_total }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">No smart links yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
