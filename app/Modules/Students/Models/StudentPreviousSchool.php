<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_id
 * @property string $school_name
 * @property string|null $school_type
 * @property string|null $country
 * @property string|null $city
 * @property string|null $last_stage_name
 * @property string|null $last_grade_name
 * @property string|null $last_academic_year
 * @property Carbon|null $leaving_date
 * @property string|null $leaving_reason
 * @property string|null $previous_education_system
 * @property string|null $transfer_certificate_reference
 * @property string|null $notes
 */
class StudentPreviousSchool extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'school_name',
        'school_type',
        'country',
        'city',
        'last_stage_name',
        'last_grade_name',
        'last_academic_year',
        'leaving_date',
        'leaving_reason',
        'previous_education_system',
        'transfer_certificate_reference',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'leaving_date' => 'date',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
