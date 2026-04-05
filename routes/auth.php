<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GoogleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication Routes (Google-Only)
|--------------------------------------------------------------------------
|
| These routes handle Google OAuth authentication. Traditional email/password
| registration and password reset have been removed. Users must be pre-added
| to the 'people' table with an allowed role to access the application.
|
*/

Route::middleware('guest')->group(function () {
    // Login page (shows Google sign-in button)
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    // Google OAuth routes
    Route::get('auth/google', [GoogleController::class, 'redirect'])
        ->name('google.redirect');

    Route::get('auth/google/callback', [GoogleController::class, 'callback'])
        ->name('google.callback');
});

Route::middleware('auth')->group(function () {
    // Logout
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
