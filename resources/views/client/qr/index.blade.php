@extends('layouts.panel')
@section('title', 'QR Codes')

@section('content')
<div class="grid-3">
    @foreach($cards as $c)
        <div class="card card-pad" style="text-align:center;">
            <img src="{{ route('public.card.qr', ['slug' => $c->slug]) }}" alt="QR for {{ $c->full_name }}" width="180" height="180" style="margin:0 auto 12px;border:1px solid var(--border);border-radius:12px;padding:8px;background:#fff;">
            <div style="font-weight:700;">{{ $c->full_name }}</div>
            <div class="muted mono" style="font-size:11.5px;margin-bottom:12px;">/c/{{ $c->slug }}</div>
            <div class="row" style="justify-content:center;">
                <a href="{{ route('public.card.qr', ['slug' => $c->slug, 'format' => 'svg', 'download' => 1]) }}" class="btn btn-primary btn-sm">SVG</a>
                <a href="{{ route('public.card.qr', ['slug' => $c->slug, 'format' => 'png', 'download' => 1]) }}" class="btn btn-secondary btn-sm">PNG</a>
            </div>
        </div>
    @endforeach

    @foreach($links as $l)
        <div class="card card-pad" style="text-align:center;">
            <img src="{{ route('public.smart-link.qr', ['code' => $l->code]) }}" alt="QR for {{ $l->label }}" width="180" height="180" style="margin:0 auto 12px;border:1px solid var(--border);border-radius:12px;padding:8px;background:#fff;">
            <div style="font-weight:700;">{{ $l->label }}</div>
            <div class="muted mono" style="font-size:11.5px;margin-bottom:12px;">/t/{{ $l->code }} · {{ $l->destination_type }}</div>
            <div class="row" style="justify-content:center;">
                <a href="{{ route('public.smart-link.qr', ['code' => $l->code, 'format' => 'svg', 'download' => 1]) }}" class="btn btn-primary btn-sm">SVG</a>
                <a href="{{ route('public.smart-link.qr', ['code' => $l->code, 'format' => 'png', 'download' => 1]) }}" class="btn btn-secondary btn-sm">PNG</a>
            </div>
        </div>
    @endforeach
</div>
<p class="muted mt-3" style="font-size:12px;">QR codes are generated on demand with zero duplicate files stored on disk. For distinct NFC tap vs QR scan tracking, create a separate Smart Link with channel set to <strong>QR</strong>.</p>
@endsection
