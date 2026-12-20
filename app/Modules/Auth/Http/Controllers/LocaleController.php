<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Shared\Enums\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', Rule::in(['en', 'ar'])],
        ]);

        $locale = Locale::from((string) $validated['locale']);
        $request->session()->put('locale', $locale->value);

        $user = $request->user();
        if ($user !== null) {
            $user->forceFill(['preferred_locale' => $locale])->saveQuietly();
        }

        return back()->withCookie(cookie('locale', $locale->value, 60 * 24 * 365, null, null, null, false));
    }
}
