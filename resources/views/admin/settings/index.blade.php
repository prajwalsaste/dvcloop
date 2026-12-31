@extends('layouts.panel')
@section('title', 'Platform Settings')

@section('content')
<div class="card card-pad" style="max-width:640px;">
    <form action="{{ route('admin.settings.update') }}" method="POST" class="stack">
        @csrf @method('PUT')
        <div class="field"><label>Brand Name</label><input type="text" name="brand_name" value="{{ old('brand_name', $settings['brand_name'] ?? 'TapLoop Cards') }}" required></div>
        <div class="field"><label>Support Email</label><input type="email" name="support_email" value="{{ old('support_email', $settings['support_email'] ?? '') }}" required></div>
        <div class="field"><label>Support Phone</label><input type="tel" name="support_phone" value="{{ old('support_phone', $settings['support_phone'] ?? '') }}"></div>
        <div class="form-grid">
            <div class="field"><label>Default Storage Quota (MB)</label><input type="number" name="default_storage_mb" value="{{ old('default_storage_mb', $settings['default_storage_mb'] ?? 50) }}" min="10" max="2000"></div>
            <div class="field"><label>Log Retention (Days)</label><input type="number" name="log_retention_days" value="{{ old('log_retention_days', $settings['log_retention_days'] ?? 90) }}" min="7" max="365"></div>
        </div>
        <button type="submit" class="btn btn-primary" style="width:max-content;">Save Settings</button>
    </form>
</div>
@endsection
