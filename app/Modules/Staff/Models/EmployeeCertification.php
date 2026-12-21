<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Modules\Staff\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $staff_profile_id
 * @property string $certificate_name
 * @property string $issuing_organization
 * @property string|null $certificate_number
 * @property Carbon|null $issue_date
 * @property Carbon|null $expiry_date
 * @property VerificationStatus $verification_status
 * @property string|null $description
 * @property int|null $related_document_id
 */
class EmployeeCertification extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'staff_profile_id',
        'certificate_name',
        'issuing_organization',
        'certificate_number',
        'issue_date',
        'expiry_date',
        'verification_status',
        'description',
        'related_document_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'expiry_date' => 'date',
            'verification_status' => VerificationStatus::class,
        ];
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
    }

    /** @return BelongsTo<StaffDocument, $this> */
    public function relatedDocument(): BelongsTo
    {
        return $this->belongsTo(StaffDocument::class, 'related_document_id');
    }
}
