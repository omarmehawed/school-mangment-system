<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_profile_id
 * @property string|null $main_logo_path
 * @property string|null $alt_logo_path
 * @property string|null $light_logo_path
 * @property string|null $dark_logo_path
 * @property string|null $favicon_path
 * @property string|null $login_logo_path
 * @property string $primary_color
 * @property string $secondary_color
 * @property string $accent_color
 * @property string $background_color
 * @property string $sidebar_color
 * @property string $header_color
 * @property string $font_en
 * @property string $font_ar
 */
class SchoolBranding extends Model
{
    protected $table = 'school_branding';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'school_profile_id',
        'main_logo_path',
        'alt_logo_path',
        'light_logo_path',
        'dark_logo_path',
        'favicon_path',
        'login_logo_path',
        'primary_color',
        'secondary_color',
        'accent_color',
        'background_color',
        'sidebar_color',
        'header_color',
        'font_en',
        'font_ar',
    ];

    /**
     * @return BelongsTo<SchoolProfile, $this>
     */
    public function schoolProfile(): BelongsTo
    {
        return $this->belongsTo(SchoolProfile::class);
    }
}
