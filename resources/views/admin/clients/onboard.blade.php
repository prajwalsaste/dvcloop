@extends('layouts.panel')
@section('title', 'Add New Client (3 Quick Steps)')
@section('topbar-actions')
    <a href="{{ route('admin.clients.index') }}" class="btn btn-secondary btn-sm">← Back to Clients</a>
@endsection

@section('content')
<p class="secondary mb-3" style="margin-top:0;">Create and publish a client's digital visiting card, permanent NFC link, and QR code in about 2 minutes.</p>

<form action="{{ route('admin.clients.onboard.store') }}" method="POST" enctype="multipart/form-data" class="stack" style="max-width:920px;" data-max-upload-bytes="{{ $maxUploadBytes }}">
    @csrf

    {{-- STEP 1 --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Step 1: Client Basics</h2>
                <p class="card-subtitle">Required name, company, phone, and email. Password is auto-generated if left blank.</p>
            </div>
            <span class="badge badge-accent">Required</span>
        </div>
        <div class="card-pad form-grid">
            <div class="field"><label>Client Full Name *</label><input type="text" name="contact_name" value="{{ old('contact_name') }}" required placeholder="Aarav Mehta"></div>
            <div class="field"><label>Company / Business Name *</label><input type="text" name="business_name" value="{{ old('business_name') }}" required placeholder="Mehta Growth Advisory"></div>
            <div class="field"><label>Phone Number *</label><input type="tel" name="phone" value="{{ old('phone') }}" required placeholder="+91 98201 23456"></div>
            <div class="field"><label>Email Address *</label><input type="email" name="email" value="{{ old('email') }}" required placeholder="client@business.com"></div>
            <div class="field"><label>Client Login Password <span class="muted">(optional)</span></label><input type="password" name="login_password" minlength="8" placeholder="Leave blank to auto-generate"></div>
            <div class="field">
                <label>Plan</label>
                <select name="plan_id">
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}" @selected($plan->slug === 'professional-card')>{{ $plan->name }} ({{ $plan->formattedPrice() }})</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- STEP 2 --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Step 2: Profile Photo, Template &amp; Card Details</h2>
                <p class="card-subtitle">JPG, PNG, or WebP (auto-resized &amp; compressed to WebP; server limit {{ $maxUploadLabel }}). Uncheck card if stand-only client.</p>
            </div>
            <label style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:600;cursor:pointer;">
                <input type="checkbox" name="create_card" value="1" checked> Create Card
            </label>
        </div>
        <div class="card-pad stack">
            <div class="form-grid">
                <div class="field">
                    <label>Profile Photo</label>
                    <div style="display:flex;align-items:center;gap:12px;">
                        <img id="onboard-profile-prev" src="/assets/images/demo/portrait-prestige.webp" alt="Preview" style="width:68px;height:86px;border-radius:10px;object-fit:cover;border:1px solid var(--border);display:none;">
                        <input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" data-preview-img="onboard-profile-prev" data-auto-compress="1">
                    </div>
                </div>
                <div class="field">
                    <label>Company Logo <span class="muted">(optional)</span></label>
                    <div style="display:flex;align-items:center;gap:12px;">
                        <img id="onboard-logo-prev" src="" alt="Logo preview" style="width:60px;height:60px;border-radius:10px;object-fit:contain;border:1px solid var(--border);background:#fff;padding:4px;display:none;">
                        <input type="file" name="company_logo" accept="image/jpeg,image/png,image/webp" data-preview-img="onboard-logo-prev" data-auto-compress="1">
                    </div>
                </div>
            </div>

            <div class="field">
                <label>Choose Template</label>
                <div class="grid-3">
                    @foreach($templates as $idx => $tpl)
                        <label style="border:2px solid var(--border);border-radius:12px;overflow:hidden;cursor:pointer;display:flex;flex-direction:column;background:#fff;">
                            <img src="{{ $tpl->preview_image }}" alt="{{ $tpl->name }}" style="height:130px;width:100%;object-fit:cover;object-position:top;">
                            <div style="padding:10px 12px;display:flex;align-items:center;gap:8px;font-weight:600;">
                                <input type="radio" name="template_id" value="{{ $tpl->id }}" @checked($idx === 0)>
                                {{ $tpl->name }}
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="form-grid">
                <div class="field"><label>Designation / Role</label><input type="text" name="card_designation" value="{{ old('card_designation') }}" placeholder="Founder · Business Consultant"></div>
                <div class="field"><label>WhatsApp Number <span class="muted">(defaults to phone)</span></label><input type="tel" name="whatsapp" value="{{ old('whatsapp') }}" placeholder="+91 98201 23456"></div>
                <div class="field"><label>Website <span class="muted">(optional)</span></label><input type="url" name="website" value="{{ old('website') }}" placeholder="https://..."></div>
                <div class="field"><label>Google Review Link <span class="muted">(optional)</span></label><input type="url" name="google_review_url" value="{{ old('google_review_url') }}" placeholder="https://search.google.com/..."></div>
                <div class="field col-span-2"><label>Short Bio <span class="muted">(optional)</span></label><textarea name="bio" rows="2" placeholder="One or two lines about what you do...">{{ old('bio') }}</textarea></div>
            </div>
        </div>
    </div>

    {{-- STEP 3 --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Step 3: Publish Card, Smart Link &amp; QR Code</h2>
                <p class="card-subtitle">A permanent <span class="mono">/t/CODE</span> NFC link and downloadable QR code are created automatically.</p>
            </div>
            <span class="badge badge-ok">Final Step</span>
        </div>
        <div class="card-pad">
            <div class="form-grid-3 mb-2">
                <div class="field"><label>Custom URL Slug <span class="muted">(optional)</span></label><input type="text" name="card_slug" value="{{ old('card_slug') }}" placeholder="auto-from-name"></div>
                <div class="field">
                    <label>Assign NFC Device <span class="muted">(optional)</span></label>
                    <select name="nfc_device_id">
                        <option value="">— Assign later —</option>
                        @foreach($unassignedDevices as $dev)
                            <option value="{{ $dev->id }}">{{ $dev->device_code }} ({{ $dev->label ?: $dev->product_type }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label>Payment Ref <span class="muted">(optional)</span></label><input type="text" name="payment_reference" placeholder="UPI / Invoice"></div>
            </div>
            <div class="row-between" style="padding-top:12px;border-top:1px solid var(--border);gap:12px;">
                <label style="display:flex;align-items:center;gap:8px;font-weight:600;cursor:pointer;">
                    <input type="checkbox" name="publish_immediately" value="1" checked> Publish card live immediately
                </label>
                <button type="submit" class="btn btn-primary" style="min-height:42px;padding:10px 24px;">Publish Card &amp; Generate QR</button>
            </div>
        </div>
    </div>
</form>
@endsection
