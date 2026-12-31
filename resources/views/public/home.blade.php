<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Socialoop') }} — Digital Visiting Cards &amp; NFC Smart Links</title>
    <meta name="description" content="Multi-tenant Digital Visiting Card and NFC Smart Link platform. Three handcrafted templates, permanent NFC URLs, QR codes, and real-time analytics.">
    <link rel="stylesheet" href="/assets/css/fonts.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<header class="lp-nav">
    <a href="/" class="panel-brand" style="padding:0;">
        <span class="panel-brand-mark">{{ strtoupper(substr(config('app.name', 'Socialoop'), 0, 1)) }}</span>
        <span>{{ config('app.name', 'Socialoop') }}</span>
    </a>
    <div class="row">
        <a href="#templates" class="btn btn-secondary btn-sm">Templates</a>
        <a href="#plans" class="btn btn-secondary btn-sm">Plans</a>
        @auth
            <a href="{{ auth()->user()->isSuperAdmin() ? route('admin.dashboard') : route('client.dashboard') }}" class="btn btn-primary btn-sm">Open Dashboard</a>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary btn-sm">Sign In</a>
        @endauth
    </div>
</header>

<main>
    <section class="lp-hero">
        <span class="lp-eyebrow">Digital Visiting Cards &amp; NFC Smart Links</span>
        <h1 class="lp-h1">One tap opens your brand, contact, and reviews.</h1>
        <p class="lp-lead">Sell and manage digital visiting cards, matte NFC cards, Google Review stands, Instagram tags, and dynamic QR smart links from one fast, lightweight platform.</p>
        <div class="row" style="justify-content:center;">
            <a href="{{ url('/c/aarav-mehta') }}" class="btn btn-primary">Explore Prestige Card</a>
            <a href="{{ url('/c/aarav-mehta-elite') }}" class="btn btn-secondary">Elite Preview</a>
            <a href="{{ url('/c/aarav-mehta-nova') }}" class="btn btn-secondary">Nova Preview</a>
        </div>
    </section>

    <section class="lp-section" id="templates">
        <div style="text-align:center;">
            <h2 style="font-size:22px;font-weight:700;margin:0 0 6px;letter-spacing:-0.02em;">Three Handcrafted Card Templates</h2>
            <p class="secondary" style="margin:0;">Switch between Prestige, Elite, and Nova anytime without losing saved contacts, services, or images.</p>
        </div>
        <div class="lp-showcase">
            @php
                $demoLinks = [
                    'prestige' => ['/c/aarav-mehta', 'Warm cream editorial serif'],
                    'elite' => ['/c/aarav-mehta-elite', 'Dark luxury executive'],
                    'nova' => ['/c/aarav-mehta-nova', 'Modern royal blue & navy'],
                ];
            @endphp
            @foreach($templates as $tpl)
                <div class="lp-frame-preview">
                    <img src="{{ $tpl->preview_image }}" alt="{{ $tpl->name }} template preview" width="360" height="290" loading="lazy">
                    <div class="lp-frame-meta">
                        <div>
                            <div style="font-weight:700;font-size:15px;">{{ $tpl->name }}</div>
                            <div class="muted" style="font-size:12px;">{{ $demoLinks[$tpl->key][1] ?? 'Mobile-first editorial' }}</div>
                        </div>
                        <a href="{{ url($demoLinks[$tpl->key][0] ?? '/c/aarav-mehta') }}" class="btn btn-secondary btn-sm">View Live →</a>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="lp-section">
        <div class="grid-3">
            <div class="card card-pad">
                <x-icon name="nfc" />
                <h3 style="margin:10px 0 4px;font-size:15px;">Permanent Smart Links</h3>
                <p class="secondary" style="margin:0;font-size:13px;">Program one short <span class="mono">/t/CODE</span> URL onto your NFC card or stand. Change the destination from Google Reviews to Instagram or your card anytime.</p>
            </div>
            <div class="card card-pad">
                <x-icon name="qr" />
                <h3 style="margin:10px 0 4px;font-size:15px;">On-Demand SVG &amp; PNG QR</h3>
                <p class="secondary" style="margin:0;font-size:13px;">Generate sharp printable QR codes for business cards, table tents, and brochures without storing duplicate image files.</p>
            </div>
            <div class="card card-pad">
                <x-icon name="shield" />
                <h3 style="margin:10px 0 4px;font-size:15px;">Isolated Multi-Tenancy</h3>
                <p class="secondary" style="margin:0;font-size:13px;">One fast Laravel application and MySQL database safely serving every business client with policies, caching, and WebP compression.</p>
            </div>
        </div>
    </section>

    @if($plans->isNotEmpty())
    <section class="lp-section" id="plans">
        <div style="text-align:center;margin-bottom:24px;">
            <h2 style="font-size:22px;font-weight:700;margin:0 0 6px;letter-spacing:-0.02em;">Configurable Subscription Plans</h2>
            <p class="secondary" style="margin:0;">Every limit, billing cycle, and product bundle is controlled directly from the admin panel.</p>
        </div>
        <div class="grid-3">
            @foreach($plans as $plan)
                <div class="card card-pad" style="display:flex;flex-direction:column;gap:10px;">
                    <div>
                        <div style="font-weight:700;font-size:16px;">{{ $plan->name }}</div>
                        <div class="muted" style="font-size:12px;">{{ ucfirst(strtolower($plan->billing_cycle)) }}</div>
                    </div>
                    <div style="font-size:26px;font-weight:700;letter-spacing:-0.03em;">{{ $plan->formattedPrice() }}</div>
                    <p class="secondary" style="margin:0;font-size:13px;flex:1;">{{ $plan->description }}</p>
                    <ul style="margin:0;padding-left:18px;font-size:12.5px;color:var(--text-secondary);display:grid;gap:4px;">
                        <li>{{ $plan->max_cards > 0 ? $plan->max_cards . ' digital visiting card(s)' : 'Smart link products only (no card required)' }}</li>
                        <li>{{ $plan->max_smart_links }} permanent smart links</li>
                        <li>{{ $plan->max_nfc_devices }} NFC device assignments</li>
                        <li>{{ $plan->storage_mb }} MB media storage</li>
                    </ul>
                </div>
            @endforeach
        </div>
    </section>
    @endif
</main>

<footer class="lp-footer">
    &copy; {{ date('Y') }} {{ config('app.name', 'Socialoop') }}. Built for fast mobile NFC taps and QR scans.
    · <a href="{{ route('privacy') }}">Privacy Policy</a>
    · <a href="{{ route('terms') }}">Terms of Use</a>
</footer>
</body>
</html>
