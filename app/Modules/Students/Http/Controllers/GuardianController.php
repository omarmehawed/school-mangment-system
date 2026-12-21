<?php

declare(strict_types=1);

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Students\Models\Guardian;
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
                    $sub->where('first_name_en', 'like', "%{$search}%")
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
            'first_name_ar' => ['nullable', 'string', 'max:120', 'required_without:first_name_en'],
            'last_name_ar' => ['nullable', 'string', 'max:120'],
            'first_name_en' => ['nullable', 'string', 'max:120', 'required_without:first_name_ar'],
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

        Guardian::query()->create([
            ...$validated,
            'preferred_locale' => $validated['preferred_locale'] ?? 'ar',
        ]);

        return back()->with('success', __('Guardian created successfully.'));
    }

    public function update(Request $request, Guardian $guardian): RedirectResponse
    {
        $validated = $request->validate([
            'first_name_ar' => ['nullable', 'string', 'max:120', 'required_without:first_name_en'],
            'last_name_ar' => ['nullable', 'string', 'max:120'],
            'first_name_en' => ['nullable', 'string', 'max:120', 'required_without:first_name_ar'],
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

        $guardian->update($validated);

        return back()->with('success', __('Guardian updated successfully.'));
    }

    public function destroy(Guardian $guardian): RedirectResponse
    {
        $guardian->delete();

        return back()->with('success', __('Guardian archived successfully.'));
    }
}
