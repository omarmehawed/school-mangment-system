<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name_ar
 * @property string $name_en
 * @property string $code
 * @property string|null $description
 * @property bool $requires_expiry_date
 * @property bool $is_sensitive
 * @property string $status
 */
class StudentDocumentType extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name_ar',
        'name_en',
        'code',
        'description',
        'requires_expiry_date',
        'is_sensitive',
        'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'requires_expiry_date' => 'boolean',
            'is_sensitive' => 'boolean',
        ];
    }

    /** @return HasMany<StudentDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class, 'document_type_id');
    }
}
