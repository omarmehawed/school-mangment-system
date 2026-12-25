<?php

declare(strict_types=1);

use App\Modules\Portals\Http\Controllers\GuardianPortalAccessController;
use App\Modules\Portals\Http\Controllers\ParentPortalController;
use App\Modules\Portals\Http\Controllers\StudentPortalController;
use Illuminate\Support\Facades\Route;

// Student Portal (Stage 15)
Route::prefix('portal/student')
    ->name('portal.student.')
    ->middleware(['auth', 'permission:portal.student.access'])
    ->group(static function (): void {
        Route::get('/', [StudentPortalController::class, 'index'])->name('home');
        Route::get('/documents/{document}/download', [StudentPortalController::class, 'downloadDocument'])
            ->middleware('throttle:30,1')
            ->name('documents.download');
        Route::post('/preferences', [StudentPortalController::class, 'updatePreferences'])
            ->middleware('throttle:20,1')
            ->name('preferences.update');
    });

// Parent Portal (Stage 15)
Route::prefix('portal/parent')
    ->name('portal.parent.')
    ->middleware(['auth', 'permission:portal.parent.access'])
    ->group(static function (): void {
        Route::get('/', [ParentPortalController::class, 'index'])->name('home');
        Route::get('/documents/{document}/download', [ParentPortalController::class, 'downloadDocument'])
            ->middleware('throttle:30,1')
            ->name('documents.download');
        Route::post('/requests', [ParentPortalController::class, 'storeRequest'])
            ->middleware(['permission:portal.requests.create', 'throttle:20,1'])
            ->name('requests.store');
        Route::post('/requests/{studentRequest}/reply', [ParentPortalController::class, 'replyToRequest'])
            ->middleware('throttle:30,1')
            ->name('requests.reply');
        Route::post('/preferences', [ParentPortalController::class, 'updatePreferences'])
            ->middleware('throttle:20,1')
            ->name('preferences.update');
    });

// Admin Guardian Portal Access Control (Stage 15)
Route::prefix('portal/admin')
    ->name('portal.admin.')
    ->middleware(['auth', 'permission:portal.guardian_access.manage'])
    ->group(static function (): void {
        Route::post('/guardians/{studentGuardian}/block', [GuardianPortalAccessController::class, 'setBlock'])
            ->name('guardians.block');
    });

// Legacy /guardian entry redirect (Addendum #11) — preserves /guardian/attendance, /guardian/learning, /guardian/summons
Route::middleware(['auth'])->group(static function (): void {
    Route::get('/guardian', static fn () => redirect()->route('portal.parent.home', status: 302))
        ->name('guardian.legacy.redirect');
});
