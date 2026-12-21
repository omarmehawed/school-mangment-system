<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Models;

use App\Modules\Timetable\Enums\AvailabilityPolicy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $singleton_key
 * @property AvailabilityPolicy $default_availability_policy
 * @property string $classroom_capacity_policy
 * @property int $capacity_threshold_percent
 * @property int $max_periods_per_day_default
 * @property int $max_periods_per_week_default
 * @property int $max_consecutive_periods_default
 * @property int $min_break_minutes_between_blocks
 * @property int $min_branch_travel_minutes
 * @property bool $require_specialization_match
 * @property bool $allow_incomplete_publish_with_override
 * @property bool $require_approval_before_publish
 */
class TimetableSetting extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'singleton_key',
        'default_availability_policy',
        'classroom_capacity_policy',
        'capacity_threshold_percent',
        'max_periods_per_day_default',
        'max_periods_per_week_default',
        'max_consecutive_periods_default',
        'min_break_minutes_between_blocks',
        'min_branch_travel_minutes',
        'require_specialization_match',
        'allow_incomplete_publish_with_override',
        'require_approval_before_publish',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'default_availability_policy' => AvailabilityPolicy::class,
            'capacity_threshold_percent' => 'integer',
            'max_periods_per_day_default' => 'integer',
            'max_periods_per_week_default' => 'integer',
            'max_consecutive_periods_default' => 'integer',
            'min_break_minutes_between_blocks' => 'integer',
            'min_branch_travel_minutes' => 'integer',
            'require_specialization_match' => 'boolean',
            'allow_incomplete_publish_with_override' => 'boolean',
            'require_approval_before_publish' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate(
            ['singleton_key' => 1],
            [
                'default_availability_policy' => AvailabilityPolicy::BranchHoursAvailable,
                'classroom_capacity_policy' => 'active_enrollment',
                'capacity_threshold_percent' => 100,
                'max_periods_per_day_default' => 6,
                'max_periods_per_week_default' => 24,
                'max_consecutive_periods_default' => 3,
                'min_break_minutes_between_blocks' => 0,
                'min_branch_travel_minutes' => 30,
                'require_specialization_match' => false,
                'allow_incomplete_publish_with_override' => false,
                'require_approval_before_publish' => false,
            ],
        );
    }
}
