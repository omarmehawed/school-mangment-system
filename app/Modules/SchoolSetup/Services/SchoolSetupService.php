<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Services;

use App\Modules\SchoolSetup\Enums\SchoolClassification;
use App\Modules\SchoolSetup\Enums\SchoolStatus;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolBranding;
use App\Modules\SchoolSetup\Models\SchoolLocalizationSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use Illuminate\Support\Facades\DB;

final class SchoolSetupService
{
    /**
     * Retrieve or lazily initialize the single SchoolProfile for this independent installation,
     * along with its default Branding, Localization, Main Branch, and Default Schedule.
     */
    public function getOrInitializeSchool(): SchoolProfile
    {
        /** @var SchoolProfile|null $existing */
        $existing = SchoolProfile::query()->where('singleton_key', 1)->first();

        if ($existing !== null) {
            return $existing;
        }

        return DB::transaction(function (): SchoolProfile {
            $school = SchoolProfile::query()->create([
                'singleton_key' => 1,
                'name_en' => 'School Management System',
                'name_ar' => 'نظام إدارة المدرسة',
                'display_name' => 'School Management System',
                'code' => 'SCH-001',
                'classification' => SchoolClassification::Private,
                'supported_stages' => ['primary', 'preparatory', 'secondary'],
                'status' => SchoolStatus::SetupIncomplete,
                'wizard_current_step' => 1,
            ]);

            SchoolBranding::query()->create([
                'school_profile_id' => $school->id,
            ]);

            SchoolLocalizationSetting::query()->create([
                'school_profile_id' => $school->id,
                'default_locale' => 'en',
                'enabled_locales' => ['en', 'ar'],
                'timezone' => 'Africa/Cairo',
            ]);

            Branch::query()->create([
                'school_profile_id' => $school->id,
                'name_en' => 'Main Branch',
                'name_ar' => 'الفرع الرئيسي',
                'code' => 'MAIN',
                'branch_type' => 'main',
                'status' => 'active',
                'is_default' => true,
            ]);

            SchoolSchedule::query()->create([
                'school_profile_id' => $school->id,
                'branch_id' => null,
                'working_days' => [0, 1, 2, 3, 4], // Sun–Thu
                'opening_time' => '07:30:00',
                'closing_time' => '14:30:00',
                'arrival_time' => '07:45:00',
                'dismissal_time' => '14:15:00',
                'breaks' => [
                    ['name' => 'Morning Break', 'start' => '10:15', 'end' => '10:45'],
                ],
            ]);

            return $school;
        });
    }
}
