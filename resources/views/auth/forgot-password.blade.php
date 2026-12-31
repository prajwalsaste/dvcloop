<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password — TapLoop Cards</title>
    <link rel="stylesheet" href="/assets/css/fonts.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-box">
        <a href="{{ route('home') }}" class="panel-brand" style="padding:0;"><span class="panel-brand-mark">T</span><span>TapLoop Cards</span></a>
        <h1 class="auth-title">Forgot your password?</h1>
        <p class="auth-sub">Enter your account email and we will send a password reset link.</p>
        @if(session('status')) <div class="alert alert-ok">{{ session('status') }}</div> @endif
        @if($errors->any()) <div class="alert alert-err">{{ $errors->first() }}</div> @endif
        <form action="{{ route('password.email') }}" method="POST" class="stack">
            @csrf
            <div class="field">
                <label for="email">Email Address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Send Reset Link</button>
            <a href="{{ route('login') }}" class="btn btn-secondary btn-block">Back to Sign In</a>
        </form>
    </div>
</div>
</body>
</html>
