<?php

declare(strict_types=1);

namespace App\Modules\Finance\Support;

use App\Modules\SchoolSetup\Models\SchoolLocalizationSetting;
use Illuminate\Support\Facades\Schema;

final class FinanceCurrency
{
    public static function defaultCode(): string
    {
        if (Schema::hasTable('school_localization_settings')) {
            $configured = SchoolLocalizationSetting::query()->value('currency_code');
            if (is_string($configured) && trim($configured) !== '') {
                return strtoupper(trim($configured));
            }
        }

        return 'EGP';
    }
}
