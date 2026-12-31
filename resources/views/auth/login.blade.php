<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In — {{ config('app.name', 'Socialoop') }}</title>
    <link rel="stylesheet" href="/assets/css/fonts.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-box">
        <a href="{{ route('home') }}" class="panel-brand" style="padding:0;">
            <span class="panel-brand-mark">{{ strtoupper(substr(config('app.name', 'Socialoop'), 0, 1)) }}</span>
            <span>{{ config('app.name', 'Socialoop') }}</span>
        </a>
        <h1 class="auth-title">Client &amp; Admin Portal</h1>
        <p class="auth-sub">Authorized account sign-in for managing {{ config('app.name', 'Socialoop') }} digital visiting cards and NFC smart links.</p>

        @if(session('status'))
            <div class="alert alert-ok">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-err">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('login.attempt') }}" method="POST" class="stack">
            @csrf
            <div class="field">
                <label for="email">Email Address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="you@company.com">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
            </div>
            <div class="row-between" style="font-size:12.5px;">
                <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;color:var(--text-secondary);">
                    <input type="checkbox" name="remember" value="1"> Keep me signed in
                </label>
                <a href="{{ route('password.request') }}" style="color:var(--accent);font-weight:500;">Forgot password?</a>
            </div>
            <button type="submit" class="btn btn-primary btn-block" style="min-height:42px;">Sign In</button>
        </form>
        <p style="margin:14px 0 0;font-size:12px;text-align:center;color:var(--text-muted);">
            Visitors do not need to sign in to view a public visiting card.
            <br><a href="{{ route('privacy') }}">Privacy Policy</a> · <a href="{{ route('terms') }}">Terms of Use</a>
        </p>
    </div>
</div>
</body>
</html>
