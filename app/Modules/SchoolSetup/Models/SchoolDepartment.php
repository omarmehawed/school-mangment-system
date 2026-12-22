<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_profile_id
 * @property int|null $branch_id
 * @property string $name_en
 * @property string $name_ar
 * @property string $code
 * @property string|null $description_en
 * @property string|null $description_ar
 * @property int|null $head_user_id
 * @property string $status
 * @property bool $is_academic_affairs
 */
class SchoolDepartment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'school_profile_id',
        'branch_id',
        'name_en',
        'name_ar',
        'code',
        'description_en',
        'description_ar',
        'head_user_id',
        'status',
        'is_academic_affairs',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_academic_affairs' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function head(): BelongsTo
    {
        return $this->belongsTo(User::class, 'head_user_id');
    }
}
