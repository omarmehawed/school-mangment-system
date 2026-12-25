<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only reopen history for locked/approved attendance sessions.
 *
 * @property int $id
 * @property int $attendance_session_id
 * @property int $reopened_by
 * @property string $previous_status
 * @property string $reason
 * @property Carbon $reopened_at
 */
class AttendanceSessionReopen extends Model
{
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'attendance_session_id',
        'reopened_by',
        'previous_status',
        'reason',
        'reopened_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'reopened_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<AttendanceSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reopener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }
}
