<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Sensitive Route Patterns (T-PERM-2)
    |--------------------------------------------------------------------------
    |
    | Every named route matching one of these patterns must declare explicit
    | Spatie permission/role middleware OR be registered below with its
    | controller/service policy enforcement class.
    |
    */
    'patterns' => [
        '/^finance\./',
        '/^examinations\./',
        '/^students\./',
        '/^portal\./',
        '/^learning\./',
        '/^attendance\./',
        '/^admin\./',
        '/^users\./',
        '/^staff\./',
        '/^student-affairs\./',
        '/^consent-forms\./',
        '/^results\./',
        '/^reports\./',
        '/^audit-logs\./',
        '/\.(download|upload|pdf|xlsx|receipt|attachment|document)/',
    ],

    /*
    |--------------------------------------------------------------------------
    | Explicitly Documented Controller-Scoped Sensitive Routes
    |--------------------------------------------------------------------------
    |
    | Routes that intentionally rely on controller/service authorization rather
    | than route-level permission middleware (e.g. self-service payslips or
    | photo ownership checks). Every entry MUST name the enforcing class/method.
    |
    */
    'controller_scoped_policies' => [
        'admin.users.status' => 'App\Modules\Auth\Http\Controllers\UserManagementController@updateStatus (verifies users.manage / role hierarchy)',
        'portal.parent.children.photo.update' => 'App\Http\Controllers\OfficialPhotoController@updateChildByParent (enforces guardian link; unified in P0-7)',
        'staff.my-payslips' => 'App\Modules\Finance\Http\Controllers\PayrollController@myPayslips (scoped to authenticated staff user)',
        'staff.my-payslips.pdf' => 'App\Modules\Finance\Http\Controllers\PayrollController@myPayslipPdf (scoped to authenticated staff user)',
        'staff.photo.update' => 'App\Http\Controllers\OfficialPhotoController@updateStaff (enforces staff.update or self-scope)',
        'staff.photo.destroy' => 'App\Http\Controllers\OfficialPhotoController@destroyStaff (enforces staff.update or self-scope)',
        'students.photo.update' => 'App\Http\Controllers\OfficialPhotoController@updateStudent (enforces students.update / students.profile.edit)',
        'students.photo.destroy' => 'App\Http\Controllers\OfficialPhotoController@destroyStudent (enforces students.update / students.profile.edit)',
        'files.download' => 'App\Http\Controllers\StoredFileDownloadController@download (enforces StoredFilePolicy::canDownload)',
        // Public/external signed or token-verified endpoints (hardened in P0-8 & FS-2)
        'admissions.apply.documents' => 'Public admission application upload (applicant token verified in controller; ownership hardened in FS-2)',
        'admissions.apply.pdf' => 'Public admission application PDF (applicant token verified in controller; ownership hardened in FS-2)',
        'results.documents.verify' => 'Public certificate QR verification endpoint (read-only hash lookup)',
        'finance.sandbox.webhook' => 'Payment gateway webhook (signature + attempt + amount verification hardened in P0-8)',
        'finance.sandbox.redirect' => 'Payment gateway redirect callback (attempt verification hardened in P0-8/F-11)',
    ],
];
