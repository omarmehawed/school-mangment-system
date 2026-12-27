<?php

declare(strict_types=1);

namespace App\Modules\Academic\Models;


use App\Concerns\TracksActorAttribution;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Enums\SubjectType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name_ar
 * @property string $name_en
 * @property string $code
 * @property string|null $description
 * @property int|null $subject_category_id
 * @property int|null $academic_department_id
 * @property SubjectType $subject_type
 * @property string|null $display_color
 * @property int $display_order
 * @property RecordStatus $status
 */
class Subject extends Model
{
    use TracksActorAttribution;

    /** @var list<string> */
    protected $fillable = [
        'name_ar', 'name_en', 'code', 'description',
        'subject_category_id', 'academic_department_id',
        'subject_type', 'delivery_nature', 'display_color', 'display_order', 'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'subject_type' => SubjectType::class,
            'display_order' => 'integer',
            'status' => RecordStatus::class,
        ];
    }

    /** @return BelongsTo<SubjectCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(SubjectCategory::class, 'subject_category_id');
    }

    /** @return BelongsTo<AcademicDepartment, $this> */
    public function academicDepartment(): BelongsTo
    {
        return $this->belongsTo(AcademicDepartment::class, 'academic_department_id');
    }

    /** @return HasMany<SubjectOffering, $this> */
    public function offerings(): HasMany
    {
        return $this->hasMany(SubjectOffering::class);
    }

    /** @return HasMany<Curriculum, $this> */
    public function curricula(): HasMany
    {
        return $this->hasMany(Curriculum::class);
    }
}
