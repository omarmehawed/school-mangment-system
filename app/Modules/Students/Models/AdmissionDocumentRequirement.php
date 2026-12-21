<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;

use App\Modules\Academic\Models\GradeLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $admission_period_id
 * @property int|null $grade_level_id
 * @property int $document_type_id
 * @property bool $is_required
 */
class AdmissionDocumentRequirement extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'admission_period_id',
        'grade_level_id',
        'document_type_id',
        'is_required',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
        ];
    }

    /** @return BelongsTo<AdmissionPeriod, $this> */
    public function admissionPeriod(): BelongsTo
    {
        return $this->belongsTo(AdmissionPeriod::class);
    }

    /** @return BelongsTo<GradeLevel, $this> */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /** @return BelongsTo<StudentDocumentType, $this> */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(StudentDocumentType::class, 'document_type_id');
    }
}
