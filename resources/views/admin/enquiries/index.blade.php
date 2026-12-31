@extends('layouts.panel')
@section('title', 'All Enquiries')

@section('content')
<div class="stat-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));">
    <div class="stat-card"><div class="stat-label">New Enquiries</div><div class="stat-value">{{ $newCount }}</div></div>
    <div class="stat-card"><div class="stat-label">Matching Records</div><div class="stat-value">{{ $enquiries->total() }}</div></div>
</div>

<div class="card card-pad mb-3">
    <form method="GET" action="{{ route('admin.enquiries.index') }}" class="row">
        <input type="text" name="q" value="{{ $q }}" placeholder="Search visitor, phone, email, or message..." style="flex:1;min-width:200px;padding:8px 11px;border:1px solid var(--border-strong);border-radius:8px;">
        <select name="tenant_id" style="padding:8px 11px;border:1px solid var(--border-strong);border-radius:8px;">
            <option value="">All Clients</option>
            @foreach($tenants as $t)
                <option value="{{ $t->id }}" @selected((string)$tenantId === (string)$t->id)>{{ $t->name }}</option>
            @endforeach
        </select>
        <select name="card_id" style="padding:8px 11px;border:1px solid var(--border-strong);border-radius:8px;">
            <option value="">All Cards</option>
            @foreach($cards as $c)
                <option value="{{ $c->id }}" @selected((string)$cardId === (string)$c->id)>{{ $c->full_name }}</option>
            @endforeach
        </select>
        <select name="status" style="padding:8px 11px;border:1px solid var(--border-strong);border-radius:8px;">
            <option value="">All Statuses</option>
            @foreach(\App\Models\Enquiry::STATUSES as $k => $lbl)
                <option value="{{ $k }}" @selected($status === $k)>{{ $lbl }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
    </form>
</div>

<div class="stack">
    @forelse($enquiries as $enq)
        @php
            $waDigits = $enq->phone ? preg_replace('/\D+/', '', $enq->phone) : '';
            $badgeClass = match ($enq->status) {
                'NEW' => 'badge-accent',
                'CONTACTED', 'IN_PROGRESS' => 'badge-warn',
                'CONVERTED' => 'badge-ok',
                default => '',
            };
        @endphp
        <div class="card card-pad">
            <div class="row-between" style="align-items:flex-start;gap:12px;">
                <div>
                    <div class="row" style="gap:8px;">
                        <strong style="font-size:15px;">{{ $enq->name }}</strong>
                        <span class="badge {{ $badgeClass }}">{{ \App\Models\Enquiry::STATUSES[$enq->status] ?? $enq->status }}</span>
                        <span class="badge">{{ $enq->tenant?->name }}</span>
                        @if($enq->service)<span class="badge">{{ $enq->service->title }}</span>@endif
                    </div>
                    <div class="secondary" style="font-size:12.5px;margin-top:2px;">
                        {{ $enq->phone ?: 'No phone' }} @if($enq->email) · {{ $enq->email }} @endif · Card: <strong>{{ $enq->card?->full_name ?? '—' }}</strong> · {{ $enq->created_at->format('d M Y, h:i A') }}
                    </div>
                    <p style="margin:8px 0 0;font-size:13.5px;line-height:1.5;">{{ $enq->message }}</p>
                </div>
                <div class="row" style="gap:6px;">
                    @if($enq->phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $enq->phone) }}" class="btn btn-secondary btn-sm">Call</a>@endif
                    @if($waDigits)<a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">WhatsApp</a>@endif
                    @if($enq->email)<a href="mailto:{{ $enq->email }}" class="btn btn-secondary btn-sm">Email</a>@endif
                </div>
            </div>
            <form action="{{ route('admin.enquiries.update', $enq) }}" method="POST" class="row mt-2" style="padding-top:10px;border-top:1px solid var(--border);gap:8px;">
                @csrf @method('PATCH')
                <select name="status" style="padding:6px 10px;border:1px solid var(--border-strong);border-radius:8px;font-size:12.5px;">
                    @foreach(\App\Models\Enquiry::STATUSES as $k => $lbl)
                        <option value="{{ $k }}" @selected($enq->status === $k)>{{ $lbl }}</option>
                    @endforeach
                </select>
                <input type="text" name="notes" value="{{ $enq->notes }}" placeholder="Add private follow-up note..." maxlength="2000" style="flex:1;min-width:200px;padding:6px 10px;border:1px solid var(--border-strong);border-radius:8px;font-size:12.5px;">
                <button type="submit" class="btn btn-primary btn-sm">Save</button>
            </form>
        </div>
    @empty
        <div class="card card-pad empty-state"><p>No enquiries matched your filters.</p></div>
    @endforelse
</div>

@if($enquiries->hasPages())<div class="card mt-3">{{ $enquiries->links() }}</div>@endif
@endsection
