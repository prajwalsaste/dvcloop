@extends('layouts.panel')
@section('title', 'Template Gallery')

@section('content')
@if($activeCard)
    <div class="card card-pad mb-3 row-between">
        <div>
            <strong>Editing Template For:</strong> {{ $activeCard->full_name }}
            <span class="badge badge-accent">{{ $activeCard->template?->name }}</span>
        </div>
        <div class="row">
            @if($cards->count() > 1)
                <form method="GET" action="{{ route('client.templates.index') }}">
                    <select name="card_id" onchange="this.form.submit()" style="padding:6px 10px;border:1px solid var(--border-strong);border-radius:8px;">
                        @foreach($cards as $c)
                            <option value="{{ $c->id }}" @selected($c->id === $activeCard->id)>{{ $c->full_name }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
            <a href="{{ route('client.cards.edit', $activeCard) }}" class="btn btn-secondary btn-sm">Open Card Editor</a>
        </div>
    </div>
@endif

<div class="grid-3">
    @foreach($templates as $tpl)
        @php $isSelected = $activeCard && $activeCard->template_id === $tpl->id; @endphp
        <div class="tpl-card {{ $isSelected ? 'is-selected' : '' }}">
            <div class="tpl-thumb">
                @if($activeCard)
                    <iframe src="{{ route('client.cards.preview', ['card' => $activeCard->id, 'template' => $tpl->key]) }}" title="{{ $tpl->name }} preview" loading="lazy"></iframe>
                @else
                    <img src="{{ $tpl->preview_image }}" alt="{{ $tpl->name }} template">
                @endif
            </div>
            <div class="tpl-body">
                <div class="row-between">
                    <h3>{{ $tpl->name }}</h3>
                    @if($isSelected)
                        <span class="badge badge-ok">Selected</span>
                    @endif
                </div>
                <p>{{ $tpl->description }}</p>
                <div class="row mt-1">
                    @if($activeCard)
                        <a href="{{ route('client.cards.preview', ['card' => $activeCard->id, 'template' => $tpl->key]) }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">Preview</a>
                        <form action="{{ route('client.cards.template', $activeCard) }}" method="POST">
                            @csrf
                            <input type="hidden" name="template_id" value="{{ $tpl->id }}">
                            <input type="hidden" name="reset_colors" value="1">
                            <button type="submit" class="btn {{ $isSelected ? 'btn-secondary' : 'btn-primary' }} btn-sm">{{ $isSelected ? 'Active' : 'Select Template' }}</button>
                        </form>
                    @else
                        <a href="{{ url('/c/' . ($tpl->key === 'prestige' ? 'aarav-mehta' : 'aarav-mehta-' . $tpl->key)) }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">Live Sample</a>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
