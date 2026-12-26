<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only light activity log for online exam attempts (no camera/microphone telemetry).
 *
 * @property int $id
 * @property int $exam_attempt_id
 * @property string $event_type
 * @property array<string, mixed>|null $payload
 * @property int|null $actor_id
 * @property Carbon|null $created_at
 */
class ExamAttemptEvent extends Model
{
    public const UPDATED_AT = null;

    public const string EVENT_STARTED = 'started';

    public const string EVENT_AUTOSAVED = 'autosaved';

    public const string EVENT_DISCONNECTED = 'disconnected';

    public const string EVENT_RECONNECTED = 'reconnected';

    public const string EVENT_FOCUS_LOST = 'focus_lost';

    public const string EVENT_EXTENDED = 'extended';

    public const string EVENT_INVALIDATED = 'invalidated';

    public const string EVENT_REOPENED = 'reopened';

    public const string EVENT_SUBMITTED = 'submitted';

    public const string EVENT_AUTO_SUBMITTED = 'auto_submitted';

    public const string EVENT_FULLSCREEN_EXIT = 'fullscreen_exit';

    public const string EVENT_VISIBILITY_CHANGE = 'visibility_change';

    public const string EVENT_TAB_SWITCH = 'tab_switch';

    public const string EVENT_PAGE_BLUR = 'page_blur';

    public const string EVENT_COPY_ATTEMPT = 'copy_attempt';

    public const string EVENT_PASTE_ATTEMPT = 'paste_attempt';

    public const string EVENT_EXTERNAL_LINK_ATTEMPT = 'external_link_attempt';

    public const string EVENT_OFFLINE_SYNCED = 'offline_synced';

    public const string EVENT_WARNING_ISSUED = 'warning_issued';

    public const string EVENT_FLAGGED_FOR_REVIEW = 'flagged_for_review';

    /** @var list<string> */
    public const array MONITORING_VIOLATION_EVENTS = [
        self::EVENT_FULLSCREEN_EXIT,
        self::EVENT_VISIBILITY_CHANGE,
        self::EVENT_TAB_SWITCH,
        self::EVENT_PAGE_BLUR,
        self::EVENT_COPY_ATTEMPT,
        self::EVENT_PASTE_ATTEMPT,
        self::EVENT_EXTERNAL_LINK_ATTEMPT,
    ];

    /** @var list<string> */
    protected $fillable = [
        'exam_attempt_id',
        'event_type',
        'payload',
        'actor_id',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ExamAttempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
