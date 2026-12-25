<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models;

use App\Models\User;
use App\Modules\Students\Models\Guardian;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Step 3 of the 3-step Early Departure workflow: actual verified physical exit.
 *
 * @property int $id
 * @property int $early_departure_request_id
 * @property Carbon $actual_exit_at
 * @property int|null $authorized_pickup_id
 * @property int|null $guardian_id
 * @property string $receiver_name
 * @property bool $id_verified
 * @property string|null $verification_note
 * @property bool $override_used
 * @property string|null $override_reason
 * @property int $released_by
 */
class EarlyDepartureExit extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'early_departure_request_id',
        'actual_exit_at',
        'authorized_pickup_id',
        'guardian_id',
        'receiver_name',
        'id_verified',
        'verification_note',
        'override_used',
        'override_reason',
        'released_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'actual_exit_at' => 'datetime',
            'id_verified' => 'boolean',
            'override_used' => 'boolean',
        ];
    }

    /** @return BelongsTo<EarlyDepartureRequest, $this> */
    public function request(): BelongsTo
    {
        return $this->belongsTo(EarlyDepartureRequest::class, 'early_departure_request_id');
    }

    /** @return BelongsTo<AuthorizedPickup, $this> */
    public function authorizedPickup(): BelongsTo
    {
        return $this->belongsTo(AuthorizedPickup::class);
    }

    /** @return BelongsTo<Guardian, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /** @return BelongsTo<User, $this> */
    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }
}
