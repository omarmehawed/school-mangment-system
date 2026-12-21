<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Administrative withdrawal case with clearance checklist — delegates final status transition to Phase 08.
 *
 * @property int $id
 * @property string $case_number
 * @property int $student_id
 * @property int $student_enrollment_id
 * @property int|null $requested_by
 * @property Carbon $request_date
 * @property Carbon|null $effective_withdrawal_date
 * @property string $withdrawal_reason
 * @property string|null $destination_school
 * @property string $administrative_status
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property Carbon|null $completed_at
 * @property string|null $notes
 */
class StudentWithdrawalCase extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'case_number',
        'student_id',
        'student_enrollment_id',
        'requested_by',
        'request_date',
        'effective_withdrawal_date',
        'withdrawal_reason',
        'destination_school',
        'administrative_status',
        'approved_by',
        'approved_at',
        'completed_at',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'effective_withdrawal_date' => 'date',
            'approved_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<StudentEnrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /** @return HasMany<StudentWithdrawalClearanceItem, $this> */
    public function clearanceItems(): HasMany
    {
        return $this->hasMany(StudentWithdrawalClearanceItem::class, 'withdrawal_case_id');
    }
}
