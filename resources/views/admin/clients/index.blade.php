@extends('layouts.panel')
@section('title', 'Clients')
@section('topbar-actions')
    <a href="{{ route('admin.clients.onboard') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="icon-sm" /> Add New Client (3 Steps)</a>
@endsection

@section('content')
<div class="card card-pad mb-3">
    <form method="GET" action="{{ route('admin.clients.index') }}" class="row">
        <input type="text" name="q" value="{{ $q }}" placeholder="Search client, business, or email..." style="flex:1;min-width:220px;padding:8px 11px;border:1px solid var(--border-strong);border-radius:8px;">
        <select name="status" style="padding:8px 11px;border:1px solid var(--border-strong);border-radius:8px;">
            <option value="">All Statuses</option>
            <option value="ACTIVE" @selected($status === 'ACTIVE')>Active</option>
            <option value="SUSPENDED" @selected($status === 'SUSPENDED')>Inactive / Suspended</option>
        </select>
        <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
    </form>
</div>

<div class="stack">
    @forelse($clients as $c)
        @php
            $primaryCard = $c->digitalCards->first();
        @endphp
        <div class="card card-pad">
            <div class="row-between" style="align-items:flex-start;gap:16px;">
                <div style="display:flex;align-items:center;gap:14px;min-width:0;">
                    <div style="width:52px;height:52px;border-radius:12px;overflow:hidden;background:var(--surface-muted);border:1px solid var(--border);flex-shrink:0;display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--text-secondary);">
                        @if($primaryCard?->profile_photo_path)
                            <img src="{{ $primaryCard->profile_photo_path }}" alt="{{ $primaryCard->full_name }}" style="width:100%;height:100%;object-fit:cover;object-position:{{ $primaryCard->profile_photo_position ?: 'center 20%' }};">
                        @else
                            {{ strtoupper(substr($c->name, 0, 1)) }}
                        @endif
                    </div>
                    <div style="min-width:0;">
                        <div class="row" style="gap:8px;">
                            <a href="{{ route('admin.clients.show', $c) }}" style="font-size:15px;font-weight:700;color:var(--text);">{{ $c->name }}</a>
                            <span class="badge {{ $c->status === 'ACTIVE' ? 'badge-ok' : 'badge-err' }}">{{ $c->status === 'ACTIVE' ? 'ACTIVE' : 'INACTIVE' }}</span>
                            @if($primaryCard)
                                <span class="badge badge-accent">{{ $primaryCard->template?->name }} · {{ $primaryCard->status }}</span>
                            @endif
                        </div>
                        <div class="secondary" style="font-size:12.5px;">
                            {{ $c->contact_name }} · {{ $c->email }} · {{ $c->phone ?: 'No phone' }}
                        </div>
                        @if($primaryCard)
                            <div class="muted mono" style="font-size:11.5px;margin-top:2px;">{{ $primaryCard->publicUrl() }}</div>
                        @else
                            <div class="muted" style="font-size:11.5px;margin-top:2px;">No visiting card yet ({{ $c->smartLinks->count() }} smart link{{ $c->smartLinks->count() === 1 ? '' : 's' }})</div>
                        @endif
                    </div>
                </div>

                <div class="row" style="gap:7px;">
                    <a href="{{ route('admin.clients.edit', $c) }}" class="btn btn-secondary btn-sm">Edit Client</a>

                    @if($primaryCard)
                        <a href="{{ route('client.cards.edit', $primaryCard) }}" class="btn btn-primary btn-sm">Edit Card</a>
                        @if($primaryCard->status === 'PUBLISHED')
                            <a href="{{ $primaryCard->publicUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">View Live Card</a>
                        @endif
                        <button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $primaryCard->publicUrl() }}">Copy Card Link</button>
                        <a href="{{ route('public.card.qr', ['slug' => $primaryCard->slug, 'format' => 'png', 'download' => 1]) }}" class="btn btn-secondary btn-sm">Download QR</a>
                    @else
                        <form action="{{ route('admin.clients.create-card', $c) }}" method="POST" style="display:inline;">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">Create Card</button>
                        </form>
                    @endif

                    <form action="{{ route('admin.clients.status', $c) }}" method="POST" style="display:inline;">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn {{ $c->status === 'ACTIVE' ? 'btn-danger' : 'btn-secondary' }} btn-sm">
                            {{ $c->status === 'ACTIVE' ? 'Deactivate' : 'Activate' }}
                        </button>
                    </form>
                </div>
            </div>

            @if($c->digitalCards->count() > 1)
                <div class="row mt-2" style="padding-top:10px;border-top:1px solid var(--border);gap:8px;">
                    <span class="muted" style="font-size:12px;">All cards ({{ $c->digitalCards->count() }}):</span>
                    @foreach($c->digitalCards as $card)
                        <a href="{{ route('client.cards.edit', $card) }}" class="btn btn-secondary btn-sm" style="min-height:26px;font-size:11.5px;">
                            Edit {{ $card->full_name }} ({{ $card->template?->name }})
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    @empty
        <div class="card card-pad empty-state">
            <p>No clients found. Add your first client in under 2 minutes.</p>
            <a href="{{ route('admin.clients.onboard') }}" class="btn btn-primary btn-sm">Add New Client</a>
        </div>
    @endforelse
</div>

@if($clients->hasPages())<div class="card mt-3">{{ $clients->links() }}</div>@endif
@endsection
