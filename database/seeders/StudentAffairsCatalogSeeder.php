<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\StudentAffairs\Models\BehavioralIncidentCategory;
use App\Modules\StudentAffairs\Models\DisciplinaryActionType;
use App\Modules\StudentAffairs\Models\StudentAffairsCaseType;
use App\Modules\StudentAffairs\Models\StudentCertificateTemplate;
use App\Modules\StudentAffairs\Models\StudentCertificateType;
use App\Modules\StudentAffairs\Models\StudentRequestType;
use Illuminate\Database\Seeder;

/**
 * Idempotent baseline catalog seeder for Student Affairs lookup types & certificate templates.
 * Does NOT seed any fake students, cases, incidents, summons, or certificates.
 */
final class StudentAffairsCatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['code' => 'ACADEMIC_FOLLOWUP', 'name_en' => 'Academic Follow-Up', 'name_ar' => 'متابعة أكاديمية'],
            ['code' => 'BEHAVIORAL_CASE', 'name_en' => 'Behavioral Follow-Up', 'name_ar' => 'متابعة سلوكية'],
            ['code' => 'SOCIAL_COUNSELING', 'name_en' => 'Social Counseling', 'name_ar' => 'إرشاد اجتماعي'],
            ['code' => 'ADMIN_CASE', 'name_en' => 'Administrative Case', 'name_ar' => 'حالة إدارية'],
        ] as $row) {
            StudentAffairsCaseType::query()->updateOrCreate(['code' => $row['code']], [...$row, 'status' => 'active']);
        }

        foreach ([
            ['code' => 'CLASSROOM_MISCONDUCT', 'name_en' => 'Classroom Misconduct', 'name_ar' => 'مخالفة داخل الفصل'],
            ['code' => 'DISRUPTIVE_BEHAVIOR', 'name_en' => 'Disruptive Behavior', 'name_ar' => 'سلوك معرقل للدرس'],
            ['code' => 'BULLYING_REPORT', 'name_en' => 'Bullying Report', 'name_ar' => 'بلاغ تنمّر'],
            ['code' => 'PROPERTY_DAMAGE', 'name_en' => 'Property Damage', 'name_ar' => 'إتلاف ممتلكات المدرسة'],
            ['code' => 'STUDENT_CONFLICT', 'name_en' => 'Conflict Between Students', 'name_ar' => 'شجار بين الطلاب'],
            ['code' => 'SAFETY_VIOLATION', 'name_en' => 'Safety Rule Violation', 'name_ar' => 'مخالفة قواعد السلامة'],
        ] as $row) {
            BehavioralIncidentCategory::query()->updateOrCreate(['code' => $row['code']], [...$row, 'status' => 'active']);
        }

        foreach ([
            ['code' => 'VERBAL_WARNING', 'name_en' => 'Verbal Warning', 'name_ar' => 'تنبيه شفهي'],
            ['code' => 'WRITTEN_WARNING', 'name_en' => 'Written Warning', 'name_ar' => 'إنذار خطي'],
            ['code' => 'PARENT_CONFERENCE', 'name_en' => 'Mandatory Parent Meeting', 'name_ar' => 'اجتماع مع ولي الأمر'],
            ['code' => 'IMPROVEMENT_PLAN', 'name_en' => 'Behavioral Improvement Plan', 'name_ar' => 'خطة تحسين سلوكي'],
            ['code' => 'FORMAL_ADMIN', 'name_en' => 'Formal Administrative Action', 'name_ar' => 'إجراء إداري رسمي'],
        ] as $row) {
            DisciplinaryActionType::query()->updateOrCreate(['code' => $row['code']], [...$row, 'status' => 'active']);
        }

        foreach ([
            ['code' => 'ENROLLMENT_CERT', 'name_en' => 'Enrollment Certificate Request', 'name_ar' => 'طلب إثبات قيد'],
            ['code' => 'DATA_CORRECTION', 'name_en' => 'Student Data Correction', 'name_ar' => 'طلب تصحيح بيانات طالب'],
            ['code' => 'DOCUMENT_COPY', 'name_en' => 'Document Copy Request', 'name_ar' => 'طلب صورة مستند'],
            ['code' => 'TRANSFER_CERT', 'name_en' => 'Transfer Certificate Request', 'name_ar' => 'طلب شهادة تحويل'],
            ['code' => 'SCHOOL_LETTER', 'name_en' => 'Official School Letter', 'name_ar' => 'طلب خطاب رسمي من المدرسة'],
            ['code' => 'WITHDRAWAL_REQ', 'name_en' => 'Student Withdrawal Request', 'name_ar' => 'طلب انسحاب طالب'],
        ] as $row) {
            StudentRequestType::query()->updateOrCreate(['code' => $row['code']], [...$row, 'status' => 'active']);
        }

        foreach ([
            [
                'code' => 'ENROLLMENT_CERTIFICATE',
                'name_en' => 'Enrollment Certificate',
                'name_ar' => 'شهادة إثبات قيد',
                'body_en' => 'This is to certify that {student_name} (Student No: {student_number}) is officially enrolled at {school_name} — {branch} for Academic Year {academic_year} in {grade_level} ({class_name}). Issued on {issue_date}.',
                'body_ar' => 'تشهد {school_name} — {branch} بأن الطالب/ة {student_name} (الرقم الطلابي: {student_number}) مقيد/ة رسمياً للعام الدراسي {academic_year} في {grade_level} ({class_name}). صدرت بتاريخ {issue_date}.',
            ],
            [
                'code' => 'GOOD_CONDUCT',
                'name_en' => 'Good Conduct Certificate',
                'name_ar' => 'شهادة حسن سير وسلوك',
                'body_en' => '{school_name} certifies that {student_name} ({student_number}) demonstrated good conduct during Academic Year {academic_year}.',
                'body_ar' => 'تشهد {school_name} بأن الطالب/ة {student_name} ({student_number}) حسن/ة السير والسلوك خلال العام الدراسي {academic_year}.',
            ],
            [
                'code' => 'TRANSFER_CERTIFICATE',
                'name_en' => 'Transfer Certificate',
                'name_ar' => 'شهادة تحويل',
                'body_en' => '{school_name} confirms the transfer clearance of {student_name} ({student_number}) from {grade_level} ({academic_year}).',
                'body_ar' => 'تفيد {school_name} بإتمام إجراءات تحويل الطالب/ة {student_name} ({student_number}) من {grade_level} ({academic_year}).',
            ],
            [
                'code' => 'WITHDRAWAL_CERTIFICATE',
                'name_en' => 'Withdrawal Certificate',
                'name_ar' => 'شهادة انسحاب وإخلاء طرف',
                'body_en' => '{school_name} confirms that {student_name} ({student_number}) completed withdrawal procedures for {academic_year}.',
                'body_ar' => 'تفيد {school_name} بإتمام إجراءات انسحاب وإخلاء طرف الطالب/ة {student_name} ({student_number}) للعام الدراسي {academic_year}.',
            ],
        ] as $row) {
            $type = StudentCertificateType::query()->updateOrCreate(
                ['code' => $row['code']],
                ['name_en' => $row['name_en'], 'name_ar' => $row['name_ar'], 'status' => 'active'],
            );

            StudentCertificateTemplate::query()->updateOrCreate(
                ['certificate_type_id' => $type->id, 'version' => 1],
                [
                    'name_en' => $row['name_en'].' v1',
                    'name_ar' => $row['name_ar'].' إصدار 1',
                    'body_en' => $row['body_en'],
                    'body_ar' => $row['body_ar'],
                    'is_active' => true,
                ],
            );
        }
    }
}
