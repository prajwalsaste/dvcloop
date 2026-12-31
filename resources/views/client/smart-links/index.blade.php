@extends('layouts.panel')
@section('title', 'Smart Links')

@section('content')
<div class="card mb-3">
    <div class="card-head">
        <div>
            <h2 class="card-title">Create Permanent Smart Link</h2>
            <p class="card-subtitle">Program this permanent URL into your NFC card or printed QR code. Change its target anytime.</p>
        </div>
    </div>
    <div class="card-pad">
        <form action="{{ route('client.smart-links.store') }}" method="POST" class="form-grid-3">
            @csrf
            <div class="field"><label>Label</label><input type="text" name="label" required placeholder="Reception Google Review Stand"></div>
            <div class="field">
                <label>Destination Type</label>
                <select name="destination_type" required>
                    @foreach(\App\Models\SmartLink::TYPES as $k => $lbl)
                        <option value="{{ $k }}">{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>Source Channel</label>
                <select name="source_channel">
                    <option value="NFC">NFC Tap</option>
                    <option value="QR">QR Code (separate tracking)</option>
                    <option value="DIRECT">Direct Link</option>
                </select>
            </div>
            <div class="field">
                <label>Digital Card (if type = Digital Card)</label>
                <select name="digital_card_id">
                    <option value="">— None —</option>
                    @foreach($cards as $c)
                        <option value="{{ $c->id }}">{{ $c->full_name }} (/c/{{ $c->slug }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label>Destination URL / WhatsApp Number</label><input type="text" name="destination_value" placeholder="https://... or +919820123456"></div>
            <div class="field" style="display:flex;align-items:flex-end;">
                <button type="submit" class="btn btn-primary btn-block"><x-icon name="plus" class="icon-sm" /> Create Smart Link</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2 class="card-title">Your Permanent Smart Links</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Label</th><th>Permanent URL</th><th>Target</th><th>Clicks</th><th>Status</th><th>Update Target</th></tr></thead>
            <tbody>
            @forelse($links as $link)
                <tr>
                    <td>
                        <strong>{{ $link->label }}</strong>
                        <div class="muted" style="font-size:11.5px;">Channel: {{ $link->source_channel }}</div>
                    </td>
                    <td>
                        <div class="row" style="gap:6px;">
                            <span class="mono">{{ $link->publicUrl() }}</span>
                            <button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $link->publicUrl() }}">Copy</button>
                            <a href="{{ route('public.smart-link.qr', ['code' => $link->code, 'download' => 1]) }}" class="btn btn-secondary btn-sm">QR</a>
                        </div>
                    </td>
                    <td>
                        <span class="badge badge-accent">{{ $link->destination_type }}</span>
                        <div class="muted" style="font-size:11.5px;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            {{ $link->destination_type === 'DIGITAL_CARD' ? $link->digitalCard?->full_name : $link->destination_value }}
                        </div>
                    </td>
                    <td><strong>{{ number_format($link->click_count_total) }}</strong></td>
                    <td><span class="badge {{ $link->is_active ? 'badge-ok' : 'badge-err' }}">{{ $link->is_active ? 'ACTIVE' : 'DISABLED' }}</span></td>
                    <td>
                        <details>
                            <summary class="btn btn-secondary btn-sm" style="list-style:none;">Edit</summary>
                            <form action="{{ route('client.smart-links.update', $link) }}" method="POST" class="card card-pad stack mt-1" style="min-width:260px;">
                                @csrf @method('PUT')
                                <div class="field"><label>Label</label><input type="text" name="label" value="{{ $link->label }}" required></div>
                                <div class="field">
                                    <label>Type</label>
                                    <select name="destination_type">
                                        @foreach(\App\Models\SmartLink::TYPES as $k => $lbl)
                                            <option value="{{ $k }}" @selected($link->destination_type === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field">
                                    <label>Card</label>
                                    <select name="digital_card_id">
                                        <option value="">— None —</option>
                                        @foreach($cards as $c)
                                            <option value="{{ $c->id }}" @selected($link->digital_card_id === $c->id)>{{ $c->full_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field"><label>URL / Phone</label><input type="text" name="destination_value" value="{{ $link->destination_value }}"></div>
                                <label style="display:flex;align-items:center;gap:6px;font-size:12.5px;"><input type="checkbox" name="is_active" value="1" @checked($link->is_active)> Active</label>
                                <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                            </form>
                        </details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-state">No smart links yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($links->hasPages())<div class="pagination-wrap">{{ $links->links() }}</div>@endif
</div>
@endsection
