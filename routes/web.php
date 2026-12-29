<?php

use App\Modules\Audit\Http\Controllers\AuditController;
use App\Modules\Auth\Http\Controllers\LocaleController;
use App\Modules\Auth\Http\Controllers\LoginController;
use App\Modules\Auth\Http\Controllers\PasswordResetController;
use App\Modules\Auth\Http\Controllers\UserManagementController;
use App\Modules\Citizens\Http\Controllers\CitizenController;
use App\Modules\Citizens\Http\Controllers\PublicRegistrationController;
use App\Modules\Households\Http\Controllers\HouseholdController;
use App\Modules\Offline\Http\Controllers\OfflineController;
use App\Modules\Regions\Http\Controllers\RegionController;
use App\Modules\Reports\Http\Controllers\DashboardController;
use App\Modules\Reports\Http\Controllers\ReportController;
use App\Modules\Settings\Http\Controllers\SettingsController;
use App\Modules\Verification\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicRegistrationController::class, 'portal'])->name('public.portal');
Route::get('/register', [PublicRegistrationController::class, 'show'])->name('public.register');
Route::post('/register', [PublicRegistrationController::class, 'store'])->name('public.register.store');
Route::get('/register/receipt', [PublicRegistrationController::class, 'receipt'])->name('public.receipt');

// Public administrative region cascade (non-sensitive region names only)
Route::get('/regions/{municipality}/postos', [RegionController::class, 'postos'])->name('regions.postos');
Route::get('/regions/{municipality}/sucos', [RegionController::class, 'sucos'])->name('regions.sucos');
Route::get('/regions/sucos/{suco}/aldeias', [RegionController::class, 'aldeias'])->name('regions.aldeias');

Route::post('/locale', [LocaleController::class, 'switch'])->name('locale.switch');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');

    Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware(['auth', 'active.user'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Regions
    Route::get('/regions', [RegionController::class, 'index'])->name('regions.index');

    // Citizens
    Route::get('/citizens', [CitizenController::class, 'index'])->name('citizens.index');
    Route::get('/citizens/create', [CitizenController::class, 'create'])->name('citizens.create');
    Route::post('/citizens', [CitizenController::class, 'store'])->name('citizens.store');
    Route::get('/citizens/{citizen}', [CitizenController::class, 'show'])->name('citizens.show');
    Route::put('/citizens/{citizen}', [CitizenController::class, 'update'])->name('citizens.update');
    Route::post('/citizens/{citizen}/archive', [CitizenController::class, 'archive'])->name('citizens.archive');
    Route::post('/citizens/{citizen}/reveal', [CitizenController::class, 'reveal'])->name('citizens.reveal');

    // Households
    Route::get('/households', [HouseholdController::class, 'index'])->name('households.index');
    Route::post('/households', [HouseholdController::class, 'store'])->name('households.store');
    Route::post('/households/{household}/members', [HouseholdController::class, 'assignMember'])->name('households.members.assign');

    // Verification & Duplicate Resolution
    Route::get('/verification', [VerificationController::class, 'index'])->name('verification.index');
    Route::post('/verification/{citizen}/decide', [VerificationController::class, 'decide'])->name('verification.decide');
    Route::post('/verification/duplicates/{candidate}/resolve', [VerificationController::class, 'resolveDuplicate'])->name('verification.duplicates.resolve');

    // Reports & Exports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::post('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/reports/exports/{exportJob}/download', [ReportController::class, 'download'])->name('reports.download');

    // Offline Provisioning & Sync
    Route::get('/offline', [OfflineController::class, 'index'])->name('offline.index');
    Route::post('/offline/provision', [OfflineController::class, 'provision'])->name('offline.provision');
    Route::post('/offline/sync', [OfflineController::class, 'sync'])->name('offline.sync');

    // Governance (SYS / AUD)
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::post('/users/{target}/toggle-status', [UserManagementController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::post('/users/{target}/permissions', [UserManagementController::class, 'grantPermission'])->name('users.permissions.grant');

    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
});
