@extends('layouts.panel')
@section('title', 'Smart Links')

@section('content')
<div class="card mb-3">
    <div class="card-head"><h2 class="card-title">Create Smart Link for Client</h2></div>
    <div class="card-pad">
        <form action="{{ route('admin.smart-links.store') }}" method="POST" class="form-grid-3">
            @csrf
            <div class="field"><label>Client *</label><select name="tenant_id" required>@foreach($tenants as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></div>
            <div class="field"><label>Label *</label><input type="text" name="label" required placeholder="Google Review Counter Stand"></div>
            <div class="field"><label>Destination Type *</label><select name="destination_type">@foreach(\App\Models\SmartLink::TYPES as $k=>$lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach</select></div>
            <div class="field"><label>Digital Card (if type = Digital Card)</label><select name="digital_card_id"><option value="">— None —</option>@foreach($cards as $c)<option value="{{ $c->id }}">{{ $c->full_name }} ({{ $c->tenant?->name }})</option>@endforeach</select></div>
            <div class="field"><label>URL / WhatsApp Phone</label><input type="text" name="destination_value" placeholder="https://..."></div>
            <div class="field"><label>Channel</label><select name="source_channel"><option value="NFC">NFC</option><option value="QR">QR</option><option value="DIRECT">Direct</option></select></div>
            <div class="col-span-2"><button type="submit" class="btn btn-primary btn-sm">Create Smart Link</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2 class="card-title">All Smart Links</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Code</th><th>Client</th><th>Label</th><th>Target</th><th>Clicks</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($links as $l)
                <tr>
                    <td class="mono"><a href="{{ $l->publicUrl() }}" target="_blank" rel="noopener noreferrer" style="color:var(--accent);font-weight:600;">/t/{{ $l->code }}</a></td>
                    <td>{{ $l->tenant?->name }}</td>
                    <td><strong>{{ $l->label }}</strong><div class="muted" style="font-size:11px;">{{ $l->source_channel }}</div></td>
                    <td><span class="badge badge-accent">{{ $l->destination_type }}</span></td>
                    <td>{{ number_format($l->click_count_total) }}</td>
                    <td><span class="badge {{ $l->is_active ? 'badge-ok' : 'badge-err' }}">{{ $l->is_active ? 'ACTIVE' : 'DISABLED' }}</span></td>
                    <td style="text-align:right;">
                        <form action="{{ route('admin.smart-links.toggle', $l) }}" method="POST" style="display:inline;">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn-secondary btn-sm">{{ $l->is_active ? 'Disable' : 'Enable' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty-state">No smart links yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($links->hasPages())<div class="pagination-wrap">{{ $links->links() }}</div>@endif
</div>
@endsection
