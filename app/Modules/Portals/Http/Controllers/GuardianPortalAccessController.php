<?php

declare(strict_types=1);

namespace App\Modules\Portals\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Portals\Services\PortalAccessService;
use App\Modules\Students\Models\StudentGuardian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class GuardianPortalAccessController extends Controller
{
    public function __construct(
        private readonly PortalAccessService $accessService,
    ) {}

    public function setBlock(Request $request, StudentGuardian $studentGuardian): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'blocked' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->accessService->setGuardianPortalBlock(
            studentGuardian: $studentGuardian,
            blocked: (bool) $validated['blocked'],
            reason: isset($validated['reason']) ? (string) $validated['reason'] : null,
            actor: $actor,
        );

        return back()->with('success', (bool) $validated['blocked']
            ? 'Guardian portal access blocked for this student.'
            : 'Guardian portal access restored for this student.');
    }
}
