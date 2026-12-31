@extends('layouts.panel')
@section('title', 'Edit Card: ' . $card->full_name)
@section('topbar-actions')
    @if($isAdmin)
        <a href="{{ route('admin.clients.index') }}" class="btn btn-secondary btn-sm">← Back to Clients</a>
    @endif
    <a href="{{ route('client.cards.preview', ['card' => $card->id, 'draft' => 1]) }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">Preview Card</a>
    @if($card->status === 'PUBLISHED')
        <a href="{{ $card->publicUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm"><x-icon name="external" class="icon-sm" /> View Live Card</a>
    @endif
    <button type="submit" form="card-editor-form" name="action" value="publish" class="btn btn-primary btn-sm"><x-icon name="check" class="icon-sm" /> Publish Card</button>
@endsection

@php
    $draft = $card->draft_payload ?? null;
    $f = $draft['fields'] ?? [];
    $val = fn($key) => old($key, $f[$key] ?? $card->{$key});
    $cPhone = old('phone', $draft['contacts']['PHONE'] ?? $card->primaryContact('PHONE'));
    $cWa = old('whatsapp', $draft['contacts']['WHATSAPP'] ?? $card->primaryContact('WHATSAPP'));
    $cEmail = old('email', $draft['contacts']['EMAIL'] ?? $card->primaryContact('EMAIL'));
    $palette = $card->effectivePalette();
    $selectedTplId = (int) old('template_id', $draft['template_id'] ?? $card->template_id);
    $profilePos = $val('profile_photo_position') ?: 'center 20%';
    $coverPos = $val('cover_photo_position') ?: 'center center';
    $servicesList = $draft['services'] ?? $card->services->map(fn($s) => [
        'id' => $s->id, 'item_type' => $s->item_type ?? 'service', 'title' => $s->title,
        'description' => $s->description, 'price' => $s->price, 'image_path' => $s->image_path,
        'image_fit' => $s->image_fit ?? 'cover', 'image_position' => $s->image_position ?? 'center center',
        'url' => $s->url, 'sort_order' => $s->sort_order, 'is_active' => $s->is_active,
    ])->values()->all();
    $socialsList = $draft['socials'] ?? $card->socialLinks->map(fn($s) => [
        'platform' => $s->platform, 'label' => $s->label, 'url' => $s->url,
        'sort_order' => $s->sort_order, 'is_active' => $s->is_active,
    ])->values()->all();
    $positionOptions = [
        'center 12%' => 'Top (Face)',
        'center 20%' => 'Upper Middle',
        'center center' => 'Center',
        'center 75%' => 'Bottom',
        'left center' => 'Left',
        'right center' => 'Right',
    ];
@endphp

@section('content')
@if($isAdmin)
    <div class="alert" style="background:var(--accent-soft);border-color:#c9d6f5;color:var(--text);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
        <span><strong>Admin Editing Mode:</strong> Editing <strong>{{ $tenant->name }}</strong>'s card directly without switching accounts.</span>
        <span class="mono muted">/c/{{ $card->slug }}</span>
    </div>
@endif

@if($card->has_unpublished_changes)
    <div class="alert alert-warn">Draft saved! Preview shows your latest draft. Click <strong>Publish Card</strong> to update the live public page.</div>
@endif

<div id="upload-status-banner" class="alert" style="display:none;" role="status"></div>

<div class="editor-tabs">
    <button type="button" class="btn btn-primary btn-sm" data-editor-mode="edit" style="flex:1;">Edit</button>
    <button type="button" class="btn btn-secondary btn-sm" data-editor-mode="preview" style="flex:1;">Preview</button>
</div>

