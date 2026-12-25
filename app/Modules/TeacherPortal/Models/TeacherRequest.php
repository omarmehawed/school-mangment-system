<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Models;

use App\Models\User;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\TeacherPortal\Enums\RequestPriority;
use App\Modules\TeacherPortal\Enums\TeacherRequestCategory;
use App\Modules\TeacherPortal\Enums\TeacherRequestStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Operational or administrative request submitted by a teacher.
 *
 * @property int $id
 * @property string $request_number
 * @property int $staff_profile_id
 * @property int|null $branch_id
 * @property TeacherRequestCategory $category
 * @property string $title
 * @property string $description
 * @property RequestPriority $priority
 * @property TeacherRequestStatus $status
 * @property int|null $assigned_to_user_id
 * @property Carbon $requested_date
 * @property string|null $decision_note
 * @property Carbon|null $decided_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, TeacherRequestAttachment> $attachments
 * @property-read Collection<int, TeacherRequestReview> $reviews
 */
class TeacherRequest extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'request_number',
        'staff_profile_id',
        'branch_id',
        'category',
        'title',
        'description',
        'priority',
        'status',
        'assigned_to_user_id',
        'requested_date',
        'decision_note',
        'decided_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'category' => TeacherRequestCategory::class,
            'priority' => RequestPriority::class,
            'status' => TeacherRequestStatus::class,
            'requested_date' => 'date',
            'decided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    /** @return HasMany<TeacherRequestAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(TeacherRequestAttachment::class);
    }

    /** @return HasMany<TeacherRequestReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(TeacherRequestReview::class);
    }
}
