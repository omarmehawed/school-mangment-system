<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Models\User;
use App\Modules\Staff\Enums\ContractStatus;
use App\Modules\Staff\Enums\ContractType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Contract metadata only — no salary, allowance, bank, or payroll fields.
 *
 * @property int $id
 * @property int $staff_profile_id
 * @property string $contract_number
 * @property ContractType $contract_type
 * @property Carbon $start_date
 * @property Carbon|null $end_date
 * @property ContractStatus $status
 * @property Carbon|null $probation_end_date
 * @property int|null $working_hours_per_week
 * @property string|null $terms_notes
 * @property string|null $document_path
 * @property int|null $renewal_of_contract_id
 * @property int|null $created_by
 */
class StaffContract extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'staff_profile_id',
        'employment_record_id',
        'contract_number',
        'contract_type',
        'start_date',
        'end_date',
        'renewal_date',
        'status',
        'probation_end_date',
        'working_hours_per_week',
        'terms_notes',
        'document_path',
        'contract_document_id',
        'renewal_of_contract_id',
        'created_by',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'contract_type' => ContractType::class,
            'status' => ContractStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'renewal_date' => 'date',
            'probation_end_date' => 'date',
            'working_hours_per_week' => 'integer',
        ];
    }

    /** @return BelongsTo<EmploymentRecord, $this> */
    public function employmentRecord(): BelongsTo
    {
        return $this->belongsTo(EmploymentRecord::class);
    }

    /** @return BelongsTo<StaffDocument, $this> */
    public function contractDocument(): BelongsTo
    {
        return $this->belongsTo(StaffDocument::class, 'contract_document_id');
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
    }

    /** @return BelongsTo<self, $this> */
    public function renewedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'renewal_of_contract_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
