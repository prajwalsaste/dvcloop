<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Card Unavailable — TapLoop Cards</title>
    <link rel="stylesheet" href="/assets/css/fonts.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-box" style="text-align:center;">
        <div class="panel-brand-mark" style="margin:0 auto 12px;">T</div>
        @php
            $copy = match ($reason ?? 'inactive') {
                'expired' => ['Subscription Inactive', 'This digital card or smart link is temporarily paused while the account subscription is being renewed.'],
                'disabled' => ['Link Disabled', 'This NFC smart link has been temporarily disabled by the account owner or administrator.'],
                'unpublished' => ['Draft Not Published', 'This digital visiting card has not been published yet.'],
                'unconfigured' => ['Destination Not Set', 'This smart link is active, but a destination URL has not been configured yet.'],
                'not_found' => ['Link Not Found', 'The requested smart link or digital card code could not be found.'],
                default => ['Currently Unavailable', 'This TapLoop link is temporarily unavailable.'],
            };
        @endphp
        <h1 class="auth-title">{{ $copy[0] }}</h1>
        <p class="auth-sub" style="margin-bottom:14px;"><strong>{{ $cardName }}</strong><br>{{ $copy[1] }}</p>
        <a href="{{ route('home') }}" class="btn btn-secondary">Back to TapLoop Cards</a>
    </div>
</div>
</body>
</html>
