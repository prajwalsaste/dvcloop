@extends('layouts.panel')
@section('title', 'Digital Visiting Cards')

@section('content')
<div class="card">
    <div class="card-head">
        <h2 class="card-title">All Tenant Cards</h2>
        <div class="row">
            <a href="{{ route('admin.cards.index') }}" class="btn {{ !$status ? 'btn-primary' : 'btn-secondary' }} btn-sm">All</a>
            <a href="{{ route('admin.cards.index', ['status' => 'PUBLISHED']) }}" class="btn {{ $status === 'PUBLISHED' ? 'btn-primary' : 'btn-secondary' }} btn-sm">Published</a>
            <a href="{{ route('admin.cards.index', ['status' => 'DISABLED']) }}" class="btn {{ $status === 'DISABLED' ? 'btn-primary' : 'btn-secondary' }} btn-sm">Disabled</a>
        </div>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Card</th><th>Client</th><th>Template</th><th>Views</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($cards as $c)
                <tr>
                    <td><strong>{{ $c->full_name }}</strong><div class="mono muted">/c/{{ $c->slug }}</div></td>
                    <td><a href="{{ route('admin.clients.show', $c->tenant_id) }}" style="color:var(--accent);font-weight:500;">{{ $c->tenant?->name }}</a></td>
                    <td>{{ $c->template?->name }}</td>
                    <td>{{ number_format($c->view_count_total) }}</td>
                    <td><span class="badge {{ $c->status === 'PUBLISHED' ? 'badge-ok' : 'badge-warn' }}">{{ $c->status }}</span></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <a href="{{ route('client.cards.edit', $c) }}" class="btn btn-primary btn-sm">Edit Card</a>
                        <a href="{{ $c->publicUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">View Live</a>
                        <form action="{{ route('admin.cards.status', $c) }}" method="POST" style="display:inline;">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn-secondary btn-sm">{{ $c->status === 'PUBLISHED' ? 'Disable' : 'Enable' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-state">No digital visiting cards found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($cards->hasPages())<div class="pagination-wrap">{{ $cards->links() }}</div>@endif
</div>
@endsection
