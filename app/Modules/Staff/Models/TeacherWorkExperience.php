<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $teacher_profile_id
 * @property string $organization
 * @property string $role_title
 * @property Carbon $start_date
 * @property Carbon|null $end_date
 * @property string|null $notes
 */
class TeacherWorkExperience extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'teacher_profile_id',
        'organization',
        'role_title',
        'start_date',
        'end_date',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /** @return BelongsTo<TeacherProfile, $this> */
    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class);
    }
}
