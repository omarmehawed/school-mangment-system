<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $singleton_key
 * @property array<string, bool>|null $enabled_sections
 * @property string $terms_version
 * @property string|null $consent_data_collection_en
 * @property string|null $consent_data_collection_ar
 * @property string|null $consent_privacy_en
 * @property string|null $consent_privacy_ar
 * @property string|null $consent_school_rules_en
 * @property string|null $consent_school_rules_ar
 * @property string|null $consent_photos_en
 * @property string|null $consent_photos_ar
 * @property list<array<string, mixed>>|null $configured_documents
 * @property list<string>|null $second_language_options
 * @property list<string>|null $heard_about_options
 */
class AdmissionFormSetting extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'singleton_key',
        'enabled_sections',
        'terms_version',
        'consent_data_collection_en',
        'consent_data_collection_ar',
        'consent_privacy_en',
        'consent_privacy_ar',
        'consent_school_rules_en',
        'consent_school_rules_ar',
        'consent_photos_en',
        'consent_photos_ar',
        'configured_documents',
        'second_language_options',
        'heard_about_options',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enabled_sections' => 'array',
            'configured_documents' => 'array',
            'second_language_options' => 'array',
            'heard_about_options' => 'array',
        ];
    }

    public static function singleton(): self
    {
        /** @var self $setting */
        $setting = self::query()->firstOrCreate(
            ['singleton_key' => 1],
            [
                'enabled_sections' => self::defaultSections(),
                'terms_version' => '1.0',
                'consent_data_collection_en' => 'I consent to the school collecting and processing the student and family information provided in this application for admission and educational purposes.',
                'consent_data_collection_ar' => 'أوافق على قيام المدرسة بجمع ومعالجة بيانات الطالب والأسرة الواردة في هذا الطلب لأغراض القبول والتعليم.',
                'consent_privacy_en' => 'I agree to the school Terms & Conditions and Privacy Policy, including all data-protection provisions.',
                'consent_privacy_ar' => 'أوافق على الشروط والأحكام وسياسة الخصوصية الخاصة بالمدرسة، بما في ذلك أحكام حماية البيانات.',
                'consent_school_rules_en' => 'I agree to comply with the school rules, discipline policies, and applicable payment terms.',
                'consent_school_rules_ar' => 'أوافق على الالتزام بلوائح المدرسة وسياسات الانضباط وشروط السداد المعمول بها.',
                'consent_photos_en' => 'I consent to receiving photographs of my child and to the school using activity photographs in accordance with school policy.',
                'consent_photos_ar' => 'أوافق على استلام صور طفلي وعلى استخدام المدرسة لصور الأنشطة المدرسية وفقاً لسياسة المدرسة.',
                'configured_documents' => self::defaultDocuments(),
                'second_language_options' => ['French', 'German', 'Spanish', 'Italian'],
                'heard_about_options' => ['Advertisement', 'Parent Recommendation', 'Facebook', 'Instagram', 'Social Media', 'Other'],
            ],
        );

        return $setting;
    }

    /** @return array<string, bool> */
    public static function defaultSections(): array
    {
        return [
            'previous_school' => true,
            'siblings' => true,
            'health_inclusion' => true,
            'emergency_contact' => true,
            'bus_service' => true,
            'heard_about_us' => true,
            'documents' => true,
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function defaultDocuments(): array
    {
        return [
            [
                'code' => 'birth_certificate',
                'name_en' => 'Electronic Birth Certificate',
                'name_ar' => 'شهادة الميلاد المميكنة',
                'is_required' => true,
                'condition' => 'always',
                'separate_front_back' => false,
                'enabled' => true,
                'notes_en' => 'Official computer-generated birth certificate.',
                'notes_ar' => 'شهادة ميلاد كمبيوتر رسمية.',
            ],
            [
                'code' => 'student_photo',
                'name_en' => 'Recent Personal Photo (White Background)',
                'name_ar' => 'صورة شخصية حديثة (خلفية بيضاء)',
                'is_required' => true,
                'condition' => 'always',
                'separate_front_back' => false,
                'enabled' => true,
                'notes_en' => 'Recent clear portrait of the student on a white background.',
                'notes_ar' => 'صورة شخصية حديثة وواضحة للطالب بخلفية بيضاء.',
            ],
            [
                'code' => 'father_national_id',
                'name_en' => 'Father National ID Card (Front & Back)',
                'name_ar' => 'بطاقة الرقم القومي للأب (وجه وظهر)',
                'is_required' => true,
                'condition' => 'always',
                'separate_front_back' => true,
                'enabled' => true,
                'notes_en' => 'Upload front and back as separate files.',
                'notes_ar' => 'يرجى رفع الوجه والظهر في ملفين منفصلين.',
            ],
            [
                'code' => 'mother_national_id',
                'name_en' => 'Mother National ID Card (Front & Back)',
                'name_ar' => 'بطاقة الرقم القومي للأم (وجه وظهر)',
                'is_required' => true,
                'condition' => 'always',
                'separate_front_back' => true,
                'enabled' => true,
                'notes_en' => 'Upload front and back as separate files.',
                'notes_ar' => 'يرجى رفع الوجه والظهر في ملفين منفصلين.',
            ],
            [
                'code' => 'proof_of_residence',
                'name_en' => 'Proof of Residence (Utility Bill / Lease)',
                'name_ar' => 'إثبات محل الإقامة (إيصال مرافق أو عقد إيجار)',
                'is_required' => true,
                'condition' => 'always',
                'separate_front_back' => false,
                'enabled' => true,
                'notes_en' => 'Electricity bill, water bill, or rental contract matching the entered address.',
                'notes_ar' => 'إيصال كهرباء أو مياه أو عقد إيجار مطابق للعنوان المدخل.',
            ],
            [
                'code' => 'previous_school_certificate',
                'name_en' => 'Latest Certificate of Successful Completion',
                'name_ar' => 'أحدث بيان نجاح / شهادة انتقال',
                'is_required' => true,
                'condition' => 'transfer',
                'separate_front_back' => false,
                'enabled' => true,
                'notes_en' => 'Required for transfer students.',
                'notes_ar' => 'مطلوب للطلاب المحولين من مدرسة أخرى.',
            ],
            [
                'code' => 'vaccination_certificate',
                'name_en' => 'Vaccination / Medical Fitness Certificate',
                'name_ar' => 'شهادة التطعيمات / اللياقة الطبية',
                'is_required' => false,
                'condition' => 'kg_primary',
                'separate_front_back' => false,
                'enabled' => true,
                'notes_en' => 'Optional during initial application; may be required after preliminary acceptance for KG/Primary.',
                'notes_ar' => 'اختياري عند التقديم المبدئي وقد يُطلب بعد القبول المبدئي لرياض الأطفال والابتدائي.',
            ],
            [
                'code' => 'medical_inclusion_report',
                'name_en' => 'Medical & Psychological/Educational Assessment Report',
                'name_ar' => 'التقرير الطبي والتقييم النفسي والتربوي',
                'is_required' => true,
                'condition' => 'special_needs',
                'separate_front_back' => false,
                'enabled' => true,
                'notes_en' => 'Required only when special educational support or chronic condition is indicated.',
                'notes_ar' => 'مطلوب فقط عند تحديد الحاجة لدعم تعليمي خاص أو وجود حالة صحية.',
            ],
            [
                'code' => 'parent_death_certificate',
                'name_en' => 'Parent Death Certificate',
                'name_ar' => 'شهادة الوفاة (في حالة وفاة أحد الوالدين)',
                'is_required' => true,
                'condition' => 'deceased_parent',
                'separate_front_back' => false,
                'enabled' => true,
                'notes_en' => 'Required if either parent is marked deceased.',
                'notes_ar' => 'مطلوبة في حال الإشارة إلى وفاة الأب أو الأم.',
            ],
            [
                'code' => 'legal_guardianship_document',
                'name_en' => 'Legal Guardianship / Court Order / Power of Attorney',
                'name_ar' => 'قرار الوصاية القانونية / التوكيل الرسمي',
                'is_required' => true,
                'condition' => 'non_parent_guardian',
                'separate_front_back' => false,
                'enabled' => true,
                'notes_en' => 'Required when the applicant is a legal guardian other than a parent or grandparent.',
                'notes_ar' => 'مطلوب إذا كان مقدم الطلب وصياً قانونياً من غير الوالدين أو الأجداد.',
            ],
            [
                'code' => 'sibling_family_record',
                'name_en' => 'Sibling / Family Record Document',
                'name_ar' => 'مستند إثبات القرابة / قيد عائلي للأشقاء',
                'is_required' => false,
                'condition' => 'has_sibling',
                'separate_front_back' => false,
                'enabled' => true,
                'notes_en' => 'Optional supporting record when student has siblings at the school.',
                'notes_ar' => 'مستند داعم اختياري في حال وجود أشقاء بالمدرسة.',
            ],
            [
                'code' => 'application_fee_receipt',
                'name_en' => 'Application Form Fee Payment Receipt (Disabled)',
                'name_ar' => 'إيصال سداد رسوم استمارة التقديم (معطّل حالياً)',
                'is_required' => false,
                'condition' => 'always',
                'separate_front_back' => false,
                'enabled' => false,
                'notes_en' => 'Postponed until school fee policy is configured.',
                'notes_ar' => 'مؤجل لحين تحديد سياسة الرسوم لكل مدرسة.',
            ],
        ];
    }
}
