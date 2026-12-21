<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Models\User;
use App\Modules\Staff\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $staff_profile_id
 * @property string $qualification_name
 * @property string $qualification_type
 * @property string $institution_name
 * @property string|null $field_of_study
 * @property string|null $country
 * @property Carbon|null $start_date
 * @property Carbon|null $graduation_date
 * @property string|null $grade_or_result
 * @property VerificationStatus $verification_status
 * @property int|null $verified_by
 * @property Carbon|null $verified_at
 * @property string|null $notes
 * @property Carbon|null $archived_at
 */
class EmployeeQualification extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'staff_profile_id',
        'qualification_name',
        'qualification_type',
        'institution_name',
        'field_of_study',
        'country',
        'start_date',
        'graduation_date',
        'grade_or_result',
        'verification_status',
        'verified_by',
        'verified_at',
        'notes',
        'archived_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'graduation_date' => 'date',
            'verification_status' => VerificationStatus::class,
            'verified_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
