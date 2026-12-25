<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models;

use App\Models\User;
use App\Modules\Attendance\Enums\HandoverStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $attendance_session_id
 * @property int $handed_over_by
 * @property int|null $received_by
 * @property string $target_role
 * @property Carbon $handed_over_at
 * @property Carbon|null $received_at
 * @property HandoverStatus $status
 * @property string|null $return_note
 */
class AttendanceHandover extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'attendance_session_id',
        'handed_over_by',
        'received_by',
        'target_role',
        'handed_over_at',
        'received_at',
        'status',
        'return_note',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'handed_over_at' => 'datetime',
            'received_at' => 'datetime',
            'status' => HandoverStatus::class,
        ];
    }

    /** @return BelongsTo<AttendanceSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }

    /** @return BelongsTo<User, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handed_over_by');
    }

    /** @return BelongsTo<User, $this> */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
