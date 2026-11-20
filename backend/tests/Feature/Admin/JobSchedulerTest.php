<?php

namespace Tests\Feature\Admin;

use App\Enums\JobStatus;
use App\Models\EmploymentType;
use App\Models\Job;
use App\Models\JobCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobSchedulerTest extends TestCase
{
    use RefreshDatabase;

    private function completeJob(array $overrides = []): Job
    {
        $category = JobCategory::firstOrCreate(['slug' => 'engineering'], ['name' => 'Engineering', 'is_active' => true]);
        $type = EmploymentType::firstOrCreate(['slug' => 'full-time'], ['name' => 'Full-time', 'is_active' => true]);

        return Job::factory()->create(array_merge([
            'status' => JobStatus::Scheduled,
            'scheduled_at' => now()->subMinute(),
            'job_category_id' => $category->id,
            'employment_type_id' => $type->id,
            'application_deadline' => now()->addMonth()->toDateString(),
        ], $overrides));
    }

    public function test_scheduled_jobs_are_published_when_due(): void
    {
        $due = $this->completeJob();
        $future = $this->completeJob(['scheduled_at' => now()->addDay()]);

        $this->artisan('jobs:publish-scheduled')->assertSuccessful();

        $this->assertSame(JobStatus::Published, $due->refresh()->status);
        $this->assertNotNull($due->published_at);
        $this->assertSame(JobStatus::Scheduled, $future->refresh()->status);

        $this->assertDatabaseHas('job_status_histories', [
            'job_id' => $due->id,
            'from_status' => 'scheduled',
            'to_status' => 'published',
            'note' => 'Published automatically by scheduler.',
            'changed_by' => null,
        ]);
    }

    public function test_incomplete_scheduled_jobs_are_skipped(): void
    {
        $incomplete = $this->completeJob([
            'job_category_id' => null,
            'application_deadline' => null,
        ]);

        $this->artisan('jobs:publish-scheduled')->assertSuccessful();

        $this->assertSame(JobStatus::Scheduled, $incomplete->refresh()->status);
        $this->assertNull($incomplete->published_at);
    }

    public function test_expired_published_jobs_are_closed(): void
    {
        $expired = Job::factory()->published()->create([
            'application_deadline' => now()->subDay()->toDateString(),
        ]);
        $active = Job::factory()->published()->create([
            'application_deadline' => now()->addWeek()->toDateString(),
        ]);

        $this->artisan('jobs:close-expired')->assertSuccessful();

        $this->assertSame(JobStatus::Closed, $expired->refresh()->status);
        $this->assertNotNull($expired->closed_at);
        $this->assertSame(JobStatus::Published, $active->refresh()->status);

        $this->assertDatabaseHas('job_status_histories', [
            'job_id' => $expired->id,
            'from_status' => 'published',
            'to_status' => 'closed',
            'note' => 'Closed automatically after the application deadline.',
        ]);
    }
}
