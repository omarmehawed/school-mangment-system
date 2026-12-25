<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Attendance\Enums\EarlyDepartureStatus;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Step 1 & 2 of the 3-step Early Departure workflow (request -> approval -> actual exit).
 *
 * @property int $id
 * @property int $branch_id
 * @property int $student_id
 * @property int|null $school_class_id
 * @property Carbon $request_date
 * @property int $requested_by
 * @property Carbon $requested_at
 * @property string $reason
 * @property string $expected_exit_time
 * @property EarlyDepartureStatus $status
 * @property int|null $decided_by
 * @property Carbon|null $decided_at
 * @property string|null $decision_note
 */
class EarlyDepartureRequest extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'student_id',
        'school_class_id',
        'request_date',
        'requested_by',
        'requested_at',
        'reason',
        'expected_exit_time',
        'status',
        'decided_by',
        'decided_at',
        'decision_note',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'requested_at' => 'datetime',
            'status' => EarlyDepartureStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return BelongsTo<User, $this> */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /** @return HasOne<EarlyDepartureExit, $this> */
    public function exitRecord(): HasOne
    {
        return $this->hasOne(EarlyDepartureExit::class);
    }
}
