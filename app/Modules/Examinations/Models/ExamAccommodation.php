<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Models\User;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_id
 * @property string|null $extra_time_multiplier
 * @property int|null $extra_time_minutes
 * @property string $reason
 * @property int|null $granted_by
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExamAccommodation extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'extra_time_multiplier',
        'extra_time_minutes',
        'reason',
        'granted_by',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'extra_time_multiplier' => 'decimal:2',
            'extra_time_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
