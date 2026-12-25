<?php

declare(strict_types=1);

namespace App\Modules\Results\Models;

use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Results\Enums\AcademicDocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name_en
 * @property string $name_ar
 * @property int|null $educational_stage_id
 * @property AcademicDocumentType $document_type
 * @property int $version
 * @property array<string, mixed> $layout_config
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ReportCardTemplate extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name_en',
        'name_ar',
        'educational_stage_id',
        'document_type',
        'version',
        'layout_config',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'document_type' => AcademicDocumentType::class,
            'version' => 'integer',
            'layout_config' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<EducationalStage, $this> */
    public function educationalStage(): BelongsTo
    {
        return $this->belongsTo(EducationalStage::class);
    }

    /** @return HasMany<IssuedAcademicDocument, $this> */
    public function issuedDocuments(): HasMany
    {
        return $this->hasMany(IssuedAcademicDocument::class, 'template_id');
    }
}
