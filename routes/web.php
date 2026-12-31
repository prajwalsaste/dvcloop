<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Client\CardController as ClientCardController;
use App\Http\Controllers\Client\DashboardController as ClientDashboardController;
use App\Http\Controllers\Client\WorkspaceController as ClientWorkspaceController;
use App\Http\Controllers\Public\CardController as PublicCardController;
use App\Http\Controllers\Public\SmartLinkController as PublicSmartLinkController;
use Illuminate\Support\Facades\Route;

// Public Landing & Digital Visiting Cards
Route::get('/', [PublicCardController::class, 'home'])->name('home');
Route::view('/privacy', 'public.privacy')->name('privacy');
Route::view('/terms', 'public.terms')->name('terms');

Route::prefix('c')->group(function () {
    Route::get('/{slug}', [PublicCardController::class, 'show'])
        ->where('slug', '[a-zA-Z0-9\-_]+')
        ->name('public.card');
    Route::get('/{slug}/vcard', [PublicCardController::class, 'vcard'])
        ->where('slug', '[a-zA-Z0-9\-_]+')
        ->name('public.card.vcard');
    Route::get('/{slug}/qr', [PublicCardController::class, 'qr'])
        ->where('slug', '[a-zA-Z0-9\-_]+')
        ->name('public.card.qr');
    Route::post('/{slug}/enquiry', [PublicCardController::class, 'storeEnquiry'])
        ->middleware('throttle:enquiry')
        ->where('slug', '[a-zA-Z0-9\-_]+')
        ->name('public.card.enquiry');
    Route::post('/{slug}/event', [PublicCardController::class, 'trackEvent'])
        ->middleware('throttle:analytics-ping')
        ->where('slug', '[a-zA-Z0-9\-_]+')
        ->name('public.card.event');
});

// Permanent NFC / QR Smart Links
Route::get('/t/{code}', [PublicSmartLinkController::class, 'resolve'])
    ->where('code', '[a-zA-Z0-9]+')
    ->name('public.smart-link');
Route::get('/t/{code}/qr', [PublicSmartLinkController::class, 'qr'])
    ->where('code', '[a-zA-Z0-9]+')
    ->name('public.smart-link.qr');

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Client Dashboard
Route::middleware(['auth', 'role:CLIENT_ADMIN,SUPER_ADMIN'])
    ->prefix('client')
    ->name('client.')
    ->group(function () {
        Route::get('/', [ClientDashboardController::class, 'index'])->name('dashboard');
        Route::get('/cards', [ClientCardController::class, 'index'])->name('cards.index');
        Route::post('/cards', [ClientCardController::class, 'store'])->name('cards.store');
        Route::get('/cards/{card}/edit', [ClientCardController::class, 'edit'])->name('cards.edit');
        Route::put('/cards/{card}', [ClientCardController::class, 'update'])->name('cards.update');
        Route::post('/cards/{card}/publish', [ClientCardController::class, 'publish'])->name('cards.publish');
        Route::post('/cards/{card}/template', [ClientCardController::class, 'switchTemplate'])->name('cards.template');
        Route::post('/cards/{card}/reset-colors', [ClientCardController::class, 'resetColors'])->name('cards.reset-colors');
        Route::post('/cards/{card}/media', [ClientCardController::class, 'uploadMedia'])->name('cards.media.upload');
        Route::delete('/cards/{card}/media-slot', [ClientCardController::class, 'removeMediaSlot'])->name('cards.media.remove-slot');
        Route::delete('/cards/{card}/media/{media}', [ClientCardController::class, 'deleteMedia'])->name('cards.media.delete');
        Route::get('/cards/{card}/preview', [ClientCardController::class, 'preview'])->name('cards.preview');
        Route::delete('/cards/{card}', [ClientCardController::class, 'destroy'])->name('cards.destroy');

        Route::get('/templates', [ClientCardController::class, 'templates'])->name('templates.index');
        Route::get('/smart-links', [ClientWorkspaceController::class, 'smartLinks'])->name('smart-links.index');
        Route::post('/smart-links', [ClientWorkspaceController::class, 'storeSmartLink'])->name('smart-links.store');
        Route::put('/smart-links/{smartLink}', [ClientWorkspaceController::class, 'updateSmartLink'])->name('smart-links.update');
        Route::get('/nfc-devices', [ClientWorkspaceController::class, 'nfcDevices'])->name('nfc.index');
        Route::get('/qr-codes', [ClientWorkspaceController::class, 'qrCodes'])->name('qr.index');
        Route::get('/analytics', [ClientWorkspaceController::class, 'analytics'])->name('analytics.index');
        Route::get('/enquiries', [ClientWorkspaceController::class, 'enquiries'])->name('enquiries.index');
        Route::patch('/enquiries/{enquiry}', [ClientWorkspaceController::class, 'updateEnquiryStatus'])->name('enquiries.update');
        Route::get('/subscription', [ClientWorkspaceController::class, 'subscription'])->name('subscription.index');
        Route::get('/settings', [ClientWorkspaceController::class, 'settings'])->name('settings.index');
        Route::put('/settings', [ClientWorkspaceController::class, 'updateSettings'])->name('settings.update');
    });

