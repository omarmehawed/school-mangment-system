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
 * @property Carbon $scheduled_at
 * @property int|null $interviewer_user_id
 * @property string|null $location
 * @property string $result
 * @property string|null $notes
 */
class AdmissionInterview extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'admission_application_id',
        'scheduled_at',
        'interviewer_user_id',
        'location',
        'result',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<AdmissionApplication, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }

    /** @return BelongsTo<User, $this> */
    public function interviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'interviewer_user_id');
    }
}
