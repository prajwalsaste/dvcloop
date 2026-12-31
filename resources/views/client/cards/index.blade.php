@extends('layouts.panel')
@section('title', 'My Digital Cards')

@section('content')
<div class="grid-3 mb-3">
    @forelse($cards as $c)
        <div class="card" style="overflow:hidden;display:flex;flex-direction:column;">
            <div style="height:175px;background:var(--surface-muted);overflow:hidden;position:relative;">
                @if($c->profile_photo_path)
                    <img src="{{ $c->profile_photo_path }}" alt="{{ $c->full_name }}" style="width:100%;height:100%;object-fit:cover;object-position:center 20%;">
                @else
                    <div style="height:100%;display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-weight:600;">No Photo</div>
                @endif
                <span class="badge {{ $c->status === 'PUBLISHED' ? 'badge-ok' : 'badge-warn' }}" style="position:absolute;top:10px;right:10px;">{{ $c->status }}</span>
            </div>
            <div class="card-pad" style="flex:1;display:flex;flex-direction:column;gap:8px;">
                <div>
                    <div style="font-weight:700;font-size:15px;">{{ $c->full_name }}</div>
                    <div class="muted" style="font-size:12px;">{{ $c->template?->name }} · <span class="mono">/c/{{ $c->slug }}</span></div>
                </div>
                <div class="muted" style="font-size:12px;">{{ number_format($c->view_count_total) }} total views @if($c->has_unpublished_changes) · <strong style="color:var(--warn-fg);">Unpublished draft</strong> @endif</div>
                <div class="row mt-1">
                    <a href="{{ route('client.cards.edit', $c) }}" class="btn btn-primary btn-sm"><x-icon name="edit" class="icon-sm" /> Edit Card</a>
                    @if($c->status === 'PUBLISHED')
                        <a href="{{ $c->publicUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm"><x-icon name="external" class="icon-sm" /> Open</a>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="card card-pad col-span-2 empty-state">
            <p>You do not have any digital visiting cards yet.</p>
        </div>
    @endforelse
</div>

@if($cards instanceof \Illuminate\Pagination\LengthAwarePaginator && $cards->hasPages())
    <div class="card mb-3">{{ $cards->links() }}</div>
@endif

<div class="card">
    <div class="card-head">
        <div>
            <h2 class="card-title">Create New Digital Visiting Card</h2>
            <p class="card-subtitle">Select an approved template. You can change templates anytime without losing content.</p>
        </div>
    </div>
    <div class="card-pad">
        <form action="{{ route('client.cards.store') }}" method="POST" class="form-grid-3">
            @csrf
            <div class="field"><label for="nc-name">Full Name</label><input id="nc-name" type="text" name="full_name" required maxlength="120" placeholder="Meera Sharma"></div>
            <div class="field"><label for="nc-desig">Designation</label><input id="nc-desig" type="text" name="designation" maxlength="160" placeholder="Founder & Architect"></div>
            <div class="field">
                <label for="nc-tpl">Template</label>
                <select id="nc-tpl" name="template_id" required>
                    @foreach($templates as $tpl)
                        <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label for="nc-company">Company Name</label><input id="nc-company" type="text" name="company_name" maxlength="160" value="{{ $tenant->name }}"></div>
            <div class="field"><label for="nc-slug">Custom Slug (optional)</label><input id="nc-slug" type="text" name="slug" maxlength="100" placeholder="meera-sharma"></div>
            <div class="field" style="display:flex;align-items:flex-end;">
                <button type="submit" class="btn btn-primary btn-block"><x-icon name="plus" class="icon-sm" /> Create Card</button>
            </div>
        </form>
    </div>
</div>
@endsection
