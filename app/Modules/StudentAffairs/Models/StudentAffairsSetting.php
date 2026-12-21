<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Singleton school-level Student Affairs settings.
 *
 * @property int $id
 * @property int $singleton_key
 * @property bool $summons_approval_required
 * @property bool $guardian_reschedule_allowed
 * @property bool $guardian_can_submit_requests
 * @property int $default_appointment_duration_minutes
 * @property int $overdue_grace_hours
 * @property int $repeated_no_show_threshold
 * @property bool $restricted_incident_default
 * @property string $document_language_policy
 */
class StudentAffairsSetting extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'singleton_key',
        'summons_approval_required',
        'guardian_reschedule_allowed',
        'guardian_can_submit_requests',
        'default_appointment_duration_minutes',
        'overdue_grace_hours',
        'repeated_no_show_threshold',
        'restricted_incident_default',
        'document_language_policy',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'summons_approval_required' => 'boolean',
            'guardian_reschedule_allowed' => 'boolean',
            'guardian_can_submit_requests' => 'boolean',
            'default_appointment_duration_minutes' => 'integer',
            'overdue_grace_hours' => 'integer',
            'repeated_no_show_threshold' => 'integer',
            'restricted_incident_default' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate(['singleton_key' => 1]);
    }
}
