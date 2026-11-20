<?php

namespace App\Services;

use App\Enums\JobStatus;
use App\Models\Job;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JobPublicationService
{
    public function validationErrors(Job $job): array
    {
        $errors = [];

        foreach ([
            'company_id' => 'company',
            'title' => 'title',
            'description' => 'description',
            'responsibilities' => 'responsibilities',
            'requirements' => 'requirements',
            'location' => 'location',
            'job_category_id' => 'job category',
            'employment_type_id' => 'employment type',
        ] as $field => $label) {
            if (blank($job->{$field})) {
                $errors[$field] = ["The {$label} field is required to publish this job."];
            }
        }

        if ($job->application_deadline === null) {
            $errors['application_deadline'] = ['An application deadline is required to publish this job.'];
        } elseif ($job->application_deadline->lt(today())) {
            $errors['application_deadline'] = ['The application deadline must be today or in the future.'];
        }

        return $errors;
    }

    public function assertPublishable(Job $job): void
    {
        $errors = $this->validationErrors($job);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    public function recordCreation(Job $job, ?int $userId = null): void
    {
        $this->recordHistory($job, null, $job->status, $userId, 'Job created.');
    }

    public function publish(Job $job, ?int $userId = null, string $note = 'Job published.'): Job
    {
        $this->assertPublishable($job);

        return $this->transition($job, JobStatus::Published, [
            'published_at' => now(),
            'scheduled_at' => null,
            'closed_at' => null,
        ], $userId, $note);
    }

    public function unpublish(Job $job, ?int $userId = null, string $note = 'Job moved to draft.'): Job
    {
        return $this->transition($job, JobStatus::Draft, [
            'published_at' => null,
            'scheduled_at' => null,
            'closed_at' => null,
        ], $userId, $note);
    }

    public function schedule(Job $job, CarbonInterface|string $scheduledAt, ?int $userId = null): Job
    {
        $this->assertPublishable($job);

        $date = $scheduledAt instanceof CarbonInterface ? $scheduledAt : Carbon::parse($scheduledAt);

        return $this->transition($job, JobStatus::Scheduled, [
            'scheduled_at' => $date,
            'published_at' => null,
            'closed_at' => null,
        ], $userId, 'Job scheduled for '.$date->format('Y-m-d H:i').'.');
    }

    public function close(Job $job, ?int $userId = null, string $note = 'Job closed.'): Job
    {
        return $this->transition($job, JobStatus::Closed, [
            'closed_at' => now(),
            'scheduled_at' => null,
        ], $userId, $note);
    }

    private function transition(
        Job $job,
        JobStatus $to,
        array $attributes,
        ?int $userId,
        ?string $note
    ): Job {
        $from = $job->status;

        DB::transaction(function () use ($job, $from, $to, $attributes, $userId, $note) {
            $job->update([
                ...$attributes,
                'status' => $to,
                'updated_by' => $userId,
            ]);

            if ($from !== $to) {
                $this->recordHistory($job, $from, $to, $userId, $note);
            }
        });

        return $job;
    }

    private function recordHistory(
        Job $job,
        ?JobStatus $from,
        JobStatus $to,
        ?int $userId,
        ?string $note
    ): void {
        $job->statusHistories()->create([
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'note' => $note,
            'changed_by' => $userId,
        ]);
    }
}
