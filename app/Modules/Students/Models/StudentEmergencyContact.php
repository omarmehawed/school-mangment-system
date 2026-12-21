<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $student_id
 * @property int|null $guardian_id
 * @property string $contact_name
 * @property string $relationship
 * @property string $primary_phone
 * @property string|null $secondary_phone
 * @property int $priority_order
 * @property string|null $notes
 * @property string $status
 */
class StudentEmergencyContact extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'guardian_id',
        'contact_name',
        'relationship',
        'primary_phone',
        'secondary_phone',
        'priority_order',
        'notes',
        'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'priority_order' => 'integer',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Guardian, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }
}
