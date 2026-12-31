@extends('layouts.panel')
@section('title', 'Edit Client: ' . $tenant->name)
@section('topbar-actions')
    <a href="{{ route('admin.clients.index') }}" class="btn btn-secondary btn-sm">← Back to Clients</a>
    @if($tenant->digitalCards->isNotEmpty())
        <a href="{{ route('client.cards.edit', $tenant->digitalCards->first()) }}" class="btn btn-primary btn-sm">Edit Card</a>
    @endif
@endsection

@section('content')
<div class="card card-pad" style="max-width:740px;">
    <form action="{{ route('admin.clients.update', $tenant) }}" method="POST" class="form-grid">
        @csrf @method('PUT')
        <div class="field"><label>Business / Company Name *</label><input type="text" name="name" value="{{ old('name', $tenant->name) }}" required></div>
        <div class="field"><label>Contact Person *</label><input type="text" name="contact_name" value="{{ old('contact_name', $tenant->contact_name) }}" required></div>
        <div class="field"><label>Email *</label><input type="email" name="email" value="{{ old('email', $tenant->email) }}" required></div>
        <div class="field"><label>Phone</label><input type="tel" name="phone" value="{{ old('phone', $tenant->phone) }}"></div>
        <div class="field"><label>Website</label><input type="url" name="website" value="{{ old('website', $tenant->website) }}" placeholder="https://..."></div>
        <div class="field"><label>Industry</label><input type="text" name="industry" value="{{ old('industry', $tenant->industry) }}"></div>
        <div class="field">
            <label>Account Status</label>
            <select name="status">
                <option value="ACTIVE" @selected($tenant->status === 'ACTIVE')>Active</option>
                <option value="SUSPENDED" @selected($tenant->status === 'SUSPENDED')>Suspended</option>
                <option value="INACTIVE" @selected($tenant->status === 'INACTIVE')>Inactive</option>
            </select>
        </div>
        <div class="field"><label>Media Storage Limit (MB)</label><input type="number" name="storage_limit_mb" value="{{ old('storage_limit_mb', $tenant->storage_limit_mb) }}" min="10" max="5000" required></div>
        <div class="field col-span-2"><label>Internal Notes</label><textarea name="notes" rows="2">{{ old('notes', $tenant->notes) }}</textarea></div>
        <div class="col-span-2 row">
            <button type="submit" class="btn btn-primary">Save Client Details</button>
            <a href="{{ route('admin.clients.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
