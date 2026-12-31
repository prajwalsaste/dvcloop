<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'Socialoop') }}</title>
    <link rel="stylesheet" href="/assets/css/fonts.css">
    <link rel="stylesheet" href="/assets/css/app.css">
    @stack('head')
</head>
<body>
@php
    $isAdminArea = request()->routeIs('admin.*');
@endphp
<div class="panel-layout">
    <div class="panel-backdrop" id="panel-backdrop"></div>
    <aside class="panel-sidebar" id="panel-sidebar" aria-label="Main navigation">
        <a href="{{ $isAdminArea ? route('admin.dashboard') : route('client.dashboard') }}" class="panel-brand">
            <span class="panel-brand-mark">{{ strtoupper(substr(config('app.name', 'Socialoop'), 0, 1)) }}</span>
            <span>{{ config('app.name', 'Socialoop') }}</span>
        </a>

        <div class="panel-role-tag">{{ $isAdminArea ? 'Platform Admin' : 'Client Workspace' }}</div>
        <nav class="panel-nav">
            @if($isAdminArea)
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"><x-icon name="home" /> Dashboard</a>
                <a href="{{ route('admin.clients.index') }}" class="{{ request()->routeIs('admin.clients.*') ? 'is-active' : '' }}"><x-icon name="users" /> Clients</a>
                <a href="{{ route('admin.cards.index') }}" class="{{ request()->routeIs('admin.cards.*') ? 'is-active' : '' }}"><x-icon name="card" /> Digital Cards</a>
                <a href="{{ route('admin.nfc.index') }}" class="{{ request()->routeIs('admin.nfc.*') ? 'is-active' : '' }}"><x-icon name="nfc" /> NFC Devices</a>
                <a href="{{ route('admin.smart-links.index') }}" class="{{ request()->routeIs('admin.smart-links.*') ? 'is-active' : '' }}"><x-icon name="link" /> Smart Links</a>
                <a href="{{ route('admin.enquiries.index') }}" class="{{ request()->routeIs('admin.enquiries.*') ? 'is-active' : '' }}"><x-icon name="inbox" /> Enquiries</a>
                <a href="{{ route('admin.templates.index') }}" class="{{ request()->routeIs('admin.templates.*') ? 'is-active' : '' }}"><x-icon name="layers" /> Templates</a>
                <a href="{{ route('admin.subscriptions.index') }}" class="{{ request()->routeIs('admin.subscriptions.*') ? 'is-active' : '' }}"><x-icon name="credit-card" /> Subscriptions</a>
                <a href="{{ route('admin.analytics.index') }}" class="{{ request()->routeIs('admin.analytics.*') ? 'is-active' : '' }}"><x-icon name="chart" /> Analytics</a>
                <a href="{{ route('admin.settings.index') }}" class="{{ request()->routeIs('admin.settings.*') ? 'is-active' : '' }}"><x-icon name="settings" /> Settings</a>
                <a href="{{ route('admin.audit-logs.index') }}" class="{{ request()->routeIs('admin.audit-logs.*') ? 'is-active' : '' }}"><x-icon name="shield" /> Audit Logs</a>
            @else
                <a href="{{ route('client.dashboard') }}" class="{{ request()->routeIs('client.dashboard') ? 'is-active' : '' }}"><x-icon name="home" /> Overview</a>
                <a href="{{ route('client.cards.index') }}" class="{{ request()->routeIs('client.cards.*') ? 'is-active' : '' }}"><x-icon name="card" /> My Digital Cards</a>
                <a href="{{ route('client.templates.index') }}" class="{{ request()->routeIs('client.templates.*') ? 'is-active' : '' }}"><x-icon name="layers" /> Templates</a>
                <a href="{{ route('client.smart-links.index') }}" class="{{ request()->routeIs('client.smart-links.*') ? 'is-active' : '' }}"><x-icon name="link" /> Smart Links</a>
                <a href="{{ route('client.nfc.index') }}" class="{{ request()->routeIs('client.nfc.*') ? 'is-active' : '' }}"><x-icon name="nfc" /> NFC Devices</a>
                <a href="{{ route('client.qr.index') }}" class="{{ request()->routeIs('client.qr.*') ? 'is-active' : '' }}"><x-icon name="qr" /> QR Codes</a>
                <a href="{{ route('client.enquiries.index') }}" class="{{ request()->routeIs('client.enquiries.*') ? 'is-active' : '' }}"><x-icon name="inbox" /> Enquiries</a>
                <a href="{{ route('client.analytics.index') }}" class="{{ request()->routeIs('client.analytics.*') ? 'is-active' : '' }}"><x-icon name="chart" /> Analytics</a>
                <a href="{{ route('client.subscription.index') }}" class="{{ request()->routeIs('client.subscription.*') ? 'is-active' : '' }}"><x-icon name="credit-card" /> Subscription</a>
                <a href="{{ route('client.settings.index') }}" class="{{ request()->routeIs('client.settings.*') ? 'is-active' : '' }}"><x-icon name="settings" /> Account Settings</a>
                @if(auth()->user()->isSuperAdmin())
                    <a href="{{ route('admin.dashboard') }}"><x-icon name="shield" /> Switch to Admin</a>
                @endif
            @endif
        </nav>

        <div class="panel-sidebar-foot">
            <div class="panel-user-box">
                <div class="panel-user-name">{{ auth()->user()->name }}</div>
                <div class="panel-user-email">{{ auth()->user()->email }}</div>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm btn-block"><x-icon name="logout" class="icon-sm" /> Sign Out</button>
            </form>
        </div>
    </aside>

    <div class="panel-main">
        <header class="panel-topbar">
            <div class="panel-topbar-left">
                <button type="button" class="panel-menu-btn" id="panel-menu-btn" aria-label="Toggle navigation">
                    <x-icon name="menu" />
                </button>
                <h1 class="panel-page-title">@yield('title', 'Dashboard')</h1>
            </div>
            <div class="row">@yield('topbar-actions')</div>
        </header>

        <main class="panel-content">
            @if(session('status'))
                <div class="alert alert-ok" role="status">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-err" role="alert">{{ $errors->first() }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

<script type="module" src="/assets/js/app.js"></script>
@stack('scripts')
</body>
</html>
