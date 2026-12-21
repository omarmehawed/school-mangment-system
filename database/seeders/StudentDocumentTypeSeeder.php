<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Students\Models\StudentDocumentType;
use Illuminate\Database\Seeder;

/**
 * Idempotent baseline seeder for configurable Student Document Types.
 * Does NOT seed any fake students, guardians, applications, or enrollments.
 */
final class StudentDocumentTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['code' => 'BIRTH_CERT', 'name_en' => 'Birth Certificate', 'name_ar' => 'شهادة الميلاد', 'requires_expiry_date' => false, 'is_sensitive' => true],
            ['code' => 'STUDENT_ID', 'name_en' => 'Student National ID / Passport', 'name_ar' => 'الهوية الوطنية / جواز سفر الطالب', 'requires_expiry_date' => true, 'is_sensitive' => true],
            ['code' => 'PREV_SCHOOL_CERT', 'name_en' => 'Previous School Certificate', 'name_ar' => 'شهادة المدرسة السابقة', 'requires_expiry_date' => false, 'is_sensitive' => false],
            ['code' => 'TRANSFER_CERT', 'name_en' => 'Transfer Certificate', 'name_ar' => 'شهادة التحويل', 'requires_expiry_date' => false, 'is_sensitive' => false],
            ['code' => 'STUDENT_PHOTO', 'name_en' => 'Personal Photograph', 'name_ar' => 'صورة شخصية', 'requires_expiry_date' => false, 'is_sensitive' => false],
            ['code' => 'VACCINATION', 'name_en' => 'Vaccination / Immunization Record', 'name_ar' => 'سجل التطعيمات', 'requires_expiry_date' => false, 'is_sensitive' => true],
        ];

        foreach ($types as $type) {
            StudentDocumentType::query()->updateOrCreate(
                ['code' => $type['code']],
                [
                    'name_en' => $type['name_en'],
                    'name_ar' => $type['name_ar'],
                    'requires_expiry_date' => $type['requires_expiry_date'],
                    'is_sensitive' => $type['is_sensitive'],
                    'status' => 'active',
                ],
            );
        }
    }
}
