<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Modules\Learning\Models\Question;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class QuestionTag extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name',
        'slug',
    ];

    /** @return BelongsToMany<Question, $this> */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'question_tag_pivot', 'question_tag_id', 'question_id')
            ->withTimestamps();
    }
}
