<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Modules\Examinations\Enums\TimetableBehavior;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $branch_id
 * @property TimetableBehavior $default_timetable_behavior
 * @property bool $anonymous_grading_enabled
 * @property string $default_pass_mark_percent
 * @property bool $auto_normalize_paper_points
 * @property int $autosave_grace_seconds
 * @property bool $focus_loss_logging_enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExaminationSetting extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'default_timetable_behavior',
        'anonymous_grading_enabled',
        'default_pass_mark_percent',
        'auto_normalize_paper_points',
        'autosave_grace_seconds',
        'focus_loss_logging_enabled',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'default_timetable_behavior' => TimetableBehavior::class,
            'anonymous_grading_enabled' => 'boolean',
            'default_pass_mark_percent' => 'decimal:2',
            'auto_normalize_paper_points' => 'boolean',
            'autosave_grace_seconds' => 'integer',
            'focus_loss_logging_enabled' => 'boolean',
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
