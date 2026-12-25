<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $exam_paper_id
 * @property int $exam_id
 * @property int $version_number
 * @property string $status
 * @property array<string, mixed>|null $sections_layout
 * @property bool $normalize_to_max_score
 * @property string $total_points
 * @property array<string, mixed>|null $frozen_snapshot
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExamPaperVersion extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'exam_paper_id',
        'exam_id',
        'version_number',
        'status',
        'sections_layout',
        'normalize_to_max_score',
        'total_points',
        'frozen_snapshot',
        'approved_by',
        'approved_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'sections_layout' => 'array',
            'normalize_to_max_score' => 'boolean',
            'total_points' => 'decimal:2',
            'frozen_snapshot' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ExamPaper, $this> */
    public function paper(): BelongsTo
    {
        return $this->belongsTo(ExamPaper::class, 'exam_paper_id');
    }

    /** @return BelongsTo<Exam, $this> */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
