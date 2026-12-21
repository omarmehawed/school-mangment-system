<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name_en
 * @property string $name_ar
 * @property string $code
 * @property string|null $description
 * @property string $status
 */
class BehavioralIncidentCategory extends Model
{
    /** @var list<string> */
    protected $fillable = ['name_en', 'name_ar', 'code', 'description', 'status'];
}
