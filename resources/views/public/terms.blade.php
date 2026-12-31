<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terms of Use — {{ config('app.name', 'Socialoop') }}</title>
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
    <h1 style="font-size:28px;margin:0 0 12px;">Terms of Use</h1>
    <p class="secondary">Effective date: {{ date('F Y') }} · {{ config('app.name', 'Socialoop') }}</p>
    <div class="card card-pad stack" style="margin-top:16px;font-size:14px;line-height:1.65;">
        <p style="margin:0;"><strong>Platform Purpose:</strong> {{ config('app.name', 'Socialoop') }} provides digital visiting cards, QR codes, and permanent NFC smart links for businesses to share their own verified contact information.</p>
        <p style="margin:0;"><strong>Acceptable Use:</strong> Clients may publish only legitimate business details, images they are authorized to use, and safe HTTPS/HTTP destination URLs. Phishing, impersonation, malware, deceptive redirects, or misleading links are strictly prohibited and result in immediate suspension.</p>
        <p style="margin:0;"><strong>External Links:</strong> Cards may link to third-party services such as WhatsApp, Instagram, LinkedIn, GitHub, YouTube, Google Maps, or Google Reviews. Those destinations are governed by their respective platforms' terms and privacy policies.</p>
        <p style="margin:0;"><strong>Account Access:</strong> Portal login is strictly restricted to authorized Super Admin accounts managing digital visiting cards, NFC smart links, and subscriptions. Client self-service login is disabled.</p>
    </div>
</main>
<footer class="lp-footer">
    &copy; {{ date('Y') }} {{ config('app.name', 'Socialoop') }} · <a href="{{ route('privacy') }}">Privacy Policy</a> · <a href="{{ route('terms') }}">Terms of Use</a>
</footer>
</body>
</html>
