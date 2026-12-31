<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Privacy Policy — {{ config('app.name', 'Socialoop') }}</title>
    <link rel="stylesheet" href="/assets/css/fonts.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<header class="lp-nav">
    <a href="{{ route('home') }}" class="panel-brand" style="padding:0;">
        <span class="panel-brand-mark">{{ strtoupper(substr(config('app.name', 'Socialoop'), 0, 1)) }}</span>
        <span>{{ config('app.name', 'Socialoop') }}</span>
    </a>
    <div class="row">
        <a href="{{ route('home') }}" class="btn btn-secondary btn-sm">Home</a>
        <a href="{{ route('login') }}" class="btn btn-primary btn-sm">Sign In</a>
    </div>
</header>
<main class="lp-section" style="max-width:760px;">
    <h1 style="font-size:28px;margin:0 0 12px;">Privacy Policy</h1>
    <p class="secondary">Effective date: {{ date('F Y') }} · {{ config('app.name', 'Socialoop') }}</p>
    <div class="card card-pad stack" style="margin-top:16px;font-size:14px;line-height:1.65;">
        <p style="margin:0;"><strong>Public Visiting Cards:</strong> Public business cards hosted on {{ config('app.name', 'Socialoop') }} display only the business contact details, services, and social links published voluntarily by each business client. Visitors do not need an account or login to view a public card, download a vCard, or open a QR code.</p>
        <p style="margin:0;"><strong>Enquiries:</strong> The public enquiry form validates your input (rate-limited with a spam honeypot) and opens a direct WhatsApp message or email draft to the card owner's configured contact details. Visitor personal details (name, phone number, email address, and message) are not stored in our database; only an anonymous daily aggregate interaction counter is recorded.</p>
        <p style="margin:0;"><strong>Analytics &amp; Cookies:</strong> We record anonymous daily totals for card views and button interactions (such as calls, WhatsApp clicks, vCard downloads, QR/NFC taps, and enquiry launches). Essential session and CSRF cookies are used strictly for the Super Admin portal.</p>
        <p style="margin:0;"><strong>Account Security:</strong> All passwords are stored as salted cryptographic hashes. We never request banking PINs, OTPs, or third-party account passwords on this platform.</p>
        <p style="margin:0;"><strong>Contact:</strong> If you believe a card or link violates our policies or contains inaccurate information, please contact the site administrator or business owner listed on the card.</p>
    </div>
</main>
<footer class="lp-footer">
    &copy; {{ date('Y') }} {{ config('app.name', 'Socialoop') }} · <a href="{{ route('privacy') }}">Privacy Policy</a> · <a href="{{ route('terms') }}">Terms of Use</a>
</footer>
</body>
</html>