// Super Admin Dashboard
Route::middleware(['auth', 'role:SUPER_ADMIN'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/clients', [AdminController::class, 'clients'])->name('clients.index');
        Route::get('/clients/onboard', [AdminController::class, 'showOnboarding'])->name('clients.onboard');
        Route::post('/clients/onboard', [AdminController::class, 'storeOnboarding'])->name('clients.onboard.store');
        Route::get('/clients/{tenant}', [AdminController::class, 'showClient'])->name('clients.show');
        Route::get('/clients/{tenant}/edit', [AdminController::class, 'editClient'])->name('clients.edit');
        Route::put('/clients/{tenant}', [AdminController::class, 'updateClient'])->name('clients.update');
        Route::post('/clients/{tenant}/create-card', [AdminController::class, 'createCardForClient'])->name('clients.create-card');
        Route::patch('/clients/{tenant}/status', [AdminController::class, 'toggleClientStatus'])->name('clients.status');

        Route::get('/cards', [AdminController::class, 'cards'])->name('cards.index');
        Route::patch('/cards/{card}/status', [AdminController::class, 'toggleCardStatus'])->name('cards.status');

        Route::get('/nfc-devices', [AdminController::class, 'nfcDevices'])->name('nfc.index');
        Route::post('/nfc-devices', [AdminController::class, 'storeNfcDevice'])->name('nfc.store');
        Route::put('/nfc-devices/{device}', [AdminController::class, 'updateNfcDevice'])->name('nfc.update');

        Route::get('/smart-links', [AdminController::class, 'smartLinks'])->name('smart-links.index');
        Route::post('/smart-links', [AdminController::class, 'storeSmartLink'])->name('smart-links.store');
        Route::patch('/smart-links/{smartLink}/toggle', [AdminController::class, 'toggleSmartLink'])->name('smart-links.toggle');

        Route::get('/templates', [AdminController::class, 'templates'])->name('templates.index');
        Route::patch('/templates/{template}/toggle', [AdminController::class, 'toggleTemplate'])->name('templates.toggle');

        Route::get('/subscriptions', [AdminController::class, 'subscriptions'])->name('subscriptions.index');
        Route::post('/subscriptions', [AdminController::class, 'storeSubscription'])->name('subscriptions.store');
        Route::post('/plans', [AdminController::class, 'storePlan'])->name('plans.store');

        Route::get('/enquiries', [AdminController::class, 'enquiries'])->name('enquiries.index');
        Route::patch('/enquiries/{enquiry}', [AdminController::class, 'updateEnquiry'])->name('enquiries.update');
        Route::get('/analytics', [AdminController::class, 'analytics'])->name('analytics.index');
        Route::get('/settings', [AdminController::class, 'settings'])->name('settings.index');
        Route::put('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
        Route::get('/audit-logs', [AdminController::class, 'auditLogs'])->name('audit-logs.index');
    });
