<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Auth\Enums\AuthEventType;
use App\Modules\Auth\Services\AuthenticationLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ForcePasswordChangeController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('auth/change-password');
    }

    public function update(Request $request, AuthenticationLogService $authLogs): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->forceFill([
            'password' => (string) $validated['password'],
            'password_changed_at' => now(),
            'must_change_password' => false,
        ])->save();

        $authLogs->record(
            eventType: AuthEventType::PasswordChanged,
            result: 'success',
            user: $user,
            request: $request,
        );

        return redirect()->route('dashboard')->with('success', __('Password updated successfully.'));
    }
}
