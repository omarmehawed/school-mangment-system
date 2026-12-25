<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $invoice_id
 * @property int|null $charge_id
 * @property int|null $student_id
 * @property string $description
 * @property string|null $description_ar
 * @property int $quantity
 * @property string $unit_price
 * @property string $discount_amount
 * @property string $tax_amount
 * @property string $line_total
 * @property array<string, mixed>|null $snapshot
 * @property array<string, mixed>|null $tax_metadata
 * @property Carbon|null $created_at
 */
class InvoiceItem extends Model
{
    public const null UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'invoice_id',
        'charge_id',
        'student_id',
        'description',
        'description_ar',
        'quantity',
        'unit_price',
        'discount_amount',
        'tax_amount',
        'line_total',
        'snapshot',
        'tax_metadata',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'snapshot' => 'array',
            'tax_metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return BelongsTo<Charge, $this> */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
