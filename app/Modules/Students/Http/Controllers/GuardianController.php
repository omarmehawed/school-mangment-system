<?php

declare(strict_types=1);

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Services\IdentityUniquenessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class GuardianController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $guardians = Guardian::query()
            ->withCount('students')
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where(static function ($sub) use ($search): void {
                    $sub->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('full_four_part_name', 'like', "%{$search}%")
                        ->orWhere('first_name_en', 'like', "%{$search}%")
                        ->orWhere('last_name_en', 'like', "%{$search}%")
                        ->orWhere('first_name_ar', 'like', "%{$search}%")
                        ->orWhere('last_name_ar', 'like', "%{$search}%")
                        ->orWhere('primary_phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('students/guardians', [
            'guardians' => $guardians,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'first_name_ar' => ['nullable', 'string', 'max:120'],
            'last_name_ar' => ['nullable', 'string', 'max:120'],
            'first_name_en' => ['nullable', 'string', 'max:120'],
            'last_name_en' => ['nullable', 'string', 'max:120'],
            'primary_phone' => ['required', 'string', 'max:40'],
            'secondary_phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:191'],
            'occupation' => ['nullable', 'string', 'max:150'],
            'workplace' => ['nullable', 'string', 'max:191'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'preferred_locale' => ['nullable', Rule::in(['ar', 'en'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $fn = trim((string) ($validated['first_name'] ?? $validated['first_name_en'] ?? $validated['first_name_ar'] ?? ''));
        $ln = trim((string) ($validated['last_name'] ?? $validated['last_name_en'] ?? $validated['last_name_ar'] ?? ''));
        if ($fn === '') {
            return back()->withErrors(['first_name' => __('First name is required.')]);
        }

        app(IdentityUniquenessService::class)->assertUniqueForGuardian(
            nationalId: null,
            email: $validated['email'] ?? null,
            phone: $validated['primary_phone'] ?? null,
        );

        Guardian::query()->create([
            ...$validated,
            'first_name' => $fn,
            'last_name' => $ln,
            'first_name_en' => $validated['first_name_en'] ?? $fn,
            'last_name_en' => $validated['last_name_en'] ?? $ln,
            'first_name_ar' => $validated['first_name_ar'] ?? $fn,
            'last_name_ar' => $validated['last_name_ar'] ?? $ln,
            'preferred_locale' => $validated['preferred_locale'] ?? 'ar',
        ]);

        return back()->with('success', __('Guardian created successfully.'));
    }

    public function update(Request $request, Guardian $guardian): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'first_name_ar' => ['nullable', 'string', 'max:120'],
            'last_name_ar' => ['nullable', 'string', 'max:120'],
            'first_name_en' => ['nullable', 'string', 'max:120'],
            'last_name_en' => ['nullable', 'string', 'max:120'],
            'primary_phone' => ['required', 'string', 'max:40'],
            'secondary_phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:191'],
            'occupation' => ['nullable', 'string', 'max:150'],
            'workplace' => ['nullable', 'string', 'max:191'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'preferred_locale' => ['nullable', Rule::in(['ar', 'en'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $fn = trim((string) ($validated['first_name'] ?? $validated['first_name_en'] ?? $validated['first_name_ar'] ?? $guardian->first_name ?? ''));
        $ln = trim((string) ($validated['last_name'] ?? $validated['last_name_en'] ?? $validated['last_name_ar'] ?? $guardian->last_name ?? ''));

        app(IdentityUniquenessService::class)->assertUniqueForGuardian(
            nationalId: null,
            email: $validated['email'] ?? null,
            phone: $validated['primary_phone'] ?? null,
            ignoreGuardianId: $guardian->id,
            ignoreUserId: $guardian->user_id,
        );

        $guardian->update([
            ...$validated,
            'first_name' => $fn,
            'last_name' => $ln,
            'first_name_en' => $validated['first_name_en'] ?? $fn,
            'last_name_en' => $validated['last_name_en'] ?? $ln,
            'first_name_ar' => $validated['first_name_ar'] ?? $fn,
            'last_name_ar' => $validated['last_name_ar'] ?? $ln,
        ]);

        return back()->with('success', __('Guardian updated successfully.'));
    }

    public function destroy(Guardian $guardian): RedirectResponse
    {
        $guardian->delete();

        return back()->with('success', __('Guardian archived successfully.'));
    }
}
