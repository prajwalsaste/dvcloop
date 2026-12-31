@php
    $nPrimary = $palette['primary'] ?? '#1F3DA8';
    $nBg = $palette['background'] ?? '#EDF1FA';
    $nHeading = $palette['secondary'] ?? '#10204A';
    $nText = $palette['text'] ?? '#223057';
    $nameParts = preg_split('/\s+/', trim($card->full_name)) ?: [$card->full_name];
    $firstName = array_shift($nameParts);
    $restName = implode(' ', $nameParts);
    $initials = mb_strtoupper(mb_substr($firstName, 0, 1) . mb_substr($restName ?: ' ', 0, 1));
    $phone = $card->primaryContact('PHONE');
    $wa = $card->primaryContact('WHATSAPP');
    $waDigits = $wa ? preg_replace('/\D+/', '', $wa) : null;
    $email = $card->primaryContact('EMAIL');
    $gallery = $card->galleryMedia->take(3);
    $services = $card->activeServices->take(3);
    $allServicesCount = $card->activeServices->count();
    $socials = $card->activeSocialLinks->take(2);
    $extraSocials = $card->activeSocialLinks->slice(2);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $card->full_name }}{{ $card->designation ? ' — ' . $card->designation : '' }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($card->bio ?: $card->company_description ?: $card->full_name), 150) }}">
    <link rel="preload" href="/assets/fonts/plus-jakarta-sans-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/css/fonts.css">
    <link rel="stylesheet" href="/assets/css/card-base.css">
    <link rel="stylesheet" href="/assets/css/tpl-nova.css">
    <style>
        :root {
            --n-bg: {{ $nBg }};
            --n-primary: {{ $nPrimary }};
            --n-heading: {{ $nHeading }};
            --n-text: {{ $nText }};
        }
    </style>
