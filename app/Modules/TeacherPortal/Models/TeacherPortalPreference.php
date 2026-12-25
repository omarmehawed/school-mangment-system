<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Models;

use App\Models\User;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Per-user workspace preferences for the Teacher Portal.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $default_branch_id
 * @property string $calendar_view
 * @property bool $notification_digest
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class TeacherPortalPreference extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'default_branch_id',
        'calendar_view',
        'notification_digest',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'notification_digest' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function defaultBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'default_branch_id');
    }
}
