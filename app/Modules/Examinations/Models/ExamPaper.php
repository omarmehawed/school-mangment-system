<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_id
 * @property string|null $title
 * @property string|null $instructions
 * @property int $current_version_number
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExamPaper extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'exam_id',
        'title',
        'instructions',
        'current_version_number',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'current_version_number' => 'integer',
        ];
    }

    /** @return BelongsTo<Exam, $this> */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<ExamPaperVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(ExamPaperVersion::class);
    }
}
