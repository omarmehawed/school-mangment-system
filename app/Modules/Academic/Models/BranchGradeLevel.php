<?php

declare(strict_types=1);

namespace App\Modules\Academic\Models;

use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $branch_id
 * @property int $grade_level_id
 * @property bool $is_available
 */
class BranchGradeLevel extends Model
{
    /** @var list<string> */
    protected $fillable = ['branch_id', 'grade_level_id', 'is_available'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_available' => 'boolean'];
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
}
