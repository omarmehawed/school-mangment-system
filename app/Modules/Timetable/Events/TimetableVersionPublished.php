<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Events;

use App\Modules\Timetable\Models\TimetableVersion;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class TimetableVersionPublished
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly TimetableVersion $version,
        public readonly int $actorId,
    ) {}
}
