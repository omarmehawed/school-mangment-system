<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Models\User;
use App\Modules\Academic\Models\Subject;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Reusable teacher quiz template (strictly without student data).
 *
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property int|null $subject_id
 * @property int|null $branch_id
 * @property int|null $created_by
 * @property string $schema_version
 * @property array<string, mixed>|null $config
 * @property list<array<string, mixed>>|null $questions_snapshot
 * @property bool $is_shared
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class LmsQuizTemplate extends Model
{
    protected $table = 'lms_quiz_templates';

    /** @var list<string> */
    protected $fillable = [
        'title',
        'description',
        'subject_id',
        'branch_id',
        'created_by',
        'schema_version',
        'config',
        'questions_snapshot',
        'is_shared',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'config' => 'array',
            'questions_snapshot' => 'array',
            'is_shared' => 'boolean',
        ];
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
