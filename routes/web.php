<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AzureAdminConsentController;
use App\Http\Controllers\DmiController;

/*
|--------------------------------------------------------------------------
| Web Routes - Multi-Tenant DMI
|--------------------------------------------------------------------------
*/

// Public Routes
Route::get('/', function () {
    return redirect()->route('login');
});

// Authentication Routes (Guest Only)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/consent', [DashboardController::class, 'showConsent'])->name('dashboard.consent');
    Route::post('/dashboard/create-customer', [DashboardController::class, 'createCustomer'])->name('dashboard.create-customer');
    Route::get('/dashboard/tenant/{id}', [DashboardController::class, 'showTenant'])->name('dashboard.tenant');

    // Azure Admin Consent Flow
    Route::prefix('azure')->name('azure.')->group(function () {
        Route::get('/admin-consent', [AzureAdminConsentController::class, 'initiateConsent'])->name('admin-consent');
        Route::get('/callback', [AzureAdminConsentController::class, 'handleCallback'])->name('callback');
        Route::post('/revoke-consent', [AzureAdminConsentController::class, 'revokeConsent'])->name('revoke-consent');
        Route::get('/connected-tenants', [AzureAdminConsentController::class, 'listConnectedTenants'])->name('connected-tenants');
    });

    // DMI Email Sending Routes
    Route::prefix('dmi')->name('dmi.')->group(function () {
        Route::get('/test', [DmiController::class, 'sendMailTest'])->name('test');
        Route::get('/send-campaign-email', [DmiController::class, 'sendCampaignEmail'])->name('send-campaign');
        Route::post('/send-bulk-emails', [DmiController::class, 'sendBulkEmails'])->name('send-bulk');
        Route::post('/available-senders', [DmiController::class, 'getAvailableSenders'])->name('available-senders');
    });
});

// Legacy routes for backward compatibility (optional - can be removed)
Route::get('/send-mail-test', function() {
    return redirect()->route('dmi.test');
});

