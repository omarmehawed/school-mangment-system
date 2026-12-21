<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Staff\Models\EmployeeDocumentType;
use App\Modules\Staff\Models\EmploymentType;
use App\Modules\Staff\Models\StaffCategory;
use Illuminate\Database\Seeder;

/**
 * Idempotent baseline lookup seeder for configurable Staff classifications and Document Types.
 * Does NOT seed any fake employees, teachers, or contracts.
 */
final class StaffClassificationSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['code' => 'TEACHING', 'name_en' => 'Teaching Staff', 'name_ar' => 'الهيئة التدريسية', 'display_order' => 1],
            ['code' => 'ADMIN', 'name_en' => 'Administrative Staff', 'name_ar' => 'الهيئة الإدارية', 'display_order' => 2],
            ['code' => 'MANAGEMENT', 'name_en' => 'School Management', 'name_ar' => 'إدارة المدرسة', 'display_order' => 3],
            ['code' => 'OPERATIONS', 'name_en' => 'Operations Staff', 'name_ar' => 'موظفو التشغيل', 'display_order' => 4],
            ['code' => 'SUPPORT', 'name_en' => 'Support Staff', 'name_ar' => 'موظفو الدعم', 'display_order' => 5],
            ['code' => 'MEDICAL', 'name_en' => 'Medical Staff', 'name_ar' => 'الطاقم الطبي', 'display_order' => 6],
        ];

        foreach ($categories as $cat) {
            StaffCategory::query()->updateOrCreate(
                ['code' => $cat['code']],
                [
                    'name_en' => $cat['name_en'],
                    'name_ar' => $cat['name_ar'],
                    'display_order' => $cat['display_order'],
                    'status' => 'active',
                ],
            );
        }

        $types = [
            ['code' => 'FULL_TIME', 'name_en' => 'Full Time', 'name_ar' => 'دوام كامل'],
            ['code' => 'PART_TIME', 'name_en' => 'Part Time', 'name_ar' => 'دوام جزئي'],
            ['code' => 'CONTRACT', 'name_en' => 'Contract Based', 'name_ar' => 'تعاقد'],
            ['code' => 'TEMPORARY', 'name_en' => 'Temporary', 'name_ar' => 'مؤقت'],
            ['code' => 'HOURLY', 'name_en' => 'Hourly', 'name_ar' => 'بالساعة'],
        ];

        foreach ($types as $type) {
            EmploymentType::query()->updateOrCreate(
                ['code' => $type['code']],
                [
                    'name_en' => $type['name_en'],
                    'name_ar' => $type['name_ar'],
                    'status' => 'active',
                ],
            );
        }

        $docTypes = [
            ['code' => 'NATIONAL_ID', 'name_en' => 'National ID / Passport', 'name_ar' => 'الهوية الوطنية / جواز السفر', 'requires_expiry_date' => true, 'is_sensitive' => true],
            ['code' => 'CONTRACT', 'name_en' => 'Employment Contract', 'name_ar' => 'عقد العمل', 'requires_expiry_date' => true, 'is_sensitive' => true],
            ['code' => 'QUALIFICATION', 'name_en' => 'Academic Qualification', 'name_ar' => 'المؤهل العلمي', 'requires_expiry_date' => false, 'is_sensitive' => false],
            ['code' => 'CERTIFICATION', 'name_en' => 'Professional Certificate', 'name_ar' => 'شهادة مهنية / تدريبية', 'requires_expiry_date' => true, 'is_sensitive' => false],
            ['code' => 'LICENSE', 'name_en' => 'Teaching License', 'name_ar' => 'رخصة التدريس', 'requires_expiry_date' => true, 'is_sensitive' => false],
            ['code' => 'MEDICAL', 'name_en' => 'Medical Fitness Report', 'name_ar' => 'التقرير الطبي', 'requires_expiry_date' => true, 'is_sensitive' => true],
        ];

        foreach ($docTypes as $doc) {
            EmployeeDocumentType::query()->updateOrCreate(
                ['code' => $doc['code']],
                [
                    'name_en' => $doc['name_en'],
                    'name_ar' => $doc['name_ar'],
                    'requires_expiry_date' => $doc['requires_expiry_date'],
                    'is_sensitive' => $doc['is_sensitive'],
                    'status' => 'active',
                ],
            );
        }
    }
}
