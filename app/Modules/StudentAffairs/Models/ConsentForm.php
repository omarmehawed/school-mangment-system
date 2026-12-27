<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Modules\Finance\Models\SchoolOtherFee;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Shared\Traits\TracksActorAttribution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $branch_id
 * @property int|null $academic_year_id
 * @property string $title_ar
 * @property string $title_en
 * @property string $body_ar
 * @property string $body_en
 * @property string $response_mode
 * @property string $target_scope
 * @property array<int, int>|null $target_ids
 * @property int|null $school_other_fee_id
 * @property Carbon|null $deadline_at
 * @property string $status
 * @property Carbon|null $published_at
 */
class ConsentForm extends Model
{
    use SoftDeletes;
    use TracksActorAttribution;

    public const MODE_APPROVE_OR_DECLINE = 'approve_or_decline';

    public const MODE_ACKNOWLEDGE_ONLY = 'acknowledge_only';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_CLOSED = 'closed';

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'academic_year_id',
        'title_ar',
        'title_en',
        'body_ar',
        'body_en',
        'response_mode',
        'target_scope',
        'target_ids',
        'school_other_fee_id',
        'deadline_at',
        'status',
        'published_at',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'target_ids' => 'array',
            'deadline_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<SchoolOtherFee, $this> */
    public function schoolOtherFee(): BelongsTo
    {
        return $this->belongsTo(SchoolOtherFee::class);
    }

    /** @return HasMany<ConsentFormResponse, $this> */
    public function responses(): HasMany
    {
        return $this->hasMany(ConsentFormResponse::class, 'consent_form_id');
    }
}
