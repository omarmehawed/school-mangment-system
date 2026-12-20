<?php

declare(strict_types=1);

namespace App\Modules\Auth\Contracts;

use App\Models\User;

interface BranchContext
{
    /**
     * Return the active branch ID for the current request, or null for school-wide context.
     * Concrete Branch entity binding is introduced in Phase 05.
     */
    public function activeBranchId(): ?int;

    /**
     * Attempt to set the active branch context for a user.
     * Throws AuthorizationException if the user is not authorized for that branch.
     */
    public function setActiveBranchId(?int $branchId, User $user): void;

    /**
     * Whether multi-branch scoping is enabled for this school installation.
     */
    public function isMultiBranchEnabled(): bool;
}
