<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Modules\Academic\Models\Classroom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_committee_id
 * @property int $classroom_id
 * @property int $exam_capacity
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExamCommitteeRoom extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'exam_committee_id',
        'classroom_id',
        'exam_capacity',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'exam_capacity' => 'integer',
        ];
    }

    /** @return BelongsTo<ExamCommittee, $this> */
    public function committee(): BelongsTo
    {
        return $this->belongsTo(ExamCommittee::class, 'exam_committee_id');
    }

    /** @return BelongsTo<Classroom, $this> */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }
}
