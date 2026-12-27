<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;


use App\Concerns\TracksActorAttribution;
use App\Models\User;
use App\Modules\Staff\Models\StaffProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffSalaryProfile extends Model
{
    use TracksActorAttribution;

    protected $table = 'staff_salary_profiles';

    /** @var list<string> */
    protected $fillable = [
        'staff_profile_id',
        'base_salary',
        'housing_allowance',
        'transport_allowance',
        'other_allowances',
        'social_insurance_deduction',
        'tax_deduction',
        'default_payment_method',
        'bank_name',
        'bank_account_number',
        'effective_from',
        'notes',
        'created_by',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'base_salary' => 'decimal:2',
            'housing_allowance' => 'decimal:2',
            'transport_allowance' => 'decimal:2',
            'other_allowances' => 'decimal:2',
            'social_insurance_deduction' => 'decimal:2',
            'tax_deduction' => 'decimal:2',
            'effective_from' => 'date',
        ];
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'staff_profile_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
