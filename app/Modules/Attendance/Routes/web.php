<?php

declare(strict_types=1);

use App\Http\Controllers\GlobalSearchController;
use App\Modules\Attendance\Http\Controllers\AttendanceActionController;
use App\Modules\Attendance\Http\Controllers\AttendanceHubController;
use App\Modules\Attendance\Http\Controllers\GateDeviceIngestionController;
use App\Modules\Attendance\Http\Controllers\GateMovementController;
use App\Modules\Attendance\Http\Controllers\GuardianAttendanceController;
use Illuminate\Support\Facades\Route;

// Phase 9 (GA-2): Registered School Gate Device Ingestion API (device bearer token auth, rate-limited)
Route::post('/api/gate/events', [GateDeviceIngestionController::class, 'ingest'])
    ->middleware('throttle:60,1')
    ->name('api.gate.events.ingest');

Route::middleware(['web', 'auth'])->group(function (): void {
    // System-wide Global Search (Addendum v2 §3)
    Route::get('/global-search', GlobalSearchController::class)
        ->middleware('permission:global_search.use')
        ->name('global-search');

    // Staff / Teacher / Supervisor / Admin unified Attendance Hub
    Route::prefix('attendance')->name('attendance.')->group(function (): void {
        Route::get('/', [AttendanceHubController::class, 'index'])->middleware('permission:attendance.view')->name('index');
        Route::get('/reports/export', [AttendanceHubController::class, 'exportReport'])->middleware('permission:attendance.reports.export')->name('reports.export');
        Route::get('/reports/pdf', [AttendanceHubController::class, 'exportPdf'])->middleware('permission:attendance.reports.export')->name('reports.pdf');

        // Fast Register & Session Lifecycle
        Route::post('/register/save', [AttendanceActionController::class, 'saveRegister'])->middleware('permission:attendance.record')->name('register.save');
        Route::post('/sessions/{session}/approve', [AttendanceActionController::class, 'approveSession'])->middleware('permission:attendance.approve')->name('sessions.approve');
        Route::post('/sessions/{session}/lock', [AttendanceActionController::class, 'lockSession'])->middleware('permission:attendance.lock')->name('sessions.lock');
        Route::post('/sessions/{session}/reopen', [AttendanceActionController::class, 'reopenSession'])->middleware('permission:attendance.reopen')->name('sessions.reopen');
        Route::post('/close-day', [AttendanceActionController::class, 'closeDay'])->middleware('permission:attendance.day_close')->name('close-day');

        // Excuses
        Route::post('/excuses', [AttendanceActionController::class, 'storeExcuse'])->middleware('permission:attendance.excuses.submit_for_student')->name('excuses.store');
        Route::patch('/excuses/{excuse}/review', [AttendanceActionController::class, 'reviewExcuse'])->middleware('permission:attendance.excuses.review')->name('excuses.review');

        // Early Departure (3-step: request -> decide -> exit)
        Route::post('/early-departures', [AttendanceActionController::class, 'storeEarlyDeparture'])->middleware('permission:attendance.early_departure.request')->name('early-departures.store');
        Route::patch('/early-departures/{earlyDeparture}/decide', [AttendanceActionController::class, 'decideEarlyDeparture'])->middleware('permission:attendance.early_departure.approve')->name('early-departures.decide');
        Route::post('/early-departures/{earlyDeparture}/exit', [AttendanceActionController::class, 'recordEarlyDepartureExit'])->middleware('permission:attendance.early_departure.record_exit')->name('early-departures.exit');

        // Authorized Pickups (Student Profile)
        Route::post('/students/{student}/pickups', [AttendanceActionController::class, 'storeAuthorizedPickup'])->middleware('permission:attendance.pickups.manage')->name('pickups.store');
        Route::delete('/pickups/{pickup}', [AttendanceActionController::class, 'destroyAuthorizedPickup'])->middleware('permission:attendance.pickups.manage')->name('pickups.destroy');

        // Floor Supervision & Handovers
        Route::post('/supervision/start', [AttendanceActionController::class, 'startSupervision'])->middleware('permission:floor_supervisors.supervise')->name('supervision.start');
        Route::patch('/supervision/{supervision}/handover', [AttendanceActionController::class, 'handOverSupervision'])->middleware('permission:floor_supervisors.supervise')->name('supervision.handover');
        Route::post('/sessions/{session}/handover', [AttendanceActionController::class, 'handOverRegister'])->middleware('permission:floor_supervisors.handover')->name('handovers.store');
        Route::patch('/handovers/{handover}/resolve', [AttendanceActionController::class, 'resolveHandover'])->middleware('permission:attendance.handovers.receive')->name('handovers.resolve');

        // Corrections
        Route::post('/sessions/{session}/corrections', [AttendanceActionController::class, 'storeCorrection'])->middleware('permission:attendance.corrections.request')->name('corrections.store');
        Route::patch('/corrections/{correction}/review', [AttendanceActionController::class, 'reviewCorrection'])->middleware('permission:attendance.corrections.approve')->name('corrections.review');

        // Phase 9 (GA-3, GA-4): School Gate Movement Log & Manual Fallback (separate from Lesson Attendance)
        Route::get('/gate-movements', [GateMovementController::class, 'index'])
            ->middleware('permission:attendance.gate.view|attendance.view')
            ->name('gate-movements.index');
        Route::post('/gate-movements', [GateMovementController::class, 'storeManual'])
            ->middleware('permission:attendance.gate.record')
            ->name('gate-movements.store');
    });

    // Guardian Minimal Attendance Portal (ParentLayout)
    Route::prefix('guardian/attendance')->name('guardian.attendance.')->middleware('permission:guardian_attendance.access')->group(function (): void {
        Route::get('/', [GuardianAttendanceController::class, 'index'])->name('index');
        Route::post('/excuses', [GuardianAttendanceController::class, 'storeExcuse'])->name('excuses.store');
        Route::post('/early-departures', [GuardianAttendanceController::class, 'storeEarlyDeparture'])->name('early-departures.store');
    });
});
