@extends('layouts.panel')
@section('title', 'Account Settings')

@section('content')
<div class="card card-pad" style="max-width:720px;">
    <form action="{{ route('client.settings.update') }}" method="POST" class="form-grid">
        @csrf @method('PUT')
        <div class="field"><label>Your Name</label><input type="text" name="name" value="{{ old('name', $user->name) }}" required></div>
        <div class="field"><label>Phone</label><input type="tel" name="phone" value="{{ old('phone', $user->phone) }}"></div>
        <div class="field"><label>Business Name</label><input type="text" name="business_name" value="{{ old('business_name', $tenant->name) }}" required></div>
        <div class="field"><label>Industry</label><input type="text" name="industry" value="{{ old('industry', $tenant->industry) }}"></div>
        <div class="field col-span-2"><label>Website</label><input type="url" name="website" value="{{ old('website', $tenant->website) }}"></div>

        <div class="col-span-2" style="border-top:1px solid var(--border);padding-top:12px;margin-top:4px;">
            <strong style="font-size:13px;">Change Password (optional)</strong>
        </div>
        <div class="field col-span-2"><label>Current Password</label><input type="password" name="current_password"></div>
        <div class="field"><label>New Password</label><input type="password" name="new_password" minlength="8"></div>
        <div class="field"><label>Confirm New Password</label><input type="password" name="new_password_confirmation" minlength="8"></div>

        <div class="col-span-2"><button type="submit" class="btn btn-primary">Save Settings</button></div>
    </form>
</div>
@endsection
