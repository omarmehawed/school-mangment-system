<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $teacher_profile_id
 * @property string $degree
 * @property string $institution
 * @property int|null $graduation_year
 * @property string|null $grade_or_honors
 */
class TeacherQualification extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'teacher_profile_id',
        'degree',
        'institution',
        'graduation_year',
        'grade_or_honors',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'graduation_year' => 'integer',
        ];
    }

    /** @return BelongsTo<TeacherProfile, $this> */
    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class);
    }
}
