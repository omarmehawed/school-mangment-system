<?php

declare(strict_types=1);

use App\Modules\Auth\Http\Controllers\AccountStatusPageController;
use App\Modules\Auth\Http\Controllers\ForcePasswordChangeController;
use App\Modules\Auth\Http\Controllers\LocaleController;
use App\Modules\Auth\Http\Controllers\RoleAccessReviewController;
use App\Modules\Auth\Http\Controllers\RoleManagementController;
use App\Modules\Auth\Http\Controllers\UserManagementController;
use App\Modules\Auth\Http\Controllers\UserTrashController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web'])->group(function (): void {
    // Bilingual locale switcher (guests & authenticated users)
    Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

    // Account status & access denied informational pages
    Route::get('/account/disabled', [AccountStatusPageController::class, 'disabled'])->name('account.disabled');
    Route::get('/account/pending', [AccountStatusPageController::class, 'pending'])->name('account.pending');
    Route::get('/access-denied', [AccountStatusPageController::class, 'accessDenied'])->name('access.denied');

    // Forced password change for authenticated users with must_change_password=true
    Route::middleware(['auth'])->group(function (): void {
        Route::get('/password/force-change', [ForcePasswordChangeController::class, 'show'])->name('password.force-change');
        Route::put('/password/force-change', [ForcePasswordChangeController::class, 'update'])->name('password.force-change.update');
    });

    // Administrative User & Role Management (backend-enforced via Policies + Spatie Permissions)
    Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function (): void {
        // User Management
        Route::get('/users', [UserManagementController::class, 'index'])->middleware('permission:users.view')->name('users.index');
        Route::post('/users/bulk-action', [UserManagementController::class, 'bulkAction'])->middleware('permission:users.update')->name('users.bulk-action');
        Route::get('/users/create', [UserManagementController::class, 'create'])->middleware('permission:users.create')->name('users.create');
        Route::get('/users/trash', [UserTrashController::class, 'index'])->middleware('permission:users.trash.view')->name('users.trash.index');
        Route::delete('/users/trash/{user}/force-delete', [UserTrashController::class, 'forceDelete'])->whereNumber('user')->middleware('permission:users.trash.force_delete')->name('users.trash.force-delete');
        Route::post('/users', [UserManagementController::class, 'store'])->middleware('permission:users.create')->name('users.store');
        Route::get('/users/{user}', [UserManagementController::class, 'show'])->whereNumber('user')->middleware('permission:users.view')->name('users.show');
        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->middleware('permission:users.update')->name('users.edit');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->middleware('permission:users.update')->name('users.update');
        Route::patch('/users/{user}/status', [UserManagementController::class, 'updateStatus'])->name('users.status');
        Route::put('/users/{user}/roles', [UserManagementController::class, 'syncRoles'])->middleware('permission:users.assign_roles')->name('users.roles');
        Route::post('/users/{user}/revoke-sessions', [UserManagementController::class, 'revokeSessions'])->middleware('permission:users.revoke_sessions')->name('users.revoke-sessions');
        Route::post('/users/{user}/reset-password', [UserManagementController::class, 'initiatePasswordReset'])->middleware('permission:users.reset_password')->name('users.reset-password');

        // Role & Permission Management
        Route::get('/roles', [RoleManagementController::class, 'index'])->middleware('permission:roles.view')->name('roles.index');
        Route::get('/roles/access-review', [RoleAccessReviewController::class, 'index'])->middleware('permission:roles.view')->name('roles.access-review');
        Route::get('/roles/create', [RoleManagementController::class, 'create'])->middleware('permission:roles.create')->name('roles.create');
        Route::post('/roles', [RoleManagementController::class, 'store'])->middleware('permission:roles.create')->name('roles.store');
        Route::get('/roles/{role}', [RoleManagementController::class, 'show'])->middleware('permission:roles.view')->name('roles.show');
        Route::get('/roles/{role}/edit', [RoleManagementController::class, 'edit'])->middleware('permission:roles.update')->name('roles.edit');
        Route::put('/roles/{role}', [RoleManagementController::class, 'update'])->middleware('permission:roles.update')->name('roles.update');
        Route::post('/roles/{role}/duplicate', [RoleManagementController::class, 'duplicate'])->middleware('permission:roles.create')->name('roles.duplicate');
        Route::put('/roles/{role}/permissions', [RoleManagementController::class, 'syncPermissions'])->middleware('permission:roles.assign_permissions')->name('roles.permissions');
        Route::delete('/roles/{role}', [RoleManagementController::class, 'destroy'])->middleware('permission:roles.delete')->name('roles.destroy');
    });
});
