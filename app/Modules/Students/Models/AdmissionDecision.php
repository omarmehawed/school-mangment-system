<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $admission_application_id
 * @property string $decision
 * @property Carbon $decision_date
 * @property int|null $reviewed_by
 * @property string|null $reason
 * @property string|null $notes
 */
class AdmissionDecision extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'admission_application_id',
        'decision',
        'decision_date',
        'reviewed_by',
        'reason',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'decision_date' => 'date',
        ];
    }

    /** @return BelongsTo<AdmissionApplication, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
