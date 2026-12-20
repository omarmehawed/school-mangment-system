<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Models;

use App\Modules\SchoolSetup\Enums\SchoolClassification;
use App\Modules\SchoolSetup\Enums\SchoolStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $singleton_key
 * @property string $name_en
 * @property string $name_ar
 * @property string|null $official_name
 * @property string|null $display_name
 * @property string $code
 * @property SchoolClassification $classification
 * @property string|null $educational_system
 * @property int|null $established_year
 * @property string|null $description_en
 * @property string|null $description_ar
 * @property list<string>|null $supported_stages
 * @property SchoolStatus $status
 * @property string|null $email
 * @property string|null $primary_phone
 * @property string|null $alternative_phone
 * @property string|null $whatsapp
 * @property string|null $address
 * @property string|null $city
 * @property string|null $governorate
 * @property string|null $country
 * @property string|null $postal_code
 * @property string|null $website
 * @property int $wizard_current_step
 * @property array<string, mixed>|null $wizard_draft
 * @property Carbon|null $setup_completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class SchoolProfile extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'singleton_key',
        'name_en',
        'name_ar',
        'official_name',
        'display_name',
        'code',
        'classification',
        'educational_system',
        'established_year',
        'description_en',
        'description_ar',
        'supported_stages',
        'status',
        'email',
        'primary_phone',
        'alternative_phone',
        'whatsapp',
        'address',
        'city',
        'governorate',
        'country',
        'postal_code',
        'website',
        'wizard_current_step',
        'wizard_draft',
        'setup_completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'classification' => SchoolClassification::class,
            'status' => SchoolStatus::class,
            'supported_stages' => 'array',
            'wizard_draft' => 'array',
            'established_year' => 'integer',
            'wizard_current_step' => 'integer',
            'setup_completed_at' => 'datetime',
        ];
    }

    /**
     * @return HasOne<SchoolBranding, $this>
     */
    public function branding(): HasOne
    {
        return $this->hasOne(SchoolBranding::class);
    }

    /**
     * @return HasOne<SchoolLocalizationSetting, $this>
     */
    public function localization(): HasOne
    {
        return $this->hasOne(SchoolLocalizationSetting::class);
    }

    /**
     * @return HasMany<Branch, $this>
     */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /**
     * @return HasMany<SchoolDepartment, $this>
     */
    public function departments(): HasMany
    {
        return $this->hasMany(SchoolDepartment::class);
    }

    /**
     * @return HasMany<AcademicYear, $this>
     */
    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class);
    }

    /**
     * @return HasMany<SchoolModuleSetting, $this>
     */
    public function moduleSettings(): HasMany
    {
        return $this->hasMany(SchoolModuleSetting::class);
    }
}
