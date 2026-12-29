<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models;

use App\Models\User;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Phase 9 (GA-1): Physical school gate entry/exit movement (strictly separate from lesson attendance).
 *
 * @property int $id
 * @property int $student_id
 * @property int $branch_id
 * @property int|null $device_id
 * @property string $direction
 * @property Carbon $occurred_at
 * @property Carbon $received_at
 * @property string $source
 * @property int|null $recorded_by
 * @property string|null $reason
 * @property string|null $idempotency_key
 */
class StudentGateMovement extends Model
{
    public const DIRECTION_IN = 'in';

    public const DIRECTION_OUT = 'out';

    public const SOURCE_DEVICE = 'device';

    public const SOURCE_MANUAL = 'manual';

    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'branch_id',
        'device_id',
        'direction',
        'occurred_at',
        'received_at',
        'source',
        'recorded_by',
        'reason',
        'idempotency_key',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<SchoolGateDevice, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(SchoolGateDevice::class, 'device_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
