<?php

use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Api\PublicApiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Admin\ActionController as AdminActionController;
use App\Http\Controllers\Admin\WorkspaceController as AdminWorkspaceController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Broker\ListingController;
use App\Http\Controllers\Broker\ProfileController;
use App\Http\Controllers\Broker\ViewingStatusController;
use App\Http\Controllers\Broker\WorkspaceController;
use App\Http\Controllers\Public\MediaFileController;
use App\Http\Controllers\Public\BrokerDirectoryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PropertyController;
use App\Http\Controllers\Public\PropertySearchController;
use App\Http\Controllers\Public\ViewingController;
use App\Services\Media\LocalMediaStorage;
use Illuminate\Support\Facades\Route;

// --- Public pages (React: #/, #/search, #/property/:id, #/brokers) ---
Route::get('/', HomeController::class)->name('home');
Route::get('/search', PropertySearchController::class)->name('properties.search');
Route::get('/property/{propertyId}', [PropertyController::class, 'show'])->name('properties.show');
Route::get('/brokers', BrokerDirectoryController::class)->name('brokers.index');

// Viewing booking (Java: POST /properties/{id}/viewings/request-otp and /verify-otp)
Route::post('/property/{propertyId}/viewings/request-otp', [ViewingController::class, 'requestOtp'])
    ->name('viewings.request-otp');
Route::post('/property/{propertyId}/viewings/verify-otp', [ViewingController::class, 'verifyOtp'])
    ->name('viewings.verify-otp');
Route::post('/property/{propertyId}/viewings/change-phone', [ViewingController::class, 'changePhone'])
    ->name('viewings.change-phone');

// --- Public JSON API (Java GET endpoints that need no login) ---
Route::prefix('api/v1')->name('api.')->group(function () {
    Route::get('/properties', [PublicApiController::class, 'properties'])->name('properties.search');
    Route::get('/properties/{propertyId}', [PublicApiController::class, 'property'])->name('properties.show');
    Route::get('/properties/{propertyId}/media', [PublicApiController::class, 'media'])->name('properties.media');
    Route::get('/categories', [PublicApiController::class, 'categories'])->name('categories');
    Route::get('/brokers/{brokerId}', [PublicApiController::class, 'broker'])->name('brokers.show');
});

// --- Authentication (Java: /auth/**) ---
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
Route::get('/login/verify-otp', [LoginController::class, 'showMfa'])->name('login.mfa');
Route::post('/login/verify-otp', [LoginController::class, 'verifyMfa'])->name('login.mfa.verify');
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.forgot');
Route::post('/forgot-password', [PasswordResetController::class, 'sendOtp'])->name('password.forgot.send');
Route::get('/reset-password', [PasswordResetController::class, 'showReset'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.reset.update');

// --- Signed-in account (Java: /users/me/**, any role) ---
Route::middleware('auth')->group(function () {
    Route::get('/account/password', [PasswordController::class, 'edit'])->name('account.password');
    Route::patch('/account/password', [PasswordController::class, 'update'])->name('account.password.update');
});

// --- Uploaded files (Java: GET /media/** served from the storage folder) ---
// Served where LocalMediaStorage builds their URLs (MEDIA_PUBLIC_URL_PREFIX), and always under /media,
// where files saved before a prefix change still point.
$mediaPrefix = app(LocalMediaStorage::class)->publicUrlPrefix();
Route::get($mediaPrefix.'/{path}', MediaFileController::class)->where('path', '(properties|users)/.+')->name('media.show');
if ($mediaPrefix !== '/media') {
    Route::get('/media/{path}', MediaFileController::class)->where('path', '(properties|users)/.+')->name('media.legacy');
}

// --- Broker workspace (React: #/broker/dashboard, /properties, /viewings, /settings) ---
Route::middleware('role:BROKER')->prefix('broker')->name('broker.')->group(function () {
    Route::redirect('/', '/broker/dashboard');
    Route::get('/dashboard', [WorkspaceController::class, 'dashboard'])->name('dashboard');
    Route::get('/properties', [WorkspaceController::class, 'properties'])->name('properties');
    Route::get('/properties/export.csv', [WorkspaceController::class, 'exportCsv'])->name('properties.export');
    Route::get('/viewings', [WorkspaceController::class, 'viewings'])->name('viewings');
    Route::get('/settings', [WorkspaceController::class, 'settings'])->name('settings');

    Route::post('/properties', [ListingController::class, 'store'])->name('properties.store');
    Route::put('/properties/{propertyId}', [ListingController::class, 'update'])->name('properties.update');
    Route::patch('/properties/{propertyId}/status', [ListingController::class, 'updateStatus'])->name('properties.status');
    Route::delete('/properties/{propertyId}', [ListingController::class, 'destroy'])->name('properties.destroy');
    Route::patch('/viewings/{appointmentId}/status', ViewingStatusController::class)->name('viewings.status');
    Route::patch('/settings/profile', ProfileController::class)->name('profile.update');
});

// --- Admin workspace (React: #/admin/overview, /brokers, /properties, /viewings, /reports, /audit) ---
Route::middleware('role:ADMIN')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminWorkspaceController::class, 'overview'])->name('overview');
    Route::get('/overview', [AdminWorkspaceController::class, 'overview']);
    Route::get('/brokers', [AdminWorkspaceController::class, 'brokers'])->name('brokers');
    Route::get('/properties', [AdminWorkspaceController::class, 'properties'])->name('properties');
    Route::get('/viewings', [AdminWorkspaceController::class, 'viewings'])->name('viewings');
    Route::get('/reports', [AdminWorkspaceController::class, 'reports'])->name('reports');
    Route::get('/audit', [AdminWorkspaceController::class, 'audit'])->name('audit');

    Route::post('/brokers', [AdminActionController::class, 'createBroker'])->name('brokers.store');
    Route::patch('/users/{userId}/status', [AdminActionController::class, 'userStatus'])->name('users.status');
    Route::patch('/properties/{propertyId}/status', [AdminActionController::class, 'propertyStatus'])->name('properties.status');
    Route::patch('/viewings/{appointmentId}/status', [AdminActionController::class, 'viewingStatus'])->name('viewings.status');
});
