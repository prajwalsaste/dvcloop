<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set New Password — TapLoop Cards</title>
    <link rel="stylesheet" href="/assets/css/fonts.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-box">
        <a href="{{ route('home') }}" class="panel-brand" style="padding:0;"><span class="panel-brand-mark">T</span><span>TapLoop Cards</span></a>
        <h1 class="auth-title">Set a new password</h1>
        <p class="auth-sub">Choose a strong password of at least 8 characters.</p>
        @if($errors->any()) <div class="alert alert-err">{{ $errors->first() }}</div> @endif
        <form action="{{ route('password.update') }}" method="POST" class="stack">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $email) }}" required></div>
            <div class="field"><label for="password">New Password</label><input id="password" type="password" name="password" required minlength="8"></div>
            <div class="field"><label for="password_confirmation">Confirm Password</label><input id="password_confirmation" type="password" name="password_confirmation" required minlength="8"></div>
            <button type="submit" class="btn btn-primary btn-block">Update Password</button>
        </form>
    </div>
</div>
</body>
</html>
