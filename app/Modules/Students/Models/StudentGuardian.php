<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_id
 * @property int $guardian_id
 * @property string $relationship_type
 * @property bool $is_primary_contact
 * @property bool $has_legal_custody
 * @property bool $can_receive_school_communications
 * @property Carbon|null $effective_from
 * @property Carbon|null $effective_to
 * @property string|null $notes
 */
class StudentGuardian extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'guardian_id',
        'relationship_type',
        'is_primary_contact',
        'is_emergency_contact',
        'can_pick_up',
        'can_view_academic',
        'can_view_financial',
        'has_legal_custody',
        'can_receive_school_communications',
        'lives_with_student',
        'effective_from',
        'effective_to',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_primary_contact' => 'boolean',
            'is_emergency_contact' => 'boolean',
            'can_pick_up' => 'boolean',
            'can_view_academic' => 'boolean',
            'can_view_financial' => 'boolean',
            'has_legal_custody' => 'boolean',
            'can_receive_school_communications' => 'boolean',
            'lives_with_student' => 'boolean',
            'effective_from' => 'date',
            'effective_to' => 'date',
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
