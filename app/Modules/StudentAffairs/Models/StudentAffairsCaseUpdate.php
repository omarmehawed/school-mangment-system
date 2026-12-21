<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $student_affairs_case_id
 * @property string|null $old_status
 * @property string|null $new_status
 * @property string $note
 * @property int|null $created_by
 */
class StudentAffairsCaseUpdate extends Model
{
    /** @var list<string> */
    protected $fillable = ['student_affairs_case_id', 'old_status', 'new_status', 'note', 'created_by'];

    /** @return BelongsTo<StudentAffairsCase, $this> */
    public function affairsCase(): BelongsTo
    {
        return $this->belongsTo(StudentAffairsCase::class, 'student_affairs_case_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
