<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Models\User;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $consent_form_id
 * @property int $student_id
 * @property int|null $guardian_id
 * @property int|null $user_id
 * @property string $decision
 * @property string|null $notes
 * @property string|null $signature_path
 * @property Carbon|null $signed_at
 * @property string|null $signed_ip
 * @property string|null $signed_user_agent
 * @property string|null $verification_code
 * @property Carbon|null $reminded_at
 */
class ConsentFormResponse extends Model
{
    public const DECISION_PENDING = 'pending';

    public const DECISION_APPROVED = 'approved';

    public const DECISION_DECLINED = 'declined';

    public const DECISION_ACKNOWLEDGED = 'acknowledged';

    /** @var list<string> */
    protected $fillable = [
        'consent_form_id',
        'student_id',
        'guardian_id',
        'user_id',
        'decision',
        'notes',
        'signature_path',
        'signed_at',
        'signed_ip',
        'signed_user_agent',
        'verification_code',
        'reminded_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'signed_at' => 'datetime',
            'reminded_at' => 'datetime',
        ];
    }

    public function isSigned(): bool
    {
        return $this->signed_at !== null && $this->decision !== self::DECISION_PENDING;
    }

    /** @return BelongsTo<ConsentForm, $this> */
    public function form(): BelongsTo
    {
        return $this->belongsTo(ConsentForm::class, 'consent_form_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Guardian, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /** @return BelongsTo<User, $this> */
    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
