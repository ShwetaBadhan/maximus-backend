<?php

namespace App\Console\Commands;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Services\JobPublicationService;
use Illuminate\Console\Command;

class CloseExpiredJobs extends Command
{
    protected $signature = 'jobs:close-expired';

    protected $description = 'Close published jobs whose application deadline has passed';

    public function handle(JobPublicationService $service): int
    {
        $closed = 0;

        Job::query()
            ->where('status', JobStatus::Published->value)
            ->whereNotNull('application_deadline')
            ->whereDate('application_deadline', '<', today())
            ->each(function (Job $job) use ($service, &$closed) {
                $service->close($job, null, 'Closed automatically after the application deadline.');
                $closed++;
            });

        $this->info("Closed {$closed} expired job(s).");

        return self::SUCCESS;
    }
}
