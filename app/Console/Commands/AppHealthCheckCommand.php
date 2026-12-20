<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Core\Contracts\HealthChecker;
use Illuminate\Console\Command;

class AppHealthCheckCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:health-check';

    /**
     * @var string
     */
    protected $description = 'Verify core backend infrastructure health (Laravel, PHP, MySQL, Redis, Queue, Storage, Mail, Horizon)';

    public function handle(HealthChecker $healthChecker): int
    {
        $this->newLine();
        $this->line('SCHOOL LMS - SYSTEM HEALTH CHECK');
        $this->newLine();

        $results = $healthChecker->run();

        foreach ($results as $result) {
            $label = str_pad($result->component, 26);
            $suffix = $result->details !== '' ? " ({$result->details})" : '';
            $this->line(sprintf('%s%s%s', $label, $result->status, $suffix));
        }

        $this->newLine();

        $healthy = $healthChecker->isHealthy($results);
        $this->line('Overall Status: '.($healthy ? 'HEALTHY' : 'UNHEALTHY'));

        return $healthy ? self::SUCCESS : self::FAILURE;
    }
}
