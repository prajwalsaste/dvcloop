@php
    $ePrimary = $palette['primary'] ?? '#DFC17D';
    $eBg = $palette['background'] ?? '#10100F';
    $eText = $palette['text'] ?? '#D2D2D2';
    $nameParts = preg_split('/\s+/', trim($card->full_name)) ?: [$card->full_name];
    $firstName = array_shift($nameParts);
    $restName = implode(' ', $nameParts);
    $initials = mb_strtoupper(mb_substr($firstName, 0, 1) . mb_substr($restName ?: ' ', 0, 1));
    $phone = $card->primaryContact('PHONE');
    $wa = $card->primaryContact('WHATSAPP');
    $waDigits = $wa ? preg_replace('/\D+/', '', $wa) : null;
    $email = $card->primaryContact('EMAIL');
    $services = $card->activeServices->take(3);
    $allServicesCount = $card->activeServices->count();
    $gallery = $card->galleryMedia->take(3);
    $socials = $card->activeSocialLinks->take(3);
    $extraSocials = $card->activeSocialLinks->slice(3);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $card->full_name }}{{ $card->designation ? ' — ' . $card->designation : '' }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($card->bio ?: $card->company_description ?: $card->full_name), 150) }}">
    <link rel="preload" href="/assets/fonts/cormorant-garamond-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/css/fonts.css">
    <link rel="stylesheet" href="/assets/css/card-base.css">
    <link rel="stylesheet" href="/assets/css/tpl-elite.css">
    <style>
        :root {
            --e-bg: {{ $eBg }};
            --e-primary: {{ $ePrimary }};
            --e-text: {{ $eText }};
        }
    </style>
