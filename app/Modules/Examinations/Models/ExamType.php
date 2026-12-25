<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Modules\SchoolSetup\Models\GradingComponent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $name_en
 * @property string $name_ar
 * @property bool $allows_online
 * @property bool $allows_paper
 * @property bool $needs_committees
 * @property bool $needs_invigilators
 * @property bool $retake_allowed
 * @property bool $auto_grading_allowed
 * @property int|null $grading_component_id
 * @property bool $separate_pass_mark
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExamType extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'code',
        'name_en',
        'name_ar',
        'allows_online',
        'allows_paper',
        'needs_committees',
        'needs_invigilators',
        'retake_allowed',
        'auto_grading_allowed',
        'grading_component_id',
        'separate_pass_mark',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'allows_online' => 'boolean',
            'allows_paper' => 'boolean',
            'needs_committees' => 'boolean',
            'needs_invigilators' => 'boolean',
            'retake_allowed' => 'boolean',
            'auto_grading_allowed' => 'boolean',
            'separate_pass_mark' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<GradingComponent, $this> */
    public function gradingComponent(): BelongsTo
    {
        return $this->belongsTo(GradingComponent::class);
    }

    /** @return HasMany<Exam, $this> */
    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }
}
