<?php

use App\Http\Controllers\BudgetLineController;
use App\Http\Controllers\CashAdvanceController;
use App\Http\Controllers\ClaimExportController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\InternalReimbursementController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SponsorInflowController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    if (Illuminate\Support\Facades\Auth::check()) {
        return redirect()->route('dashboard');
    }

    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('home');

// Protected routes (require auth + role)
Route::middleware(['auth', 'verified', 'role'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Strategic Overview
    Route::get('/overview', [OverviewController::class, 'index'])->name('overview');

    // Budget Lines CRUD
    Route::resource('budget-lines', BudgetLineController::class);

    // Contacts CRUD (renamed from People)
    Route::get('contacts/summary', [ContactController::class, 'summary'])->name('contacts.summary');
    Route::resource('contacts', ContactController::class);

    // Expenses CRUD
    Route::resource('expenses', ExpenseController::class);

    // Add detail to expense
    Route::post('/expenses/{expense}/details', [ExpenseController::class, 'addDetail'])
        ->name('expenses.details.store');

    // Update expense detail
    Route::put('/expense-details/{detail}', [ExpenseController::class, 'updateDetail'])
        ->name('expenses.details.update');

    // Payments CRUD
    Route::resource('payments', PaymentController::class);

    // Cash Advances CRUD
    Route::resource('cash-advances', CashAdvanceController::class);

    // Sponsor Inflows CRUD
    Route::resource('sponsor-inflows', SponsorInflowController::class);

    // Internal Reimbursements CRUD
    Route::resource('internal-reimbursements', InternalReimbursementController::class);

    // User Management (Protected by Policy/Controller checks, mainly for Admin/Chair)
    Route::resource('users', \App\Http\Controllers\UserController::class);

    // Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('/settings/google/connect', [SettingsController::class, 'connectGoogle'])->name('settings.google.connect');
    Route::post('/settings/google/disconnect', [SettingsController::class, 'disconnectGoogle'])->name('settings.google.disconnect');

    // Export
    Route::post('/export/sheets', [ExportController::class, 'exportToSheets'])->name('export.sheets');
    Route::post('/claims/export', [ClaimExportController::class, 'export'])->name('claims.export');
});

// Profile routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');

    // Google OAuth callback (needs auth but not role check)
    Route::get('/settings/google/callback', [SettingsController::class, 'googleCallback'])->name('settings.google.callback');
});

require __DIR__.'/auth.php';
