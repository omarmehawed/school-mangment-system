<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Concerns\TracksActorAttribution;
use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\Subject;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $academic_year_id
 * @property int|null $academic_term_id
 * @property int $branch_id
 * @property int $grade_level_id
 * @property int $subject_id
 * @property Carbon $exam_date
 * @property string $start_time
 * @property string $end_time
 * @property string|null $room_or_committee
 * @property string|null $notes
 * @property string $status
 * @property int|null $created_by
 */
class ExamTimetableEntry extends Model
{
    use TracksActorAttribution;
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    /** @var list<string> */
    protected $fillable = [
        'academic_year_id',
        'academic_term_id',
        'branch_id',
        'grade_level_id',
        'subject_id',
        'exam_date',
        'start_time',
        'end_time',
        'room_or_committee',
        'room_ids',
        'notes',
        'status',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'room_ids' => 'array',
        ];
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<AcademicTerm, $this> */
    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<GradeLevel, $this> */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Serialize with timezone-aware ISO-8601 start_at and end_at for accurate client countdowns.
     *
     * @return array<string, mixed>
     */
    public function toTimelineItem(string $timezone, ?array $extra = null): array
    {
        $dateStr = $this->exam_date instanceof Carbon
            ? $this->exam_date->toDateString()
            : substr((string) $this->exam_date, 0, 10);

        $startTime = substr((string) $this->start_time, 0, 5);
        $endTime = substr((string) $this->end_time, 0, 5);

        $startAt = Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$startTime}", $timezone)->toIso8601String();
        $endAt = Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$endTime}", $timezone)->toIso8601String();

        return array_merge([
            'id' => $this->id,
            'academic_year_id' => $this->academic_year_id,
            'academic_term_id' => $this->academic_term_id,
            'branch_id' => $this->branch_id,
            'grade_level_id' => $this->grade_level_id,
            'room_ids' => is_array($this->room_ids) ? array_values(array_map('intval', $this->room_ids)) : [],
            'subject_id' => $this->subject_id,
            'exam_date' => $dateStr,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'start_at' => $startAt,
            'end_at' => $endAt,
            'room_or_committee' => $this->room_or_committee,
            'notes' => $this->notes,
            'status' => $this->status,
            'subject_name_en' => $this->subject?->name_en ?? '',
            'subject_name_ar' => $this->subject?->name_ar ?? ($this->subject?->name_en ?? ''),
            'grade_name_en' => $this->gradeLevel?->name_en ?? '',
            'grade_name_ar' => $this->gradeLevel?->name_ar ?? ($this->gradeLevel?->name_en ?? ''),
            'branch_name_en' => $this->branch?->name_en ?? '',
            'branch_name_ar' => $this->branch?->name_ar ?? ($this->branch?->name_en ?? ''),
            'term_name_en' => $this->academicTerm?->name_en,
            'term_name_ar' => $this->academicTerm?->name_ar,
            'year_name_en' => $this->academicYear?->name_en ?? '',
            'year_name_ar' => $this->academicYear?->name_ar ?? '',
        ], $extra ?? []);
    }
}
