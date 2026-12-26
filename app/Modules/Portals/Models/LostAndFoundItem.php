<?php

declare(strict_types=1);

namespace App\Modules\Portals\Models;

use App\Models\User;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property string $title
 * @property string $description
 * @property string|null $image_path
 * @property Carbon $found_date
 * @property string $location_found
 * @property string $status
 * @property int|null $published_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class LostAndFoundItem extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_CLAIMED = 'claimed';

    public const STATUS_RETURNED = 'returned';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_ARCHIVED = 'archived';

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'title',
        'category',
        'description',
        'image_path',
        'found_date',
        'location_found',
        'internal_notes',
        'status',
        'published_by',
        'claimed_by_name',
        'claimed_by_contact',
        'returned_at',
        'returned_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'found_date' => 'date',
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
