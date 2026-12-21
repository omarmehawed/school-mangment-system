<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $teacher_profile_id
 * @property string $name
 * @property string $issuer
 * @property Carbon|null $issued_at
 * @property Carbon|null $expires_at
 * @property string|null $document_path
 */
class TeacherCertification extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'teacher_profile_id',
        'name',
        'issuer',
        'issued_at',
        'expires_at',
        'document_path',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    /** @return BelongsTo<TeacherProfile, $this> */
    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class);
    }
}
