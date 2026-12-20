<?php

declare(strict_types=1);

use App\Shared\Enums\Locale;

test('locale enum returns expected direction and labels', function (): void {
    expect(Locale::En->value)->toBe('en')
        ->and(Locale::En->direction())->toBe('ltr')
        ->and(Locale::En->isRtl())->toBeFalse()
        ->and(Locale::En->label())->toBe('English');

    expect(Locale::Ar->value)->toBe('ar')
        ->and(Locale::Ar->direction())->toBe('rtl')
        ->and(Locale::Ar->isRtl())->toBeTrue()
        ->and(Locale::Ar->label())->toBe('العربية');
});