</head>
<body class="tpl-elite {{ $isPreview ? 'is-preview' : '' }}" data-card-slug="{{ $card->slug }}" data-card-url="{{ $card->publicUrl() }}" data-card-title="{{ $card->full_name }}" data-is-preview="{{ $isPreview ? '1' : '0' }}">
<div class="card-shell">
    <article class="card-frame elite-frame card-safe-bottom">
        <section class="elite-hero">
            @if($card->profile_photo_path)
                <img src="{{ $card->profile_photo_path }}" alt="{{ $card->full_name }}" class="elite-hero-img" width="440" height="580" fetchpriority="high" style="object-position: {{ $card->profile_photo_position ?: 'center 14%' }};">
            @elseif($card->cover_photo_path)
                <img src="{{ $card->cover_photo_path }}" alt="{{ $card->company_name ?: $card->full_name }}" class="elite-hero-img" width="440" height="580" fetchpriority="high" style="object-position: {{ $card->cover_photo_position ?: 'center center' }};">
            @else
                <div class="elite-hero-fallback" aria-label="{{ $card->full_name }}">{{ $initials }}</div>
            @endif
            <div class="elite-hero-fade" aria-hidden="true"></div>

            <header class="elite-topbar">
                <div class="elite-brand">
                    @if($card->company_logo_path)
                        <img src="{{ $card->company_logo_path }}" alt="{{ $card->company_name ?: $card->full_name }} logo" style="height:26px;width:auto;max-width:68px;object-fit:contain;border-radius:4px;flex-shrink:0;" width="26" height="26">
                    @endif
                    <p class="elite-brand-name">{{ $card->full_name }}</p>
                    <span class="elite-brand-line" aria-hidden="true"></span>
                </div>
                <div class="elite-top-actions">
                    <button type="button" class="elite-icon-btn tap-target" data-share-card aria-label="Share card">
                        <x-icon name="share" />
                    </button>
                    <button type="button" class="elite-icon-btn tap-target" data-open-overlay="tl-menu-sheet" aria-label="Open menu">
                        <x-icon name="menu" />
                    </button>
                </div>
            </header>

            @if($card->sectionEnabled('hero'))
            <div class="elite-hero-content">
                <h1 class="elite-name">{{ $firstName }}@if($restName)<br>{{ $restName }}@endif</h1>
                @if($card->designation)
                    <p class="elite-designation">{{ $card->designation }}</p>
                @endif
                <div class="elite-gold-bar" aria-hidden="true"></div>
                @if($card->bio)
                    <p class="elite-bio">{{ $card->bio }}</p>
                @endif
            </div>
            @endif
        </section>

        <div class="elite-cta-wrap">
            <a href="{{ $isPreview ? '#save-contact' : route('public.card.vcard', ['slug' => $card->slug]) }}" class="elite-save-btn tap-target" data-track="save_contact">
                <x-icon name="contact-plus" />
                <span>Save Contact</span>
            </a>
        </div>

        @if($card->sectionEnabled('actions') && ($phone || $waDigits || $email || $card->website_url))
        <nav class="elite-actions" aria-label="Primary actions">
            @if($phone)
                <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="elite-tile tap-target" data-track="call">
                    <x-icon name="phone" /><span>Call</span>
                </a>
            @endif
            @if($waDigits)
                <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener noreferrer" class="elite-tile tap-target" data-track="whatsapp">
                    <x-icon name="whatsapp" /><span>WhatsApp</span>
                </a>
            @endif
            @if($email)
                <a href="mailto:{{ $email }}" class="elite-tile tap-target" data-track="email">
                    <x-icon name="mail" /><span>Email</span>
                </a>
            @endif
            @if($card->website_url)
                <a href="{{ $card->website_url }}" target="_blank" rel="noopener noreferrer" class="elite-tile tap-target" data-track="website">
                    <x-icon name="globe" /><span>Website</span>
                </a>
            @endif
        </nav>
        @endif

        @if($card->sectionEnabled('about') && ($card->company_description || $card->about_photo_path))
        <section class="elite-section" id="about">
            <div class="elite-sec-head">
                <h2 class="elite-sec-title">{{ $card->about_heading ?: 'About My Company' }}</h2>
                <span class="elite-sec-rule" aria-hidden="true"></span>
            </div>
            <div class="elite-about-grid" style="{{ !$card->about_photo_path ? 'grid-template-columns:1fr;' : '' }}">
                @if($card->about_photo_path)
                    <img src="{{ $card->about_photo_path }}" alt="{{ $card->company_name ?: 'Company' }}" class="elite-about-img" width="260" height="172" loading="lazy">
                @endif
                <div>
                    @if($card->company_description)
                        <p class="elite-about-text">{{ $card->company_description }}</p>
                    @endif
                    @if($card->about_cta_url || $card->website_url)
                        <a href="{{ $card->about_cta_url ?: $card->website_url }}" target="_blank" rel="noopener noreferrer" class="elite-learn-more" data-track="website">
                            <span>{{ $card->about_cta_label ?: 'Learn More' }}</span>
                            <x-icon name="arrow-right" />
                        </a>
                    @endif
                </div>
            </div>
        </section>
        @endif

        @include('templates._partials.services', ['card' => $card, 'isPreview' => $isPreview])

        @if($card->sectionEnabled('socials') && $socials->isNotEmpty())
        <footer class="elite-footer">
            <div class="elite-sec-head">
                <h2 class="elite-sec-title">{{ $card->connect_heading ?: 'Connect With Me' }}</h2>
                <span class="elite-sec-rule" aria-hidden="true"></span>
            </div>
            <div class="elite-footer-row">
                @foreach($socials as $social)
                    <a href="{{ $social->url }}" target="_blank" rel="noopener noreferrer" class="elite-social-item tap-target" data-track="{{ in_array($social->platform, ['instagram', 'linkedin', 'website', 'google_review'], true) ? $social->platform : 'social' }}">
                        <x-icon :name="$social->iconName()" />
                        <span>{{ $social->label }}</span>
                    </a>
                @endforeach
            </div>
            @include('templates._partials.extra_links', ['overflowLinks' => $extraSocials, 'pillStyle' => 'background:#1B1B1B;color:#F5F2EB;border:1px solid rgba(223,193,125,0.34);'])
        </footer>
        @endif
    </article>
</div>

@include('templates._partials.overlays', ['card' => $card, 'isPreview' => $isPreview])
<script type="module" src="/assets/js/card.js"></script>
</body>
</html>
