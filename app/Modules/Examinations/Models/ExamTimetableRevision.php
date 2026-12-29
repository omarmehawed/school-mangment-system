<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only revision history for ExamTimetableEntry changes (Phase 6 / X-4).
 *
 * @property int $id
 * @property int $exam_timetable_entry_id
 * @property string $action
 * @property int|null $changed_by
 * @property string|null $reason
 * @property array<string, mixed>|null $before_snapshot
 * @property array<string, mixed>|null $after_snapshot
 */
class ExamTimetableRevision extends Model
{
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'exam_timetable_entry_id',
        'action',
        'changed_by',
        'reason',
        'before_snapshot',
        'after_snapshot',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'before_snapshot' => 'array',
            'after_snapshot' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ExamTimetableEntry, $this> */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(ExamTimetableEntry::class, 'exam_timetable_entry_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
