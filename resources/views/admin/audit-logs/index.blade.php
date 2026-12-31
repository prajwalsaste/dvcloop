@extends('layouts.panel')
@section('title', 'Audit Logs')

@section('content')
<div class="card">
    <div class="card-head"><h2 class="card-title">Security &amp; Activity Audit Trail</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>When</th><th>Action</th><th>Actor</th><th>Client</th><th>Subject</th></tr></thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="muted" style="white-space:nowrap;">{{ $log->created_at?->format('d M H:i') }}</td>
                    <td class="mono"><strong>{{ $log->action }}</strong></td>
                    <td>{{ $log->user?->email ?? 'system' }}</td>
                    <td>{{ $log->tenant?->name ?? '—' }}</td>
                    <td class="muted mono">{{ $log->subject_type }}{{ $log->subject_id ? '#' . $log->subject_id : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty-state">No audit logs recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())<div class="pagination-wrap">{{ $logs->links() }}</div>@endif
</div>
@endsection
