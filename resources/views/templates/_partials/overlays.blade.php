{{-- Shared reusable overlays across Prestige, Elite & Nova (Work & Insights removed; lightbox kept for Service/Product full-image view) --}}
@php
    $cardUrl = $isPreview ? url('/c/' . $card->slug) : $card->publicUrl();
    $qrUrl = $isPreview ? '#' : route('public.card.qr', ['slug' => $card->slug]);
    $qrDownloadSvg = $isPreview ? '#' : route('public.card.qr', ['slug' => $card->slug, 'format' => 'svg', 'download' => 1]);
    $qrDownloadPng = $isPreview ? '#' : route('public.card.qr', ['slug' => $card->slug, 'format' => 'png', 'download' => 1]);
    $activeServices = $card->activeServices ?? collect();
    $hasServices = $activeServices->isNotEmpty() && $card->sectionEnabled('services');
    $wa = $card->primaryContact('WHATSAPP');
    $ownerEmail = $card->primaryContact('EMAIL');
    $hasEnquiry = !$isPreview && $card->sectionEnabled('enquiry') && ($wa || $ownerEmail);
@endphp

{{-- Menu Drawer --}}
<div class="tl-overlay" id="tl-menu-sheet" aria-hidden="true" role="dialog" aria-modal="true" aria-label="Card menu">
    <div class="tl-sheet">
        <div class="tl-sheet-head">
            <h2 class="tl-sheet-title">{{ $card->full_name }}</h2>
            <button type="button" class="tl-close" data-close-overlay aria-label="Close menu"><x-icon name="close" /></button>
        </div>
        <div class="tl-menu-list">
            @if(!$isPreview)
                <a href="{{ route('public.card.vcard', ['slug' => $card->slug]) }}" class="tl-menu-item" data-track="save_contact" data-close-only>
                    <x-icon name="contact-plus" /> Save Contact (.vcf)
                </a>
                <button type="button" class="tl-menu-item" data-open-overlay="tl-qr-sheet">
                    <x-icon name="qr" /> Show &amp; Download QR Code
                </button>
            @endif
            @if($hasServices)
                <button type="button" class="tl-menu-item" data-scroll-or-open="#services" data-fallback-overlay="tl-services-sheet">
                    <x-icon name="briefcase" /> View {{ $card->services_heading ?: 'Services & Products' }}
                </button>
            @endif
            @if($hasEnquiry)
                <button type="button" class="tl-menu-item" data-open-overlay="tl-enquiry-sheet">
                    <x-icon name="mail" /> Send an Enquiry
                </button>
            @endif
            @if($card->google_review_url)
                <a href="{{ $card->google_review_url }}" target="_blank" rel="noopener noreferrer" class="tl-menu-item" data-track="google_review" data-close-only>
                    <x-icon name="star" /> Leave a Google Review
                </a>
            @endif
            @if($card->google_maps_url)
                <a href="{{ $card->google_maps_url }}" target="_blank" rel="noopener noreferrer" class="tl-menu-item" data-track="location" data-close-only>
                    <x-icon name="map-pin" /> Open Location in Maps
                </a>
            @endif
            @if($card->consultation_url)
                <a href="{{ $card->consultation_url }}" target="_blank" rel="noopener noreferrer" class="tl-menu-item" data-track="consultation" data-close-only>
                    <x-icon name="calendar" /> {{ $card->consultation_label ?: 'Book a Consultation' }}
                </a>
            @endif
            @if($card->website_url)
                <a href="{{ $card->website_url }}" target="_blank" rel="noopener noreferrer" class="tl-menu-item" data-track="website" data-close-only>
                    <x-icon name="globe" /> Visit Website
                </a>
            @endif
            <button type="button" class="tl-menu-item" data-copy-text="{{ $cardUrl }}">
                <x-icon name="copy" /> Copy Card Link
            </button>
        </div>
    </div>
</div>

{{-- QR Modal --}}
@if(!$isPreview)
<div class="tl-overlay" id="tl-qr-sheet" aria-hidden="true" role="dialog" aria-modal="true" aria-label="QR Code">
    <div class="tl-sheet">
        <div class="tl-sheet-head">
            <h2 class="tl-sheet-title">Scan or Download QR</h2>
            <button type="button" class="tl-close" data-close-overlay aria-label="Close"><x-icon name="close" /></button>
        </div>
        <div class="tl-qr-box">
            <img src="{{ $qrUrl }}" alt="QR code for {{ $card->full_name }}" width="210" height="210">
            <div style="font-size:0.78rem;color:#5a5f6d;word-break:break-all;text-align:center;">{{ $cardUrl }}</div>
            <div class="tl-qr-actions">
                <a href="{{ $qrDownloadSvg }}" download class="tl-btn"><x-icon name="download" /> SVG</a>
                <a href="{{ $qrDownloadPng }}" download class="tl-btn tl-btn-outline"><x-icon name="download" /> PNG</a>
            </div>
            <button type="button" class="tl-btn tl-btn-outline" style="width:100%;" data-copy-text="{{ $cardUrl }}">
                <x-icon name="copy" /> Copy Card Link
            </button>
        </div>
    </div>
