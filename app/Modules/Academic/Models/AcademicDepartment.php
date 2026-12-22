<?php

declare(strict_types=1);

namespace App\Modules\Academic\Models;

use App\Models\User;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Staff\Models\TeacherProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $name_ar
 * @property string $name_en
 * @property string $code
 * @property string|null $description
 * @property int $display_order
 * @property RecordStatus $status
 */
class AcademicDepartment extends Model
{
    /** @var list<string> */
    protected $fillable = ['name_ar', 'name_en', 'code', 'description', 'display_order', 'status'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'status' => RecordStatus::class,
        ];
    }

    /**
     * Scope departments visible to the user (Department Heads only see their assigned departments).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isSchoolAdministrator() || $user->hasAnyRole(['Principal', 'Vice Principal', 'Academic Supervisor', 'Branch Manager'])) {
            return $query;
        }

        if ($user->hasRole('Department Head')) {
            return $query->whereHas('activeHead.teacherProfile.staffProfile', static fn ($q) => $q->where('user_id', $user->id));
        }

        return $query;
    }

    /** @return HasMany<Subject, $this> */
    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    /** @return HasMany<TeacherProfile, $this> */
    public function teachers(): HasMany
    {
        return $this->hasMany(TeacherProfile::class, 'academic_department_id');
    }

    /** @return HasMany<AcademicDepartmentHead, $this> */
    public function headAssignments(): HasMany
    {
        return $this->hasMany(AcademicDepartmentHead::class)->orderByDesc('started_at')->orderByDesc('id');
    }

    /** @return HasOne<AcademicDepartmentHead, $this> */
    public function activeHead(): HasOne
    {
        return $this->hasOne(AcademicDepartmentHead::class)->where('is_active', true);
    }

    /** @return HasMany<AcademicDepartmentResponsibility, $this> */
    public function responsibilities(): HasMany
    {
        return $this->hasMany(AcademicDepartmentResponsibility::class)->orderByDesc('id');
    }
}
