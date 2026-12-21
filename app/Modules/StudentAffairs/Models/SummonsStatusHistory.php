<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only Parent Summons status transition history.
 *
 * @property int $id
 * @property int $parent_summons_id
 * @property string|null $old_status
 * @property string $new_status
 * @property int|null $changed_by
 * @property string|null $reason
 * @property Carbon $changed_at
 */
class SummonsStatusHistory extends Model
{
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['parent_summons_id', 'old_status', 'new_status', 'changed_by', 'reason', 'changed_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }

    /** @return BelongsTo<ParentSummons, $this> */
    public function summons(): BelongsTo
    {
        return $this->belongsTo(ParentSummons::class, 'parent_summons_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