</div>
@endif

{{-- Services Quick Sheet (fallback) --}}
@if($hasServices)
<div class="tl-overlay" id="tl-services-sheet" aria-hidden="true" role="dialog" aria-modal="true" aria-label="Services and Products">
    <div class="tl-sheet">
        <div class="tl-sheet-head">
            <h2 class="tl-sheet-title">{{ $card->services_heading ?: 'Services & Products' }}</h2>
            <button type="button" class="tl-close" data-close-overlay aria-label="Close"><x-icon name="close" /></button>
        </div>
        <div style="display:grid;gap:12px;">
            @foreach($activeServices as $srv)
                <div style="border-radius:14px;overflow:hidden;border:1px solid #e6e8ee;background:#f9fafc;">
                    @if($srv->image_path)
                        <button type="button" data-lightbox-src="{{ $srv->image_path }}" data-lightbox-alt="{{ $srv->title }}" style="display:block;width:100%;aspect-ratio:16/10;background:#eceff5;">
                            <img src="{{ $srv->image_path }}" alt="{{ $srv->title }}" style="width:100%;height:100%;object-fit:{{ $srv->image_fit ?: 'cover' }};object-position:{{ $srv->image_position ?: 'center center' }};" loading="lazy">
                        </button>
                    @endif
                    <div style="padding:12px;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                            <strong style="font-size:0.95rem;">{{ $srv->title }}</strong>
                            @if($srv->price)
                                <span style="font-size:0.78rem;font-weight:700;color:#1f3da8;">{{ $srv->price }}</span>
                            @endif
                        </div>
                        @if($srv->description)
                            <p style="margin:5px 0 8px;font-size:0.82rem;color:#525663;line-height:1.45;">{{ $srv->description }}</p>
                        @endif
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            @if($srv->url)
                                <a href="{{ $srv->url }}" target="_blank" rel="noopener noreferrer" class="tl-btn tl-btn-outline" style="min-height:36px;padding:6px 12px;font-size:0.8rem;">View Details</a>
                            @endif
                            @if($hasEnquiry)
                                <button type="button" data-enquire-service="{{ $srv->id ?? '' }}" data-enquire-title="{{ $srv->title }}" class="tl-btn" style="min-height:36px;padding:6px 12px;font-size:0.8rem;">Send Enquiry</button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- Privacy-first Enquiry Form (dispatches directly to Client WhatsApp or Email; never permanently stored in DB) --}}
