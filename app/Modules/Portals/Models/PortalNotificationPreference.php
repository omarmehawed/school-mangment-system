<?php

declare(strict_types=1);

namespace App\Modules\Portals\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property bool $digest_enabled
 * @property bool $attendance_alerts
 * @property bool $homework_alerts
 * @property bool $exam_alerts
 * @property bool $result_alerts
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PortalNotificationPreference extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'digest_enabled',
        'attendance_alerts',
        'homework_alerts',
        'exam_alerts',
        'result_alerts',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'digest_enabled' => 'boolean',
            'attendance_alerts' => 'boolean',
            'homework_alerts' => 'boolean',
            'exam_alerts' => 'boolean',
            'result_alerts' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
