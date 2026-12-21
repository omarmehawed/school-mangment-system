<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Events;

use App\Models\User;
use App\Modules\Timetable\Models\TimetableVersion;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Internal domain event dispatched when a TimetableVersion is published.
 * Extension point for future Phase 16 Communication & Notifications integration.
 */
final class TimetableVersionPublished
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly TimetableVersion $version,
        public readonly User $publisher,
    ) {}
}