<div class="editor-layout" id="editor-root" data-mode="edit"
     data-upload-url="{{ route('client.cards.media.upload', $card) }}"
     data-remove-slot-url="{{ route('client.cards.media.remove-slot', $card) }}"
     data-max-upload-bytes="{{ $maxUploadBytes }}">
    <div class="editor-form-col stack">
        <form action="{{ route('client.cards.update', $card) }}" method="POST" enctype="multipart/form-data" id="card-editor-form" class="stack">
            @csrf
            @method('PUT')
            <input type="hidden" name="services_present" value="1">
            <input type="hidden" name="socials_present" value="1">

            {{-- 1. Personal Information --}}
            <details class="card accordion" open>
                <summary class="card-head accordion-head">
                    <div>
                        <h2 class="card-title">1. Personal Information</h2>
                        <p class="card-subtitle">Name, role, intro bio, and card URL slug</p>
                    </div>
                    <span class="badge {{ $card->status === 'PUBLISHED' ? 'badge-ok' : 'badge-warn' }}">{{ $card->status }}</span>
                </summary>
                <div class="card-pad form-grid">
                    <div class="field">
                        <label for="ed-name">Full Name *</label>
                        <input id="ed-name" type="text" name="full_name" value="{{ $val('full_name') }}" required maxlength="120" data-live-text="h1">
                    </div>
                    <div class="field">
                        <label for="ed-desig">Designation / Title</label>
                        <input id="ed-desig" type="text" name="designation" value="{{ $val('designation') }}" maxlength="160" placeholder="Founder · Business Consultant">
                    </div>
                    <div class="field">
                        <label for="ed-tagline">Small Top Label</label>
                        <input id="ed-tagline" type="text" name="tagline" value="{{ $val('tagline') }}" maxlength="160" placeholder="DIGITAL BUSINESS CARD">
                    </div>
                    <div class="field">
                        <label for="ed-slug">Public Card URL Slug *</label>
                        <input id="ed-slug" type="text" name="slug" value="{{ old('slug', $draft['slug'] ?? $card->slug) }}" required pattern="[a-z0-9\-]+">
                        <div class="field-hint">/c/{{ $card->slug }}</div>
                    </div>
                    <div class="field col-span-2">
                        <label for="ed-bio">Short Bio / About You</label>
                        <textarea id="ed-bio" name="bio" rows="3" maxlength="1000" placeholder="I help founders and growing businesses...">{{ $val('bio') }}</textarea>
                    </div>
                </div>
            </details>

            {{-- 2. Profile Photo, Cover Photo & Company Logo --}}
            <details class="card accordion" open>
                <summary class="card-head accordion-head">
                    <div>
                        <h2 class="card-title">2. Profile Photo, Cover Photo &amp; Company Logo</h2>
                        <p class="card-subtitle">JPG, PNG, or WebP — auto-compressed to WebP · Storage: <span id="storage-used-label">{{ round($tenant->storage_used_bytes / 1048576, 2) }}</span> / {{ $tenant->storage_limit_mb }} MB · Server max: {{ $maxUploadLabel }}</p>
                    </div>
                </summary>
                <div class="card-pad stack">
                    {{-- Profile Photo --}}
                    <div class="media-slot">
                        <div class="media-slot-thumb portrait">
                            <img id="slot-preview-profile" src="{{ $card->profile_photo_path ?: '' }}" alt="Profile photo"
                                 style="{{ $card->profile_photo_path ? '' : 'display:none;' }}object-position:{{ $profilePos }};">
                            <span id="slot-empty-profile" style="{{ $card->profile_photo_path ? 'display:none;' : '' }}">No photo</span>
                        </div>
                        <div class="media-slot-controls">
                            <strong>Profile Photo</strong>
                            <div class="muted" style="font-size:12px;">Best for Prestige, Elite &amp; Nova hero portraits.</div>
                            <div class="row mt-1">
                                <label class="btn btn-primary btn-sm" style="cursor:pointer;">
                                    Upload / Replace
                                    <input type="file" name="profile_photo_file" accept="image/jpeg,image/png,image/webp" hidden data-instant-upload="profile" data-preview-target="slot-preview-profile" data-empty-target="slot-empty-profile">
                                </label>
                                <button type="button" class="btn btn-danger btn-sm" data-remove-slot="profile" data-preview-target="slot-preview-profile" data-empty-target="slot-empty-profile" style="{{ $card->profile_photo_path ? '' : 'display:none;' }}" id="slot-remove-profile">Remove</button>
                            </div>
                            <div class="field mt-1" style="max-width:220px;">
                                <label for="profile-pos" style="font-size:11.5px;">Crop / Focus Position</label>
                                <select id="profile-pos" name="profile_photo_position" data-live-pos=".prestige-portrait-wrap img,.elite-hero-img,.nova-portrait-panel img" data-mirror-pos="slot-preview-profile">
                                    @foreach($positionOptions as $posVal => $posLbl)
                                        <option value="{{ $posVal }}" @selected($profilePos === $posVal)>{{ $posLbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Cover Photo & Company Logo --}}
                    <div class="form-grid">
                        <div class="media-slot compact">
                            <div class="media-slot-thumb logo">
                                <img id="slot-preview-logo" src="{{ $card->company_logo_path ?: '' }}" alt="Company logo" style="{{ $card->company_logo_path ? '' : 'display:none;' }}">
                                <span id="slot-empty-logo" style="{{ $card->company_logo_path ? 'display:none;' : '' }}">Logo</span>
                            </div>
                            <div class="media-slot-controls">
                                <strong>Company Logo</strong>
                                <div class="muted" style="font-size:11.5px;">Shown cleanly in the card header.</div>
                                <div class="row mt-1">
                                    <label class="btn btn-secondary btn-sm" style="cursor:pointer;">
                                        Upload
                                        <input type="file" name="company_logo_file" accept="image/jpeg,image/png,image/webp" hidden data-instant-upload="logo" data-preview-target="slot-preview-logo" data-empty-target="slot-empty-logo">
                                    </label>
                                    <button type="button" class="btn btn-danger btn-sm" data-remove-slot="logo" data-preview-target="slot-preview-logo" data-empty-target="slot-empty-logo" style="{{ $card->company_logo_path ? '' : 'display:none;' }}" id="slot-remove-logo">Remove</button>
                                </div>
                            </div>
                        </div>

                        <div class="media-slot compact">
                            <div class="media-slot-thumb wide">
                                <img id="slot-preview-cover" src="{{ $card->cover_photo_path ?: '' }}" alt="Cover photo" style="{{ $card->cover_photo_path ? '' : 'display:none;' }}object-position:{{ $coverPos }};">
                                <span id="slot-empty-cover" style="{{ $card->cover_photo_path ? 'display:none;' : '' }}">Cover</span>
                            </div>
                            <div class="media-slot-controls">
                                <strong>Cover Photo</strong>
                                <div class="muted" style="font-size:11.5px;">Banner / background fallback.</div>
                                <div class="row mt-1">
                                    <label class="btn btn-secondary btn-sm" style="cursor:pointer;">
                                        Upload
                                        <input type="file" name="cover_photo_file" accept="image/jpeg,image/png,image/webp" hidden data-instant-upload="cover" data-preview-target="slot-preview-cover" data-empty-target="slot-empty-cover">
                                    </label>
                                    <button type="button" class="btn btn-danger btn-sm" data-remove-slot="cover" data-preview-target="slot-preview-cover" data-empty-target="slot-empty-cover" style="{{ $card->cover_photo_path ? '' : 'display:none;' }}" id="slot-remove-cover">Remove</button>
                                </div>
                                <select name="cover_photo_position" class="mt-1" style="padding:4px 8px;border:1px solid var(--border-strong);border-radius:6px;font-size:12px;" data-mirror-pos="slot-preview-cover">
                                    @foreach($positionOptions as $posVal => $posLbl)
                                        <option value="{{ $posVal }}" @selected($coverPos === $posVal)>{{ $posLbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </details>

            {{-- 3. Company Information --}}
            <details class="card accordion">
                <summary class="card-head accordion-head">
                    <div>
                        <h2 class="card-title">3. Company Information</h2>
                        <p class="card-subtitle">Company name, description, and About photo (used prominently in Elite)</p>
                    </div>
                </summary>
                <div class="card-pad stack">
                    <div class="form-grid">
                        <div class="field"><label for="ed-company">Company Name</label><input id="ed-company" type="text" name="company_name" value="{{ $val('company_name') }}" maxlength="160"></div>
                        <div class="field"><label for="ed-about-cta">Learn More Button URL</label><input id="ed-about-cta" type="url" name="about_cta_url" value="{{ $val('about_cta_url') }}" placeholder="https://..."></div>
                        <div class="field col-span-2"><label for="ed-comp-desc">Company Description</label><textarea id="ed-comp-desc" name="company_description" rows="3" maxlength="1200">{{ $val('company_description') }}</textarea></div>
                    </div>
                    <div class="media-slot compact">
                        <div class="media-slot-thumb wide">
                            <img id="slot-preview-about" src="{{ $card->about_photo_path ?: '' }}" alt="Company photo" style="{{ $card->about_photo_path ? '' : 'display:none;' }}">
                            <span id="slot-empty-about" style="{{ $card->about_photo_path ? 'display:none;' : '' }}">About photo</span>
                        </div>
                        <div class="media-slot-controls">
                            <strong>Company / Office Photo</strong>
                            <div class="row mt-1">
                                <label class="btn btn-secondary btn-sm" style="cursor:pointer;">
                                    Upload / Replace
                                    <input type="file" name="about_photo_file" accept="image/jpeg,image/png,image/webp" hidden data-instant-upload="about" data-preview-target="slot-preview-about" data-empty-target="slot-empty-about">
                                </label>
                                <button type="button" class="btn btn-danger btn-sm" data-remove-slot="about" data-preview-target="slot-preview-about" data-empty-target="slot-empty-about" style="{{ $card->about_photo_path ? '' : 'display:none;' }}" id="slot-remove-about">Remove</button>
                            </div>
                        </div>
                    </div>
                </div>
            </details>

            {{-- 4. Contact Details --}}
            <details class="card accordion" open>
                <summary class="card-head accordion-head">
                    <div>
                        <h2 class="card-title">4. Contact Details</h2>
                        <p class="card-subtitle">Phone, WhatsApp, email, website, and location</p>
                    </div>
                </summary>
                <div class="card-pad form-grid">
                    <div class="field"><label for="ed-phone">Phone Number</label><input id="ed-phone" type="tel" name="phone" value="{{ $cPhone }}" placeholder="+919820123456"></div>
                    <div class="field"><label for="ed-wa">WhatsApp Number</label><input id="ed-wa" type="tel" name="whatsapp" value="{{ $cWa }}" placeholder="+919820123456"></div>
                    <div class="field"><label for="ed-email">Email Address</label><input id="ed-email" type="email" name="email" value="{{ $cEmail }}"></div>
                    <div class="field"><label for="ed-web">Website URL</label><input id="ed-web" type="url" name="website_url" value="{{ $val('website_url') }}" placeholder="https://..."></div>
                    <div class="field"><label for="ed-maps">Google Maps URL</label><input id="ed-maps" type="url" name="google_maps_url" value="{{ $val('google_maps_url') }}" placeholder="https://maps.google.com/..."></div>
                    <div class="field"><label for="ed-loc">Office Address</label><input id="ed-loc" type="text" name="address" value="{{ $val('address') }}" placeholder="City, State"></div>
                </div>
            </details>

            {{-- 5. Template Selection & Colors --}}
            <details class="card accordion" open>
                <summary class="card-head accordion-head">
                    <div>
                        <h2 class="card-title">5. Template Selection &amp; Colors</h2>
                        <p class="card-subtitle">Switch between Prestige, Elite, and Nova anytime — all content is preserved</p>
                    </div>
                </summary>
                <div class="card-pad stack">
                    <div class="grid-3">
                        @foreach($templates as $tpl)
                            <label class="tpl-radio-card {{ $selectedTplId === $tpl->id ? 'is-selected' : '' }}">
                                <img src="{{ $tpl->preview_image }}" alt="{{ $tpl->name }}">
                                <div class="row-between" style="padding:8px 10px;">
                                    <span style="display:flex;align-items:center;gap:6px;font-weight:700;font-size:13px;">
                                        <input type="radio" name="template_id" value="{{ $tpl->id }}" data-tpl-key="{{ $tpl->key }}" @checked($selectedTplId === $tpl->id)>
                                        {{ $tpl->name }}
                                    </span>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    <div class="form-grid-3" style="padding-top:10px;border-top:1px solid var(--border);">
                        <div class="field">
                            <label>Accent / Primary Color</label>
                            <div class="field-color">
                                <input type="color" name="primary_color" value="{{ $palette['primary'] }}" data-live-var="primary">
                                <span class="mono muted">{{ $palette['primary'] }}</span>
                            </div>
                        </div>
                        <div class="field">
                            <label>Background Color</label>
                            <div class="field-color">
                                <input type="color" name="background_color" value="{{ $palette['background'] }}" data-live-var="bg">
                                <span class="mono muted">{{ $palette['background'] }}</span>
                            </div>
                        </div>
                        <div class="field" style="display:flex;align-items:flex-end;">
                            <button type="submit" form="reset-colors-form" class="btn btn-secondary btn-sm btn-block">Reset Template Colors</button>
                        </div>
                    </div>
                </div>
            </details>

            {{-- 6. Services & Products --}}
            <details class="card accordion" open>
                <summary class="card-head accordion-head">
                    <div>
                        <h2 class="card-title">6. Services &amp; Products ({{ count($servicesList) }})</h2>
                        <p class="card-subtitle">Dedicated image upload, drag &amp; drop, WebP compression, fit controls, pricing &amp; WhatsApp/Email enquiry</p>
                    </div>
                </summary>
                <div class="card-pad stack">
                    <div class="row-between">
                        <span class="muted" style="font-size:12px;">Use <strong>Show Full Image</strong> for software screenshots &amp; product UI, or <strong>Fill Frame</strong> for photos.</span>
                        <button type="button" class="btn btn-primary btn-sm" id="add-service-row"><x-icon name="plus" class="icon-sm" /> Add Service / Product</button>
                    </div>
                    <div class="stack" id="services-list">
                        @foreach($servicesList as $idx => $srv)
                            @php
                                $sFit = $srv['image_fit'] ?? 'cover';
                                $sPos = $srv['image_position'] ?? 'center center';
                                $hasImg = !empty($srv['image_path']);
                            @endphp
                            <div class="card card-pad service-row" style="background:#FAFBFD;">
                                <input type="hidden" name="services[{{ $idx }}][image_path]" value="{{ $srv['image_path'] ?? '' }}" class="service-img-path">

                                {{-- Dedicated Drag & Drop Image Upload Area --}}
                                <div class="srv-dropzone" data-srv-dropzone>
                                    <div class="srv-drop-preview {{ $sFit === 'contain' ? 'is-contain' : '' }}" id="srv-prev-wrap-{{ $idx }}">
                                        <img id="srv-prev-{{ $idx }}" src="{{ $srv['image_path'] ?? '' }}" alt="{{ $srv['title'] ?? 'Service image' }}"
                                             style="object-fit:{{ $sFit }};object-position:{{ $sPos }};{{ $hasImg ? '' : 'display:none;' }}">
                                        <div class="srv-drop-empty" id="srv-empty-{{ $idx }}" style="{{ $hasImg ? 'display:none;' : '' }}">
                                            <strong>Drag &amp; drop image here</strong>
                                            <span>JPG, PNG, or WebP · Auto-compressed to WebP</span>
                                        </div>
                                    </div>
                                    <div class="srv-drop-actions">
                                        <div class="row" style="gap:6px;">
                                            <label class="btn btn-primary btn-sm" style="cursor:pointer;">
                                                <span class="srv-upload-label">{{ $hasImg ? 'Change Image' : 'Upload Image' }}</span>
                                                <input type="file" accept="image/jpeg,image/png,image/webp" hidden
                                                       data-service-upload
                                                       data-preview-img="srv-prev-{{ $idx }}"
                                                       data-empty-el="srv-empty-{{ $idx }}"
                                                       @if(!empty($srv['id'])) data-service-id="{{ $srv['id'] }}" @endif>
                                            </label>
                                            <button type="button" class="btn btn-danger btn-sm" data-srv-remove-img
                                                    @if(!empty($srv['id'])) data-service-id="{{ $srv['id'] }}" @endif
                                                    style="{{ $hasImg ? '' : 'display:none;' }}">Remove Image</button>
                                        </div>
                                        <div class="srv-fit-row">
                                            <select name="services[{{ $idx }}][image_fit]" data-srv-fit="srv-prev-{{ $idx }}" aria-label="Image fit mode">
                                                <option value="cover" @selected($sFit === 'cover')>Fill Frame (Photos)</option>
                                                <option value="contain" @selected($sFit === 'contain')>Show Full Image (Screenshots / Products)</option>
                                            </select>
                                            <select name="services[{{ $idx }}][image_position]" data-srv-pos="srv-prev-{{ $idx }}" aria-label="Image focus position">
                                                @foreach(\App\Models\CardService::VALID_POSITIONS as $pk => $pl)
                                                    <option value="{{ $pk }}" @selected($sPos === $pk)>Focus: {{ $pl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="srv-upload-status" role="status"></div>
                                    </div>
                                </div>

                                <div class="form-grid mt-2">
                                    <div class="field">
                                        <label>Type</label>
                                        <select name="services[{{ $idx }}][item_type]">
                                            <option value="service" @selected(($srv['item_type'] ?? 'service') === 'service')>Service</option>
                                            <option value="product" @selected(($srv['item_type'] ?? '') === 'product')>Product</option>
                                        </select>
                                    </div>
                                    <div class="field"><label>Title *</label><input type="text" name="services[{{ $idx }}][title]" value="{{ $srv['title'] ?? '' }}" required maxlength="100" placeholder="e.g. Hotel Billing System"></div>
                                    <div class="field"><label>Price <span class="muted">(optional)</span></label><input type="text" name="services[{{ $idx }}][price]" value="{{ $srv['price'] ?? '' }}" maxlength="60" placeholder="e.g. ₹14,999"></div>
                                    <div class="field"><label>Website / Details URL <span class="muted">(optional)</span></label><input type="url" name="services[{{ $idx }}][url]" value="{{ $srv['url'] ?? '' }}" placeholder="https://..."></div>
                                    <div class="field col-span-2"><label>Description</label><textarea name="services[{{ $idx }}][description]" rows="2" maxlength="500" placeholder="Explain what this service or product includes...">{{ $srv['description'] ?? '' }}</textarea></div>
                                    <div class="field"><label>Display Order</label><input type="number" name="services[{{ $idx }}][sort_order]" value="{{ $srv['sort_order'] ?? ($idx + 1) }}" min="0" max="999"></div>
                                    <div class="field row-between" style="align-items:flex-end;">
                                        <label style="display:flex;align-items:center;gap:6px;margin:0;cursor:pointer;">
                                            <input type="hidden" name="services[{{ $idx }}][is_active]" value="0">
                                            <input type="checkbox" name="services[{{ $idx }}][is_active]" value="1" @checked(!array_key_exists('is_active', $srv) || $srv['is_active'])> Visible on card
                                        </label>
                                        <button type="button" class="btn btn-danger btn-sm remove-row">Delete Item</button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </details>

            {{-- 7. Social Media Links --}}
            <details class="card accordion">
                <summary class="card-head accordion-head">
                    <div>
                        <h2 class="card-title">7. Social Media Links ({{ count($socialsList) }})</h2>
                        <p class="card-subtitle">Instagram, LinkedIn, GitHub, Telegram, Facebook, YouTube, X, Website, or Custom Links</p>
                    </div>
                </summary>
                <div class="card-pad stack">
                    <div style="text-align:right;">
                        <button type="button" class="btn btn-secondary btn-sm" id="add-social-row"><x-icon name="plus" class="icon-sm" /> Add Social Link</button>
                    </div>
                    <div class="stack" id="socials-list">
                        @foreach($socialsList as $idx => $so)
                            <div class="card card-pad social-row" style="background:var(--surface-muted);">
                                <div class="form-grid-3">
                                    <div class="field">
                                        <label>Platform</label>
                                        <select name="socials[{{ $idx }}][platform]">
                                            @foreach(\App\Models\CardSocialLink::PLATFORMS as $pfKey => $pfLabel)
                                                <option value="{{ $pfKey }}" @selected(($so['platform'] ?? '') === $pfKey)>{{ $pfLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="field"><label>Label</label><input type="text" name="socials[{{ $idx }}][label]" value="{{ $so['label'] ?? '' }}" required maxlength="60"></div>
                                    <div class="field"><label>URL</label><input type="url" name="socials[{{ $idx }}][url]" value="{{ $so['url'] ?? '' }}" required placeholder="https://..."></div>
                                    <div class="field"><label>Order</label><input type="number" name="socials[{{ $idx }}][sort_order]" value="{{ $so['sort_order'] ?? ($idx + 1) }}" min="0" max="999"></div>
                                    <div class="field" style="display:flex;align-items:flex-end;">
                                        <label style="display:flex;align-items:center;gap:6px;margin:0;cursor:pointer;">
                                            <input type="hidden" name="socials[{{ $idx }}][is_active]" value="0">
                                            <input type="checkbox" name="socials[{{ $idx }}][is_active]" value="1" @checked(!array_key_exists('is_active', $so) || $so['is_active'])> Active
                                        </label>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-danger btn-sm mt-2 remove-row">Remove</button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </details>

            {{-- 8. Google Review & Consultation --}}
            <details class="card accordion">
                <summary class="card-head accordion-head">
                    <div>
                        <h2 class="card-title">8. Google Review &amp; Consultation Link</h2>
                        <p class="card-subtitle">Direct review link (no review gating) and booking link</p>
                    </div>
                </summary>
                <div class="card-pad form-grid">
                    <div class="field"><label for="ed-review">Google Review URL</label><input id="ed-review" type="url" name="google_review_url" value="{{ $val('google_review_url') }}" placeholder="https://search.google.com/local/writereview?placeid=..."></div>
                    <div class="field"><label for="ed-consult">Book a Consultation URL</label><input id="ed-consult" type="url" name="consultation_url" value="{{ $val('consultation_url') }}" placeholder="https://calendly.com/..."></div>
                </div>
            </details>

            {{-- 9. Publish Settings --}}
            <details class="card accordion">
                <summary class="card-head accordion-head">
                    <div>
                        <h2 class="card-title">9. Publish Settings &amp; Visible Sections</h2>
                        <p class="card-subtitle">Show/hide sections and reorder layout</p>
                    </div>
                </summary>
                <div class="card-pad">
                    <div class="grid-2">
                        @foreach($card->sections->where('section_key', '!=', 'gallery') as $i => $sec)
                            <div class="row-between" style="padding:8px 12px;border:1px solid var(--border);border-radius:8px;">
                                <input type="hidden" name="sections[{{ $i }}][section_key]" value="{{ $sec->section_key }}">
                                <label style="display:flex;align-items:center;gap:8px;font-weight:500;cursor:pointer;">
                                    <input type="checkbox" name="sections[{{ $i }}][is_enabled]" value="1" @checked($sec->is_enabled)>
                                    {{ $sec->label }}
                                </label>
                                <input type="number" name="sections[{{ $i }}][sort_order]" value="{{ $sec->sort_order }}" min="0" max="99" style="width:58px;padding:4px 6px;border:1px solid var(--border-strong);border-radius:6px;" title="Order">
                            </div>
                        @endforeach
                    </div>
                </div>
            </details>

            {{-- Sticky Primary Action Bar --}}
            <div class="editor-sticky-bar">
                <button type="submit" name="action" value="save_draft" class="btn btn-secondary">Save Changes</button>
                <a href="{{ route('client.cards.preview', ['card' => $card->id, 'draft' => 1]) }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">Preview Card</a>
                <button type="submit" name="action" value="publish" class="btn btn-primary">Publish Card</button>
                @if($card->status === 'PUBLISHED')
                    <a href="{{ $card->publicUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-dark">View Live Card</a>
                @endif
            </div>
        </form>

        <form id="reset-colors-form" action="{{ route('client.cards.reset-colors', $card) }}" method="POST" style="display:none;">@csrf</form>
    </div>

    <aside class="editor-preview-col">
        <div class="phone-shell">
            <iframe id="card-preview-frame"
                    data-base-src="{{ route('client.cards.preview', ['card' => $card->id, 'draft' => 1]) }}"
                    src="{{ route('client.cards.preview', ['card' => $card->id, 'draft' => 1]) }}"
                    title="Live Mobile Preview"></iframe>
        </div>
        <div class="row mt-2" style="justify-content:center;">
            <button type="button" class="btn btn-secondary btn-sm" id="refresh-preview-btn">Refresh Preview</button>
            <button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $card->publicUrl() }}">Copy Link</button>
            <a href="{{ route('public.card.qr', ['slug' => $card->slug, 'format' => 'png', 'download' => 1]) }}" class="btn btn-secondary btn-sm">Download QR</a>
        </div>
    </aside>
</div>
@endsection
