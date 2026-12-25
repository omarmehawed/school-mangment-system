<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models;

use App\Models\User;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Additional authorized pickup persons for a student (guardians with can_pick_up=true are implicitly authorized).
 *
 * @property int $id
 * @property int $student_id
 * @property string $full_name
 * @property string $relationship
 * @property string $phone
 * @property string|null $national_id
 * @property string|null $photo_path
 * @property bool $is_active
 * @property bool $is_verified
 * @property int|null $added_by
 */
class AuthorizedPickup extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'full_name',
        'relationship',
        'phone',
        'national_id',
        'photo_path',
        'is_active',
        'is_verified',
        'added_by',
    ];

    /** @var list<string> */
    protected $hidden = ['national_id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'national_id' => 'encrypted',
            'is_active' => 'boolean',
            'is_verified' => 'boolean',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }
}
