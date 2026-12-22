<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Academic\Enums\ClassroomType;
use App\Modules\Academic\Enums\CurriculumVersionStatus;
use App\Modules\Academic\Enums\OfferingType;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Enums\SubjectType;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\BranchGradeLevel;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\CurriculumLearningObjective;
use App\Modules\Academic\Models\CurriculumUnit;
use App\Modules\Academic\Models\CurriculumVersion;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectCategory;
use App\Modules\Academic\Models\SubjectOffering;
use App\Modules\Academic\Models\TeachingPlan;
use App\Modules\Academic\Models\TeachingPlanItem;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\EducationalSystem;
use App\Modules\Students\Models\AcademicYearOpenGrade;
use Illuminate\Database\Seeder;

final class DemoAcademicSeeder extends Seeder
{
    public function run(): void
    {
        $mainBranch = Branch::query()->where('code', 'MAIN')->firstOrFail();
        $eastBranch = Branch::query()->where('code', 'EAST')->firstOrFail();
        $currentYear = AcademicYear::query()->where('code', 'AY-2026-2027')->firstOrFail();

        // 1. Educational Stages
        $stages = [];
        foreach ([
            ['code' => 'PRIM', 'name_en' => 'Primary Stage', 'name_ar' => 'المرحلة الابتدائية', 'display_order' => 1, 'min_age' => 6, 'max_age' => 12, 'description' => 'Foundational literacy, numeracy, and sciences (Grades 1–6).'],
            ['code' => 'PREP', 'name_en' => 'Preparatory Stage', 'name_ar' => 'المرحلة الإعدادية', 'display_order' => 2, 'min_age' => 12, 'max_age' => 15, 'description' => 'Middle school academic progression (Grades 7–9).'],
            ['code' => 'SEC', 'name_en' => 'Secondary Stage', 'name_ar' => 'المرحلة الثانوية', 'display_order' => 3, 'min_age' => 15, 'max_age' => 18, 'description' => 'Upper secondary college-prep track (Grades 10–12).'],
        ] as $row) {
            $stages[$row['code']] = EducationalStage::query()->updateOrCreate(
                ['code' => $row['code']],
                [...$row, 'status' => RecordStatus::Active],
            );
        }

        // 2. Grade Levels
        $grades = [];
        foreach ([
            ['code' => 'G1', 'stage' => 'PRIM', 'name_en' => 'Grade 1', 'name_ar' => 'الصف الأول الابتدائي', 'display_order' => 1, 'min_age' => 6, 'max_age' => 7, 'default_capacity' => 24],
            ['code' => 'G4', 'stage' => 'PRIM', 'name_en' => 'Grade 4', 'name_ar' => 'الصف الرابع الابتدائي', 'display_order' => 4, 'min_age' => 9, 'max_age' => 10, 'default_capacity' => 26],
            ['code' => 'G6', 'stage' => 'PRIM', 'name_en' => 'Grade 6', 'name_ar' => 'الصف السادس الابتدائي', 'display_order' => 6, 'min_age' => 11, 'max_age' => 12, 'default_capacity' => 26],
            ['code' => 'G7', 'stage' => 'PREP', 'name_en' => 'Grade 7', 'name_ar' => 'الصف الأول الإعدادي', 'display_order' => 7, 'min_age' => 12, 'max_age' => 13, 'default_capacity' => 28],
            ['code' => 'G8', 'stage' => 'PREP', 'name_en' => 'Grade 8', 'name_ar' => 'الصف الثاني الإعدادي', 'display_order' => 8, 'min_age' => 13, 'max_age' => 14, 'default_capacity' => 28],
            ['code' => 'G10', 'stage' => 'SEC', 'name_en' => 'Grade 10', 'name_ar' => 'الصف الأول الثانوي', 'display_order' => 10, 'min_age' => 15, 'max_age' => 16, 'default_capacity' => 30],
        ] as $row) {
            $grades[$row['code']] = GradeLevel::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'educational_stage_id' => $stages[$row['stage']]->id,
                    'name_en' => $row['name_en'],
                    'name_ar' => $row['name_ar'],
                    'display_order' => $row['display_order'],
                    'min_age' => $row['min_age'],
                    'max_age' => $row['max_age'],
                    'default_capacity' => $row['default_capacity'],
                    'status' => RecordStatus::Active,
                ],
            );
        }

        // 3. Branch Grade Level Availability & Open Admission Grades
        $langSystem = EducationalSystem::query()->where('code', 'LANGUAGES')->first();
        foreach ($grades as $code => $grade) {
            if ($langSystem !== null && $grade->educational_system_id === null) {
                $grade->update(['educational_system_id' => $langSystem->id]);
            }
            AcademicYearOpenGrade::query()->updateOrCreate(
                ['academic_year_id' => $currentYear->id, 'grade_level_id' => $grade->id],
                [
                    'educational_system_id' => $langSystem?->id,
                    'is_open_for_admission' => $code !== 'G10', // G10 closed to showcase selective open grades
                    'capacity' => $grade->default_capacity * 2,
                ],
            );
            BranchGradeLevel::query()->updateOrCreate(
                ['branch_id' => $mainBranch->id, 'grade_level_id' => $grade->id],
                ['is_available' => true],
            );
            BranchGradeLevel::query()->updateOrCreate(
                ['branch_id' => $eastBranch->id, 'grade_level_id' => $grade->id],
                ['is_available' => in_array($code, ['G1', 'G4', 'G6', 'G7'], true)],
            );
        }

        // 4. Academic Departments
        $acadDepts = [];
        foreach ([
            ['code' => 'AD-LANG', 'name_en' => 'Languages Department', 'name_ar' => 'قسم اللغات', 'display_order' => 1],
            ['code' => 'AD-MATH', 'name_en' => 'Mathematics Department', 'name_ar' => 'قسم الرياضيات', 'display_order' => 2],
            ['code' => 'AD-SCI', 'name_en' => 'Sciences Department', 'name_ar' => 'قسم العلوم', 'display_order' => 3],
            ['code' => 'AD-HUM', 'name_en' => 'Humanities & Islamic Studies', 'name_ar' => 'قسم الدراسات الإنسانية والإسلامية', 'display_order' => 4],
            ['code' => 'AD-TECH', 'name_en' => 'Technology & Arts Department', 'name_ar' => 'قسم التكنولوجيا والفنون', 'display_order' => 5],
        ] as $row) {
            $acadDepts[$row['code']] = AcademicDepartment::query()->updateOrCreate(
                ['code' => $row['code']],
                [...$row, 'status' => RecordStatus::Active],
            );
        }

        // 5. Subject Categories
        $categories = [];
        foreach ([
            ['code' => 'CAT-LANG', 'name_en' => 'Languages', 'name_ar' => 'اللغات', 'display_order' => 1],
            ['code' => 'CAT-STEM', 'name_en' => 'STEM & Sciences', 'name_ar' => 'العلوم والرياضيات والتكنولوجيا', 'display_order' => 2],
            ['code' => 'CAT-HUM', 'name_en' => 'Humanities & Values', 'name_ar' => 'الدراسات الإنسانية والقيم', 'display_order' => 3],
            ['code' => 'CAT-ART', 'name_en' => 'Arts & Co-Curricular', 'name_ar' => 'الفنون والأنشطة', 'display_order' => 4],
        ] as $row) {
            $categories[$row['code']] = SubjectCategory::query()->updateOrCreate(
                ['code' => $row['code']],
                [...$row, 'status' => RecordStatus::Active],
            );
        }

        // 6. Subjects
        $subjects = [];
        foreach ([
            ['code' => 'ARB', 'name_en' => 'Arabic Language', 'name_ar' => 'اللغة العربية', 'cat' => 'CAT-LANG', 'dept' => 'AD-LANG', 'type' => SubjectType::Core, 'color' => '#059669', 'order' => 1],
            ['code' => 'ENG', 'name_en' => 'English Language', 'name_ar' => 'اللغة الإنجليزية', 'cat' => 'CAT-LANG', 'dept' => 'AD-LANG', 'type' => SubjectType::Core, 'color' => '#2563eb', 'order' => 2],
            ['code' => 'MATH', 'name_en' => 'Mathematics', 'name_ar' => 'الرياضيات', 'cat' => 'CAT-STEM', 'dept' => 'AD-MATH', 'type' => SubjectType::Core, 'color' => '#7c3aed', 'order' => 3],
            ['code' => 'SCI', 'name_en' => 'Integrated Science', 'name_ar' => 'العلوم المتكاملة', 'cat' => 'CAT-STEM', 'dept' => 'AD-SCI', 'type' => SubjectType::Core, 'color' => '#0891b2', 'order' => 4],
            ['code' => 'CS', 'name_en' => 'Computer Science & ICT', 'name_ar' => 'الحاسب الآلي وتكنولوجيا المعلومات', 'cat' => 'CAT-STEM', 'dept' => 'AD-TECH', 'type' => SubjectType::Practical, 'color' => '#4f46e5', 'order' => 5],
            ['code' => 'ISL', 'name_en' => 'Islamic Studies', 'name_ar' => 'التربية الإسلامية', 'cat' => 'CAT-HUM', 'dept' => 'AD-HUM', 'type' => SubjectType::Core, 'color' => '#0d9488', 'order' => 6],
            ['code' => 'SOC', 'name_en' => 'Social Studies & History', 'name_ar' => 'الدراسات الاجتماعية والتاريخ', 'cat' => 'CAT-HUM', 'dept' => 'AD-HUM', 'type' => SubjectType::Theoretical, 'color' => '#d97706', 'order' => 7],
            ['code' => 'ART', 'name_en' => 'Art & Design', 'name_ar' => 'التربية الفنية والتصميم', 'cat' => 'CAT-ART', 'dept' => 'AD-TECH', 'type' => SubjectType::CoCurricular, 'color' => '#db2777', 'order' => 8],
        ] as $row) {
            $subjects[$row['code']] = Subject::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name_en' => $row['name_en'],
                    'name_ar' => $row['name_ar'],
                    'subject_category_id' => $categories[$row['cat']]->id,
                    'academic_department_id' => $acadDepts[$row['dept']]->id,
                    'subject_type' => $row['type'],
                    'display_color' => $row['color'],
                    'display_order' => $row['order'],
                    'status' => RecordStatus::Active,
                ],
            );
        }

        // 7. Subject Offerings for active grades (G4, G7, G8, G10 on MAIN; G4, G7 on EAST)
        $offerings = [];
        $gradeSubjectMap = [
            'G4' => ['ARB', 'ENG', 'MATH', 'SCI', 'ISL', 'ART'],
            'G7' => ['ARB', 'ENG', 'MATH', 'SCI', 'CS', 'ISL', 'SOC'],
            'G8' => ['ARB', 'ENG', 'MATH', 'SCI', 'CS', 'SOC'],
            'G10' => ['ARB', 'ENG', 'MATH', 'SCI', 'CS'],
        ];

        foreach ($gradeSubjectMap as $gradeCode => $subjectCodes) {
            foreach ([$mainBranch, $eastBranch] as $branch) {
                if ($branch->code === 'EAST' && ! in_array($gradeCode, ['G4', 'G7'], true)) {
                    continue;
                }
                foreach ($subjectCodes as $idx => $subjCode) {
                    $key = "{$branch->code}:{$gradeCode}:{$subjCode}";
                    $offerings[$key] = SubjectOffering::query()->updateOrCreate(
                        [
                            'academic_year_id' => $currentYear->id,
                            'branch_id' => $branch->id,
                            'grade_level_id' => $grades[$gradeCode]->id,
                            'subject_id' => $subjects[$subjCode]->id,
                        ],
                        [
                            'offering_type' => $subjCode === 'ART' ? OfferingType::Elective : OfferingType::Required,
                            'display_order' => $idx + 1,
                            'status' => RecordStatus::Active,
                        ],
                    );
                }
            }
        }

        // 8. Curricula, Versions, Units, Learning Objectives & Teaching Plans
        $curriculaSpecs = [
            [
                'code' => 'CUR-G7-MATH',
                'stage' => 'PREP',
                'grade' => 'G7',
                'subject' => 'MATH',
                'name_en' => 'Grade 7 Mathematics Curriculum',
                'name_ar' => 'منهج الرياضيات — الصف الأول الإعدادي',
                'ref' => 'MOE-EG-2026 / Cambridge Lower Secondary',
                'units' => [
                    ['code' => 'U1', 'name_en' => 'Rational Numbers & Operations', 'name_ar' => 'الأعداد النسبية والعمليات عليها', 'duration' => '4 weeks', 'start' => '2026-09-06', 'end' => '2026-10-08', 'status' => 'completed', 'objectives' => [
                        ['en' => 'Represent and compare rational numbers on a number line', 'ar' => 'تمثيل ومقارنة الأعداد النسبية على خط الأعداد', 'indicator' => 'Quiz 1 >= 80%'],
                        ['en' => 'Apply arithmetic properties to simplify rational expressions', 'ar' => 'تطبيق خصائص العمليات لتبسيط التعبيرات النسبية', 'indicator' => 'Worksheet Mastery'],
                    ]],
                    ['code' => 'U2', 'name_en' => 'Algebraic Expressions & Linear Equations', 'name_ar' => 'التعبيرات الجبرية والمعادلات الخطية', 'duration' => '5 weeks', 'start' => '2026-10-11', 'end' => '2026-11-19', 'status' => 'in_progress', 'objectives' => [
                        ['en' => 'Factorize and simplify single-variable algebraic expressions', 'ar' => 'تحليل وتبسيط التعبيرات الجبرية ذات المتغير الواحد', 'indicator' => 'Midterm Section A'],
                        ['en' => 'Solve multi-step linear equations in real-world contexts', 'ar' => 'حل المعادلات الخطية متعددة الخطوات في تطبيقات حياتية', 'indicator' => 'Problem-Solving Rubric'],
                    ]],
                    ['code' => 'U3', 'name_en' => 'Geometry & Angle Relationships', 'name_ar' => 'الهندسة والعلاقات بين الزوايا', 'duration' => '4 weeks', 'start' => '2026-11-22', 'end' => '2026-12-24', 'status' => 'planned', 'objectives' => [
                        ['en' => 'Prove congruence of triangles using SSS, SAS, and ASA', 'ar' => 'إثبات تطابق المثلثات باستخدام الحالات الهندسية', 'indicator' => 'Geometric Proof Lab'],
                    ]],
                ],
            ],
            [
                'code' => 'CUR-G7-SCI',
                'stage' => 'PREP',
                'grade' => 'G7',
                'subject' => 'SCI',
                'name_en' => 'Grade 7 Integrated Science Curriculum',
                'name_ar' => 'منهج العلوم المتكاملة — الصف الأول الإعدادي',
                'ref' => 'NGSS / National STEM Framework',
                'units' => [
                    ['code' => 'U1', 'name_en' => 'Matter, Atoms & Molecular Structure', 'name_ar' => 'المادة والذرات والتركيب الجزيئي', 'duration' => '5 weeks', 'start' => '2026-09-06', 'end' => '2026-10-15', 'status' => 'completed', 'objectives' => [
                        ['en' => 'Model atomic structure and periodic table groupings', 'ar' => 'نمذجة التركيب الذري ومجموعات الجدول الدوري', 'indicator' => 'Lab Model Assessment'],
                    ]],
                    ['code' => 'U2', 'name_en' => 'Energy Forms & Thermal Transfer', 'name_ar' => 'صور الطاقة والانتقال الحراري', 'duration' => '5 weeks', 'start' => '2026-10-18', 'end' => '2026-11-26', 'status' => 'in_progress', 'objectives' => [
                        ['en' => 'Compare conduction, convection, and radiation in lab experiments', 'ar' => 'المقارنة بين التوصيل والحمل والإشعاع عملياً', 'indicator' => 'Lab Report Rubric'],
                    ]],
                ],
            ],
            [
                'code' => 'CUR-G4-ARB',
                'stage' => 'PRIM',
                'grade' => 'G4',
                'subject' => 'ARB',
                'name_en' => 'Grade 4 Arabic Language Curriculum',
                'name_ar' => 'منهج اللغة العربية — الصف الرابع الابتدائي',
                'ref' => 'MOE-EG-2026 Primary Framework',
                'units' => [
                    ['code' => 'U1', 'name_en' => 'Reading Comprehension & Heritage Stories', 'name_ar' => 'الفهم القرائي وقصص التراث', 'duration' => '4 weeks', 'start' => '2026-09-06', 'end' => '2026-10-08', 'status' => 'completed', 'objectives' => [
                        ['en' => 'Extract main ideas and moral lessons from literary texts', 'ar' => 'استخلاص الفكرة الرئيسة والدروس المستفادة من النصوص', 'indicator' => 'Oral Reading Assessment'],
                    ]],
                    ['code' => 'U2', 'name_en' => 'Nominal & Verbal Sentence Grammar', 'name_ar' => 'قواعد الجملة الاسمية والفعلية', 'duration' => '5 weeks', 'start' => '2026-10-11', 'end' => '2026-11-19', 'status' => 'in_progress', 'objectives' => [
                        ['en' => 'Construct grammatically accurate nominal and verbal sentences', 'ar' => 'تركيب جمل اسمية وفعلية سليمة نحوياً', 'indicator' => 'Grammar Evaluation'],
                    ]],
                ],
            ],
        ];

        foreach ($curriculaSpecs as $cSpec) {
            $curriculum = Curriculum::query()->updateOrCreate(
                ['code' => $cSpec['code']],
                [
                    'name_en' => $cSpec['name_en'],
                    'name_ar' => $cSpec['name_ar'],
                    'educational_stage_id' => $stages[$cSpec['stage']]->id,
                    'grade_level_id' => $grades[$cSpec['grade']]->id,
                    'subject_id' => $subjects[$cSpec['subject']]->id,
                    'education_system_reference' => $cSpec['ref'],
                    'status' => RecordStatus::Active,
                ],
            );

            $version = CurriculumVersion::query()->updateOrCreate(
                ['curriculum_id' => $curriculum->id, 'version_number' => 'v1.0'],
                [
                    'version_name' => '2026-2027 Active Edition',
                    'academic_year_id' => $currentYear->id,
                    'effective_from' => '2026-09-01',
                    'effective_to' => '2027-06-30',
                    'change_notes' => 'Initial aligned edition for Academic Year 2026-2027.',
                    'status' => CurriculumVersionStatus::Active,
                ],
            );

            $offeringKey = "MAIN:{$cSpec['grade']}:{$cSpec['subject']}";
            $teachingPlan = TeachingPlan::query()->updateOrCreate(
                [
                    'academic_year_id' => $currentYear->id,
                    'branch_id' => $mainBranch->id,
                    'grade_level_id' => $grades[$cSpec['grade']]->id,
                    'subject_offering_id' => $offerings[$offeringKey]->id,
                ],
                [
                    'curriculum_version_id' => $version->id,
                    'title' => "{$cSpec['name_en']} — Term 1 Pacing Plan",
                    'description' => 'Weekly pacing schedule aligned with Term 1 instructional weeks.',
                    'status' => 'active',
                ],
            );

            foreach ($cSpec['units'] as $idx => $uSpec) {
                $unit = CurriculumUnit::query()->updateOrCreate(
                    ['curriculum_version_id' => $version->id, 'code' => $uSpec['code']],
                    [
                        'name_en' => $uSpec['name_en'],
                        'name_ar' => $uSpec['name_ar'],
                        'sequence_number' => $idx + 1,
                        'estimated_duration' => $uSpec['duration'],
                        'status' => RecordStatus::Active,
                    ],
                );

                foreach ($uSpec['objectives'] as $oIdx => $obj) {
                    CurriculumLearningObjective::query()->updateOrCreate(
                        ['curriculum_unit_id' => $unit->id, 'sequence_number' => $oIdx + 1],
                        [
                            'name_en' => $obj['en'],
                            'name_ar' => $obj['ar'],
                            'assessment_indicator' => $obj['indicator'],
                            'status' => RecordStatus::Active,
                        ],
                    );
                }

                TeachingPlanItem::query()->updateOrCreate(
                    ['teaching_plan_id' => $teachingPlan->id, 'curriculum_unit_id' => $unit->id],
                    [
                        'planned_start_date' => $uSpec['start'],
                        'planned_end_date' => $uSpec['end'],
                        'sequence_number' => $idx + 1,
                        'status' => $uSpec['status'],
                    ],
                );
            }
        }

        // 9. School Classes (6 on MAIN + 2 on EAST)
        foreach ([
            ['branch' => $mainBranch, 'grade' => 'G4', 'code' => 'G4-A', 'section' => 'A', 'name_en' => 'Grade 4 - Section A', 'name_ar' => 'الصف الرابع — فصل أ', 'capacity' => 26],
            ['branch' => $mainBranch, 'grade' => 'G4', 'code' => 'G4-B', 'section' => 'B', 'name_en' => 'Grade 4 - Section B', 'name_ar' => 'الصف الرابع — فصل ب', 'capacity' => 26],
            ['branch' => $mainBranch, 'grade' => 'G7', 'code' => 'G7-A', 'section' => 'A', 'name_en' => 'Grade 7 - Section A', 'name_ar' => 'الصف الأول الإعدادي — فصل أ', 'capacity' => 28],
            ['branch' => $mainBranch, 'grade' => 'G7', 'code' => 'G7-B', 'section' => 'B', 'name_en' => 'Grade 7 - Section B', 'name_ar' => 'الصف الأول الإعدادي — فصل ب', 'capacity' => 28],
            ['branch' => $mainBranch, 'grade' => 'G8', 'code' => 'G8-A', 'section' => 'A', 'name_en' => 'Grade 8 - Section A', 'name_ar' => 'الصف الثاني الإعدادي — فصل أ', 'capacity' => 28],
            ['branch' => $mainBranch, 'grade' => 'G10', 'code' => 'G10-A', 'section' => 'A', 'name_en' => 'Grade 10 - Section A', 'name_ar' => 'الصف الأول الثانوي — فصل أ', 'capacity' => 30],
            ['branch' => $eastBranch, 'grade' => 'G4', 'code' => 'G4-E1', 'section' => 'E1', 'name_en' => 'Grade 4 - East 1', 'name_ar' => 'الصف الرابع — فرع الشرق 1', 'capacity' => 24],
            ['branch' => $eastBranch, 'grade' => 'G7', 'code' => 'G7-E1', 'section' => 'E1', 'name_en' => 'Grade 7 - East 1', 'name_ar' => 'الصف الأول الإعدادي — فرع الشرق 1', 'capacity' => 26],
        ] as $cls) {
            SchoolClass::query()->updateOrCreate(
                [
                    'academic_year_id' => $currentYear->id,
                    'branch_id' => $cls['branch']->id,
                    'code' => $cls['code'],
                ],
                [
                    'grade_level_id' => $grades[$cls['grade']]->id,
                    'name_en' => $cls['name_en'],
                    'name_ar' => $cls['name_ar'],
                    'section_name' => $cls['section'],
                    'capacity' => $cls['capacity'],
                    'status' => RecordStatus::Active,
                ],
            );
        }

        // 10. Physical Classrooms (9 on MAIN + 3 on EAST)
        foreach ([
            ['branch' => $mainBranch, 'code' => 'M-101', 'name' => 'Room 101 (Primary Wing)', 'building' => 'Building A', 'floor' => '1st Floor', 'room_number' => '101', 'type' => ClassroomType::Standard, 'capacity' => 28, 'facilities' => ['smart_board', 'projector', 'ac']],
            ['branch' => $mainBranch, 'code' => 'M-102', 'name' => 'Room 102 (Primary Wing)', 'building' => 'Building A', 'floor' => '1st Floor', 'room_number' => '102', 'type' => ClassroomType::Standard, 'capacity' => 28, 'facilities' => ['smart_board', 'ac']],
            ['branch' => $mainBranch, 'code' => 'M-201', 'name' => 'Room 201 (Prep Wing)', 'building' => 'Building A', 'floor' => '2nd Floor', 'room_number' => '201', 'type' => ClassroomType::Standard, 'capacity' => 30, 'facilities' => ['smart_board', 'projector', 'ac']],
            ['branch' => $mainBranch, 'code' => 'M-202', 'name' => 'Room 202 (Prep Wing)', 'building' => 'Building A', 'floor' => '2nd Floor', 'room_number' => '202', 'type' => ClassroomType::Standard, 'capacity' => 30, 'facilities' => ['smart_board', 'projector', 'ac']],
            ['branch' => $mainBranch, 'code' => 'M-203', 'name' => 'Room 203 (Prep Wing)', 'building' => 'Building A', 'floor' => '2nd Floor', 'room_number' => '203', 'type' => ClassroomType::Standard, 'capacity' => 30, 'facilities' => ['smart_board', 'ac']],
            ['branch' => $mainBranch, 'code' => 'M-301', 'name' => 'Room 301 (Secondary Wing)', 'building' => 'Building B', 'floor' => '3rd Floor', 'room_number' => '301', 'type' => ClassroomType::Standard, 'capacity' => 32, 'facilities' => ['smart_board', 'projector', 'ac']],
            ['branch' => $mainBranch, 'code' => 'M-SCI1', 'name' => 'Science Lab 1', 'building' => 'Building B', 'floor' => '2nd Floor', 'room_number' => 'LAB-S1', 'type' => ClassroomType::ScienceLab, 'capacity' => 30, 'facilities' => ['lab_benches', 'microscopes', 'fume_hood', 'ac']],
            ['branch' => $mainBranch, 'code' => 'M-CS1', 'name' => 'Computer Lab 1', 'building' => 'Building B', 'floor' => '1st Floor', 'room_number' => 'LAB-C1', 'type' => ClassroomType::ComputerLab, 'capacity' => 30, 'facilities' => ['computers', 'projector', 'high_speed_lan', 'ac']],
            ['branch' => $mainBranch, 'code' => 'M-ART1', 'name' => 'Art & Design Studio', 'building' => 'Building C', 'floor' => 'Ground Floor', 'room_number' => 'ART-01', 'type' => ClassroomType::ArtRoom, 'capacity' => 28, 'facilities' => ['easels', 'sink', 'natural_light']],
            ['branch' => $eastBranch, 'code' => 'E-101', 'name' => 'East Room 101', 'building' => 'East Wing', 'floor' => '1st Floor', 'room_number' => 'E101', 'type' => ClassroomType::Standard, 'capacity' => 26, 'facilities' => ['smart_board', 'ac']],
            ['branch' => $eastBranch, 'code' => 'E-102', 'name' => 'East Room 102', 'building' => 'East Wing', 'floor' => '1st Floor', 'room_number' => 'E102', 'type' => ClassroomType::Standard, 'capacity' => 28, 'facilities' => ['smart_board', 'projector', 'ac']],
            ['branch' => $eastBranch, 'code' => 'E-LAB1', 'name' => 'East STEM & ICT Lab', 'building' => 'East Wing', 'floor' => '1st Floor', 'room_number' => 'ELAB1', 'type' => ClassroomType::ComputerLab, 'capacity' => 28, 'facilities' => ['computers', 'projector', 'lab_benches', 'ac']],
        ] as $rm) {
            Classroom::query()->updateOrCreate(
                ['branch_id' => $rm['branch']->id, 'code' => $rm['code']],
                [
                    'name' => $rm['name'],
                    'building' => $rm['building'],
                    'floor' => $rm['floor'],
                    'room_number' => $rm['room_number'],
                    'room_type' => $rm['type'],
                    'capacity' => $rm['capacity'],
                    'facilities' => $rm['facilities'],
                    'status' => RecordStatus::Active,
                ],
            );
        }
    }
}
