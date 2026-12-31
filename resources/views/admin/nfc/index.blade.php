@extends('layouts.panel')
@section('title', 'NFC Device Inventory')

@section('content')
<div class="card mb-3">
    <div class="card-head">
        <div>
            <h2 class="card-title">Add NFC Device to Inventory</h2>
            <p class="card-subtitle">Physical tags are programmed using an NFC-enabled smartphone app (e.g. NFC Tools) with the assigned smart link URL.</p>
        </div>
    </div>
    <div class="card-pad">
        <form action="{{ route('admin.nfc.store') }}" method="POST" class="form-grid-3">
            @csrf
            <div class="field"><label>Device Code *</label><input type="text" name="device_code" required placeholder="TL-NFC-0005"></div>
            <div class="field">
                <label>Product Type *</label>
                <select name="product_type" required>
                    @foreach(\App\Models\NfcDevice::PRODUCT_TYPES as $k => $lbl)
                        <option value="{{ $k }}">{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label>Label</label><input type="text" name="label" placeholder="Matte Black Card Batch B"></div>
            <div class="field">
                <label>Assign Client (optional)</label>
                <select name="tenant_id">
                    <option value="">— Keep Unassigned —</option>
                    @foreach($tenants as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>Smart Link (optional)</label>
                <select name="smart_link_id">
                    <option value="">— Assign Later —</option>
                    @foreach($links as $l)
                        <option value="{{ $l->id }}">{{ $l->label }} ({{ $l->tenant?->name }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="display:flex;align-items:flex-end;">
                <button type="submit" class="btn btn-primary btn-block"><x-icon name="plus" class="icon-sm" /> Add Device</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h2 class="card-title">Inventory</h2>
        <div class="row">
            <a href="{{ route('admin.nfc.index') }}" class="btn {{ !$status ? 'btn-primary' : 'btn-secondary' }} btn-sm">All</a>
            @foreach(\App\Models\NfcDevice::STATUSES as $st)
                <a href="{{ route('admin.nfc.index', ['status' => $st]) }}" class="btn {{ $status === $st ? 'btn-primary' : 'btn-secondary' }} btn-sm">{{ $st }}</a>
            @endforeach
        </div>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Device ID</th><th>Product</th><th>Client</th><th>Smart Link / Programming URL</th><th>Status</th><th>Manage</th></tr></thead>
            <tbody>
            @forelse($devices as $d)
                <tr>
                    <td><strong class="mono">{{ $d->device_code }}</strong><div class="muted" style="font-size:11.5px;">{{ $d->label }}</div></td>
                    <td>{{ \App\Models\NfcDevice::PRODUCT_TYPES[$d->product_type] ?? $d->product_type }}</td>
                    <td>{{ $d->tenant?->name ?? 'Unassigned' }}</td>
                    <td>
                        @if($d->smartLink)
                            <div class="row" style="gap:6px;">
                                <span class="mono">{{ $d->smartLink->publicUrl() }}</span>
                                <button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $d->smartLink->publicUrl() }}">Copy</button>
                                <a href="{{ route('public.smart-link.qr', ['code' => $d->smartLink->code, 'format' => 'png', 'download' => 1]) }}" class="btn btn-secondary btn-sm">QR</a>
                            </div>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td><span class="badge {{ $d->status === 'ACTIVE' ? 'badge-ok' : ($d->status === 'LOST' ? 'badge-err' : 'badge-warn') }}">{{ $d->status }}</span></td>
                    <td>
                        <details>
                            <summary class="btn btn-secondary btn-sm" style="list-style:none;">Assign</summary>
                            <form action="{{ route('admin.nfc.update', $d) }}" method="POST" class="card card-pad stack mt-1" style="min-width:250px;">
                                @csrf @method('PUT')
                                <div class="field"><label>Client</label><select name="tenant_id"><option value="">— Unassigned —</option>@foreach($tenants as $t)<option value="{{ $t->id }}" @selected($d->tenant_id === $t->id)>{{ $t->name }}</option>@endforeach</select></div>
                                <div class="field"><label>Smart Link</label><select name="smart_link_id"><option value="">— None —</option>@foreach($links as $l)<option value="{{ $l->id }}" @selected($d->smart_link_id === $l->id)>{{ $l->label }} ({{ $l->tenant?->name }})</option>@endforeach</select></div>
                                <div class="field"><label>Status</label><select name="status">@foreach(\App\Models\NfcDevice::STATUSES as $st)<option value="{{ $st }}" @selected($d->status === $st)>{{ $st }}</option>@endforeach</select></div>
                                <button type="submit" class="btn btn-primary btn-sm">Update</button>
                            </form>
                        </details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-state">No NFC devices in inventory.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($devices->hasPages())<div class="pagination-wrap">{{ $devices->links() }}</div>@endif
</div>
@endsection
