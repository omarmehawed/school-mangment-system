<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name_en
 * @property string $name_ar
 * @property string $code
 * @property string|null $description
 * @property string $status
 */
class StudentCertificateType extends Model
{
    /** @var list<string> */
    protected $fillable = ['name_en', 'name_ar', 'code', 'description', 'status'];

    /** @return HasMany<StudentCertificateTemplate, $this> */
    public function templates(): HasMany
    {
        return $this->hasMany(StudentCertificateTemplate::class, 'certificate_type_id');
    }
}
