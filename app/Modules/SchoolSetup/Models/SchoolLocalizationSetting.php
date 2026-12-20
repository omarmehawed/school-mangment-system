<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_profile_id
 * @property string $default_locale
 * @property list<string> $enabled_locales
 * @property string $timezone
 * @property string $date_format
 * @property string $time_format
 * @property int $week_start_day
 * @property string $number_format
 * @property string $decimal_separator
 * @property string $thousands_separator
 * @property string $currency_code
 * @property string|null $secondary_calendar
 */
class SchoolLocalizationSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'school_profile_id',
        'default_locale',
        'enabled_locales',
        'timezone',
        'date_format',
        'time_format',
        'week_start_day',
        'number_format',
        'decimal_separator',
        'thousands_separator',
        'currency_code',
        'secondary_calendar',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled_locales' => 'array',
            'week_start_day' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SchoolProfile, $this>
     */
    public function schoolProfile(): BelongsTo
    {
        return $this->belongsTo(SchoolProfile::class);
    }
}
