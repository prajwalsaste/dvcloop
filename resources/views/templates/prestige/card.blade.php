@php
    $pPrimary = $palette['primary'] ?? '#B64C17';
    $pBg = $palette['background'] ?? '#F4EBDE';
    $pText = $palette['text'] ?? '#302923';
    $pHeading = $palette['secondary'] ?? '#382418';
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
    <link rel="stylesheet" href="/assets/css/tpl-prestige.css">
    <style>
        :root {
            --p-bg: {{ $pBg }};
            --p-primary: {{ $pPrimary }};
            --p-heading: {{ $pHeading }};
            --p-text: {{ $pText }};
        }
    </style>
</head>
<body class="tpl-prestige {{ $isPreview ? 'is-preview' : '' }}" data-card-slug="{{ $card->slug }}" data-card-url="{{ $card->publicUrl() }}" data-card-title="{{ $card->full_name }}" data-is-preview="{{ $isPreview ? '1' : '0' }}">
<div class="card-shell">
    <article class="card-frame prestige-frame card-safe-bottom">
        <div class="prestige-corner-swoosh" aria-hidden="true"></div>
        <svg class="prestige-botanical" viewBox="0 0 80 100" fill="#8C8058" aria-hidden="true">
            <path d="M12 10c14 4 22 18 18 32-12-4-22-16-18-32z"/>
            <path d="M36 22c12-6 26-2 32 10-12 8-26 4-32-10z"/>
            <path d="M6 46c14-2 26 8 28 22-14 2-26-8-28-22z"/>
            <path d="M20 70c8 2 14 10 12 20-8-2-14-10-12-20z" opacity=".55"/>
        </svg>

        <header class="prestige-topbar">
            <div class="prestige-brand">
                @if($card->company_logo_path)
                    <img src="{{ $card->company_logo_path }}" alt="{{ $card->company_name ?: $card->full_name }} logo" style="height:28px;width:auto;max-width:72px;object-fit:contain;border-radius:4px;flex-shrink:0;" width="28" height="28">
                @endif
                <p class="prestige-brand-name">{{ $firstName }}@if($restName)<br>{{ $restName }}@endif</p>
                <span class="prestige-brand-line" aria-hidden="true"></span>
            </div>
            <div class="prestige-top-actions">
                <button type="button" class="prestige-icon-btn tap-target" data-share-card aria-label="Share card">
                    <x-icon name="share" />
                </button>
                <button type="button" class="prestige-icon-btn tap-target" data-open-overlay="tl-menu-sheet" aria-label="Open menu">
                    <x-icon name="menu" />
                </button>
            </div>
        </header>

        @if($card->sectionEnabled('hero'))
        <section class="prestige-hero">
            <div>
                @if($card->tagline)
                    <p class="prestige-eyebrow">{{ $card->tagline }}</p>
                @endif
                <h1 class="prestige-name">{{ $firstName }}@if($restName)<br>{{ $restName }}@endif</h1>
                @if($card->designation)
                    <p class="prestige-designation">{{ $card->designation }}</p>
                @endif
                <div class="prestige-accent-bar" aria-hidden="true"></div>
                @if($card->bio)
                    <p class="prestige-bio">{{ $card->bio }}</p>
                @endif
            </div>
            <div class="prestige-portrait-wrap">
                @if($card->profile_photo_path)
                    <img src="{{ $card->profile_photo_path }}" alt="{{ $card->full_name }}" width="320" height="410" fetchpriority="high" style="object-position: {{ $card->profile_photo_position ?: 'center 20%' }};">
                @else
                    <div class="avatar-fallback" aria-label="{{ $card->full_name }}">{{ $initials }}</div>
                @endif
            </div>
        </section>
        @endif

        <div class="prestige-cta-wrap">
            <a href="{{ $isPreview ? '#save-contact' : route('public.card.vcard', ['slug' => $card->slug]) }}" class="prestige-save-btn tap-target" data-track="save_contact">
                <x-icon name="contact-plus" />
                <span>Save Contact</span>
            </a>
        </div>

        @if($card->sectionEnabled('actions') && ($phone || $waDigits || $email))
        <nav class="prestige-actions" aria-label="Primary actions">
            @if($phone)
                <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="prestige-action tap-target" data-track="call">
                    <x-icon name="phone" />
                    <span>Call</span>
                </a>
            @endif
            @if($waDigits)
                <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener noreferrer" class="prestige-action tap-target" data-track="whatsapp">
                    <x-icon name="whatsapp" />
                    <span>WhatsApp</span>
                </a>
            @endif
            @if($email)
                <a href="mailto:{{ $email }}" class="prestige-action tap-target" data-track="email">
                    <x-icon name="mail" />
                    <span>Email</span>
                </a>
            @endif
        </nav>
        @endif

        @include('templates._partials.services', ['card' => $card, 'isPreview' => $isPreview])

        @if($card->sectionEnabled('socials'))
        <footer class="prestige-footer">
            <div class="prestige-footer-row">
                @foreach($socials as $social)
                    <a href="{{ $social->url }}" target="_blank" rel="noopener noreferrer" class="prestige-social-item tap-target" data-track="{{ in_array($social->platform, ['instagram', 'linkedin', 'website', 'google_review'], true) ? $social->platform : 'social' }}">
                        <x-icon :name="$social->iconName()" />
                        <span>{{ $social->label }}</span>
                    </a>
                @endforeach
                <button type="button" class="prestige-social-item tap-target" data-share-card>
                    <x-icon name="share-up" />
                    <span>Share</span>
                </button>
            </div>
            @include('templates._partials.extra_links', ['overflowLinks' => $extraSocials, 'pillStyle' => 'background:#EAE0D2;color:#382418;border:1px solid rgba(56,36,24,0.12);'])
            <div class="prestige-bottom-swoosh" aria-hidden="true"></div>
        </footer>
        @endif
    </article>
</div>

@include('templates._partials.overlays', ['card' => $card, 'isPreview' => $isPreview])
<script type="module" src="/assets/js/card.js"></script>
</body>
</html>
