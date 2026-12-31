@extends('layouts.panel')
@section('title', 'NFC Devices')

@section('content')
<div class="alert alert-warn" style="background:var(--accent-soft);color:var(--text);border-color:#c9d6f5;">
    <strong>How to program an NFC card or stand:</strong> Desktop browsers cannot write physical NFC chips directly. Use an NFC-enabled smartphone with a free app like <em>NFC Tools</em>, choose <strong>Write → Add Record → URL/URI</strong>, paste the permanent programming URL below, and tap the blank NFC tag to the back of your phone.
</div>

<div class="card">
    <div class="card-head"><h2 class="card-title">Assigned NFC Cards &amp; Stands</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Device ID</th><th>Product</th><th>Linked Smart Link</th><th>Programming URL</th><th>Status</th><th>QR</th></tr></thead>
            <tbody>
            @forelse($devices as $d)
                <tr>
                    <td><strong class="mono">{{ $d->device_code }}</strong><div class="muted" style="font-size:11.5px;">{{ $d->label }}</div></td>
                    <td>{{ \App\Models\NfcDevice::PRODUCT_TYPES[$d->product_type] ?? $d->product_type }}</td>
                    <td>{{ $d->smartLink?->label ?? 'Not linked' }}</td>
                    <td>
                        @if($d->smartLink)
                            <div class="row" style="gap:6px;">
                                <span class="mono">{{ $d->smartLink->publicUrl() }}</span>
                                <button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $d->smartLink->publicUrl() }}">Copy</button>
                            </div>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td><span class="badge {{ $d->status === 'ACTIVE' ? 'badge-ok' : 'badge-warn' }}">{{ $d->status }}</span></td>
                    <td>
                        @if($d->smartLink)
                            <a href="{{ route('public.smart-link.qr', ['code' => $d->smartLink->code, 'format' => 'png', 'download' => 1]) }}" class="btn btn-secondary btn-sm">Download PNG</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-state">No NFC devices assigned to your account yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($devices->hasPages())<div class="pagination-wrap">{{ $devices->links() }}</div>@endif
</div>
@endsection
