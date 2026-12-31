@extends('layouts.panel')
@section('title', 'Templates')

@section('content')
<div class="grid-3">
    @foreach($templates as $tpl)
        <div class="tpl-card">
            <div class="tpl-thumb"><img src="{{ $tpl->preview_image }}" alt="{{ $tpl->name }}"></div>
            <div class="tpl-body">
                <div class="row-between">
                    <h3>{{ $tpl->name }}</h3>
                    <span class="badge {{ $tpl->is_active ? 'badge-ok' : 'badge-warn' }}">{{ $tpl->is_active ? 'ACTIVE' : 'HIDDEN' }}</span>
                </div>
                <p>{{ $tpl->description }}</p>
                <div class="muted" style="font-size:12px;">Used by <strong>{{ $tpl->cards_count }}</strong> card(s)</div>
                <div class="row">
                    <a href="{{ url('/c/' . ($tpl->key === 'prestige' ? 'aarav-mehta' : 'aarav-mehta-' . $tpl->key)) }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">Demo Preview</a>
                    <form action="{{ route('admin.templates.toggle', $tpl) }}" method="POST">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-secondary btn-sm">{{ $tpl->is_active ? 'Disable' : 'Enable' }}</button>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
