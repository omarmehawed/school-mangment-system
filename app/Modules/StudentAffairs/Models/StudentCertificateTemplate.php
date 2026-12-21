<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $certificate_type_id
 * @property string $name_en
 * @property string $name_ar
 * @property string $body_en
 * @property string $body_ar
 * @property int $version
 * @property bool $is_active
 */
class StudentCertificateTemplate extends Model
{
    /** @var list<string> */
    protected $fillable = ['certificate_type_id', 'name_en', 'name_ar', 'body_en', 'body_ar', 'version', 'is_active'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['version' => 'integer', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<StudentCertificateType, $this> */
    public function certificateType(): BelongsTo
    {
        return $this->belongsTo(StudentCertificateType::class, 'certificate_type_id');
    }
}
