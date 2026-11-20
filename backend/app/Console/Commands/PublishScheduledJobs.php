<?php

namespace App\Console\Commands;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Services\JobPublicationService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class PublishScheduledJobs extends Command
{
    protected $signature = 'jobs:publish-scheduled';

    protected $description = 'Publish jobs whose scheduled time has arrived';

    public function handle(JobPublicationService $service): int
    {
        $published = 0;
        $skipped = 0;

        Job::query()
            ->where('status', JobStatus::Scheduled->value)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->each(function (Job $job) use ($service, &$published, &$skipped) {
                try {
                    $service->publish($job, null, 'Published automatically by scheduler.');
                    $published++;
                } catch (ValidationException $exception) {
                    $skipped++;
                    logger()->warning('Scheduled job could not be published.', [
                        'job_id' => $job->id,
                        'errors' => $exception->errors(),
                    ]);
                }
            });

        $this->info("Published {$published} scheduled job(s); skipped {$skipped}.");

        return self::SUCCESS;
    }
}
