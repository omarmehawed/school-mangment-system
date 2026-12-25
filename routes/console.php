<?php

use App\Modules\Attendance\Jobs\AutoLockAttendanceSessionsJob;
use App\Modules\Attendance\Jobs\DetectAttendanceThresholdAlertsJob;
use App\Modules\Attendance\Jobs\DetectMissingAttendanceRegistersJob;
use App\Modules\Examinations\Jobs\AutoSubmitExpiredExamAttemptsJob;
use App\Modules\Learning\Jobs\CloseExpiredHomeworkJob;
use App\Modules\Learning\Jobs\NotifyHomeworkDueSoonJob;
use App\Modules\Learning\Jobs\PublishScheduledLearningContentJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new AutoLockAttendanceSessionsJob)->everyThirtyMinutes();
Schedule::job(new DetectMissingAttendanceRegistersJob)->hourly();
Schedule::job(new DetectAttendanceThresholdAlertsJob)->dailyAt('15:00');
Schedule::job(new PublishScheduledLearningContentJob)->everyFiveMinutes();
Schedule::job(new CloseExpiredHomeworkJob)->everyFifteenMinutes();
Schedule::job(new NotifyHomeworkDueSoonJob)->dailyAt('07:30');
Schedule::job(new AutoSubmitExpiredExamAttemptsJob)->everyMinute();