</head>
<body class="tpl-nova {{ $isPreview ? 'is-preview' : '' }}" data-card-slug="{{ $card->slug }}" data-card-url="{{ $card->publicUrl() }}" data-card-title="{{ $card->full_name }}" data-is-preview="{{ $isPreview ? '1' : '0' }}">
<div class="card-shell">
    <article class="card-frame nova-frame card-safe-bottom">
        <header class="nova-topbar">
            <div style="display:flex;align-items:center;gap:9px;min-width:0;">
                @if($card->company_logo_path)
                    <img src="{{ $card->company_logo_path }}" alt="{{ $card->company_name ?: $card->full_name }} logo" style="height:28px;width:auto;max-width:70px;object-fit:contain;border-radius:6px;flex-shrink:0;" width="28" height="28">
                @endif
                <p class="nova-brand-name">{{ $firstName }}@if($restName)<br>{{ $restName }}@endif</p>
            </div>
            <div class="nova-top-actions">
                <button type="button" class="nova-icon-btn tap-target" data-share-card aria-label="Share card">
                    <x-icon name="share" />
                </button>
                <button type="button" class="nova-icon-btn tap-target" data-open-overlay="tl-menu-sheet" aria-label="Open menu">
                    <x-icon name="menu" />
                </button>
            </div>
        </header>

        @if($card->sectionEnabled('hero'))
        <section class="nova-hero-card">
            <div class="nova-portrait-panel">
                @if($card->profile_photo_path)
                    <img src="{{ $card->profile_photo_path }}" alt="{{ $card->full_name }}" width="260" height="340" fetchpriority="high" style="object-position: {{ $card->profile_photo_position ?: 'center 15%' }};">
                @else
                    <div class="avatar-fallback" aria-label="{{ $card->full_name }}">{{ $initials }}</div>
                @endif
            </div>
            <div class="nova-hero-text">
                <div class="nova-accent-bar" aria-hidden="true"></div>
                <h1 class="nova-name">{{ $firstName }}@if($restName)<br>{{ $restName }}@endif</h1>
                @if($card->designation)
                    <p class="nova-designation">{{ $card->designation }}</p>
                @endif
                @if($card->bio)
                    <p class="nova-bio">{{ $card->bio }}</p>
                @endif
            </div>
        </section>
        @endif

        <div class="nova-cta-wrap">
            <a href="{{ $isPreview ? '#save-contact' : route('public.card.vcard', ['slug' => $card->slug]) }}" class="nova-save-btn tap-target" data-track="save_contact">
                <x-icon name="contact-plus" />
                <span>Save Contact</span>
            </a>
        </div>

        @if($card->sectionEnabled('actions') && ($phone || $waDigits || $email || $card->website_url))
        <nav class="nova-actions" aria-label="Primary actions">
            @if($phone)
                <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="nova-tile tap-target" data-track="call">
                    <x-icon name="phone" /><span>Call</span>
                </a>
            @endif
            @if($waDigits)
                <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener noreferrer" class="nova-tile tap-target" data-track="whatsapp">
                    <x-icon name="whatsapp" /><span>WhatsApp</span>
                </a>
            @endif
            @if($email)
                <a href="mailto:{{ $email }}" class="nova-tile tap-target" data-track="email">
                    <x-icon name="mail" /><span>Email</span>
                </a>
            @endif
            @if($card->website_url)
                <a href="{{ $card->website_url }}" target="_blank" rel="noopener noreferrer" class="nova-tile tap-target" data-track="website">
                    <x-icon name="globe" /><span>Website</span>
                </a>
            @endif
        </nav>
        @endif

        @if($card->sectionEnabled('feature_tiles'))
        <section class="nova-features">
            @if($card->activeServices->isNotEmpty())
            <button type="button" class="nova-feature-card nova-feature-primary" data-open-overlay="tl-services-sheet" style="text-align:left;">
                <x-icon name="briefcase" />
                <div class="nova-feature-head" style="width:100%;">
                    <h2 class="nova-feature-title">{{ $card->services_heading ?: 'My Services' }}</h2>
                    <x-icon name="arrow-right" />
                </div>
                <p class="nova-feature-desc">{{ $card->services_tile_description ?: 'Strategy, growth, operations and business advisory.' }}</p>
            </button>
            @endif

            @if($card->consultation_url)
            <a href="{{ $card->consultation_url }}" target="_blank" rel="noopener noreferrer" class="nova-feature-card nova-feature-soft" data-track="consultation">
                <x-icon name="calendar" />
                <div class="nova-feature-head">
                    <h2 class="nova-feature-title">{{ $card->consultation_label ?: 'Book a Consultation' }}</h2>
                    <x-icon name="arrow-right" />
                </div>
                <p class="nova-feature-desc">{{ $card->consultation_description ?: "Let's discuss your business goals and next steps." }}</p>
            </a>
            @elseif(!$isPreview && $card->sectionEnabled('enquiry'))
            <button type="button" class="nova-feature-card nova-feature-soft" data-open-overlay="tl-enquiry-sheet" style="text-align:left;">
                <x-icon name="calendar" />
                <div class="nova-feature-head" style="width:100%;">
                    <h2 class="nova-feature-title">Send Enquiry</h2>
                    <x-icon name="arrow-right" />
                </div>
                <p class="nova-feature-desc">{{ $card->consultation_description ?: "Let's discuss your business goals and next steps." }}</p>
            </button>
            @endif
        </section>
        @endif

        @include('templates._partials.services', ['card' => $card, 'isPreview' => $isPreview])

        @if($card->sectionEnabled('socials'))
        <footer class="nova-footer">
            <div class="nova-footer-bar">
                @foreach($socials as $social)
                    <a href="{{ $social->url }}" target="_blank" rel="noopener noreferrer" class="nova-social-item tap-target" data-track="{{ in_array($social->platform, ['instagram', 'linkedin', 'website', 'google_review'], true) ? $social->platform : 'social' }}">
                        <x-icon :name="$social->iconName()" />
                        <span>{{ $social->label }}</span>
                    </a>
                @endforeach
                <button type="button" class="nova-social-item tap-target" data-share-card>
                    <x-icon name="share-up" />
                    <span>Share</span>
                </button>
            </div>
            @include('templates._partials.extra_links', ['overflowLinks' => $extraSocials, 'pillStyle' => 'background:#F7F9FE;color:#10204A;border:1px solid #CED9EE;'])
        </footer>
        @endif
    </article>
</div>

@include('templates._partials.overlays', ['card' => $card, 'isPreview' => $isPreview])
<script type="module" src="/assets/js/card.js"></script>
</body>
</html>