@if($hasEnquiry)
<div class="tl-overlay" id="tl-enquiry-sheet" aria-hidden="true" role="dialog" aria-modal="true" aria-label="Send an enquiry">
    <div class="tl-sheet">
        <div class="tl-sheet-head">
            <h2 class="tl-sheet-title">Send an Enquiry</h2>
            <button type="button" class="tl-close" data-close-overlay aria-label="Close"><x-icon name="close" /></button>
        </div>
        <p style="margin:-6px 0 12px;font-size:0.78rem;color:#5e6472;">Sent directly to {{ $card->full_name }}'s {{ $wa && $ownerEmail ? 'WhatsApp or Email' : ($wa ? 'WhatsApp' : 'Email') }}. Personal details are not stored on our server.</p>
        <div id="tl-enq-feedback" style="display:none;" class="tl-alert-ok" role="status"></div>
        <a id="tl-enq-launch" href="#" target="_blank" rel="noopener noreferrer" class="tl-btn" style="display:none;width:100%;margin-bottom:12px;">Open Now →</a>
        <form action="{{ route('public.card.enquiry', ['slug' => $card->slug]) }}" method="POST" class="tl-form" id="tl-enquiry-form">
            @csrf
            <input type="text" name="website_hp" value="" tabindex="-1" autocomplete="off" style="display:none;" aria-hidden="true">
            <input type="hidden" name="service_title" id="enq-service-title" value="">
            <div class="tl-field">
                <label for="enq-name">Full Name *</label>
                <input id="enq-name" name="name" type="text" required maxlength="120" placeholder="Priya Nair">
            </div>
            <div class="tl-field">
                <label for="enq-phone">Mobile Number *</label>
                <input id="enq-phone" name="phone" type="tel" required maxlength="40" placeholder="+91 98200 00000">
            </div>
            <div class="tl-field">
                <label for="enq-email">Email Address <span style="font-weight:400;color:#767e90;">(optional)</span></label>
                <input id="enq-email" name="email" type="email" maxlength="160" placeholder="you@company.com">
            </div>
            @if($hasServices)
            <div class="tl-field">
                <label for="enq-service">Interested Service / Product</label>
                <select id="enq-service" name="service_id">
                    <option value="">— Select an option —</option>
                    @foreach($activeServices as $srv)
                        <option value="{{ $srv->id ?? '' }}" data-title="{{ $srv->title }}">{{ $srv->title }}{{ $srv->price ? ' (' . $srv->price . ')' : '' }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            @if($wa && $ownerEmail)
            <div class="tl-field">
                <label>Send Enquiry Via</label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                    <label style="display:flex;align-items:center;justify-content:center;gap:6px;padding:9px;border:1px solid #d4d7e0;border-radius:10px;cursor:pointer;font-weight:600;margin:0;">
                        <input type="radio" name="channel" value="whatsapp" checked> WhatsApp
                    </label>
                    <label style="display:flex;align-items:center;justify-content:center;gap:6px;padding:9px;border:1px solid #d4d7e0;border-radius:10px;cursor:pointer;font-weight:600;margin:0;">
                        <input type="radio" name="channel" value="email"> Email
                    </label>
                </div>
            </div>
            @elseif($wa)
                <input type="hidden" name="channel" value="whatsapp">
            @else
                <input type="hidden" name="channel" value="email">
            @endif
            <div class="tl-field">
                <label for="enq-msg">Message *</label>
                <textarea id="enq-msg" name="message" rows="3" required minlength="5" maxlength="1500" placeholder="Tell us what you need..."></textarea>
            </div>
            <button type="submit" class="tl-btn" style="width:100%;" id="tl-enq-submit">Continue to {{ $wa ? 'WhatsApp' : 'Email' }}</button>
        </form>
    </div>
</div>
@endif

{{-- Service / Product Details Dialog --}}
<div class="tl-overlay" id="tl-service-detail-sheet" aria-hidden="true" role="dialog" aria-modal="true" aria-label="Service or product details">
    <div class="tl-sheet">
        <div class="tl-sheet-head">
            <span id="tl-sd-type" style="font-size:0.68rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#1f3da8;background:#e8eefc;padding:3px 9px;border-radius:999px;">Service</span>
            <button type="button" class="tl-close" data-close-overlay aria-label="Close details"><x-icon name="close" /></button>
        </div>
        <button type="button" id="tl-sd-img-btn" style="display:none;width:100%;aspect-ratio:16/10;border-radius:14px;overflow:hidden;background:#f0f2f7;border:1px solid #e4e7ee;margin-bottom:14px;padding:6px;">
            <img id="tl-sd-img" src="" alt="" style="width:100%;height:100%;object-fit:contain;border-radius:8px;">
        </button>
        <div style="display:flex;align-items:baseline;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:8px;">
            <h2 id="tl-sd-title" style="margin:0;font-size:1.18rem;font-weight:700;color:#161922;"></h2>
            <span id="tl-sd-price" style="display:none;font-size:0.95rem;font-weight:700;color:#1f3da8;white-space:nowrap;"></span>
        </div>
        <p id="tl-sd-desc" style="margin:0 0 16px;font-size:0.88rem;line-height:1.55;color:#4a5060;white-space:pre-line;"></p>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a id="tl-sd-url" href="#" target="_blank" rel="noopener noreferrer" class="tl-btn tl-btn-outline" style="display:none;flex:1;">
                <x-icon name="external" /> Visit Website
            </a>
            @if($hasEnquiry)
                <button type="button" id="tl-sd-enquire" class="tl-btn" style="flex:1;">
                    <x-icon name="mail" /> Send Enquiry
                </button>
            @endif
        </div>
    </div>
</div>

{{-- Full Image Lightbox (for viewing complete Service/Product photos & screenshots) --}}
<div class="tl-overlay" id="tl-lightbox" aria-hidden="true" role="dialog" aria-modal="true" aria-label="Full image preview">
    <div class="tl-sheet" style="max-width:600px;background:#141518;color:#f4f4f6;">
        <div class="tl-sheet-head">
            <h2 class="tl-sheet-title" style="color:#f4f4f6;" id="tl-lightbox-counter">Image Preview</h2>
            <button type="button" class="tl-close" data-close-overlay aria-label="Close" style="background:#2a2c33;color:#fff;"><x-icon name="close" /></button>
        </div>
        <div class="tl-lightbox-stage">
            <img id="tl-lightbox-img" src="" alt="" class="tl-lightbox-img">
        </div>
        <p id="tl-lightbox-cap" class="tl-lightbox-caption" style="color:#c9cbd2;"></p>
    </div>
</div>

<div class="tl-toast" id="tl-toast" role="status" aria-live="polite"></div>
