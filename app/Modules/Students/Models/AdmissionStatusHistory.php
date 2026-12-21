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
 * @property string|null $old_status
 * @property string $new_status
 * @property int|null $changed_by
 * @property string|null $change_reason
 * @property Carbon $changed_at
 */
class AdmissionStatusHistory extends Model
{
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'admission_application_id',
        'old_status',
        'new_status',
        'changed_by',
        'change_reason',
        'changed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'changed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<AdmissionApplication, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
