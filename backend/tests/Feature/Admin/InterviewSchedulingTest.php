<?php

namespace Tests\Feature\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\JobStatus;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterviewSchedulingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->admin()->create();
        $this->admin->assignRole('Recruitment Admin');
    }

    public function test_manual_scheduling_rejects_an_overlapping_interviewer(): void
    {
        $first = $this->application();
        $second = $this->application();

        $this->schedule($first, '10:00')->assertCreated();

        $this->schedule($second, '10:15')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('interview_time');
    }

    private function schedule(Application $application, string $time): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/admin/interviews', [
            'application_id' => $application->id,
            'interview_date' => '2026-12-01',
            'interview_time' => $time,
            'duration_minutes' => 30,
            'type' => 'in_person',
            'interviewer_name' => 'Jane Doe',
            'interviewer_email' => 'jane@example.com',
            'location' => 'Office 1',
        ]);
    }

    private function application(): Application
    {
        $candidate = Candidate::factory()->create();
        $job = Job::factory()->create([
            'company_id' => Company::factory(),
            'status' => JobStatus::Published,
            'published_at' => now(),
        ]);

        return Application::create([
            'job_id' => $job->id,
            'candidate_id' => $candidate->id,
            'cv_snapshot_path' => 'cvs/test.pdf',
            'cv_original_name' => 'test.pdf',
            'status' => ApplicationStatus::Shortlisted,
            'status_updated_at' => now(),
        ]);
    }
}
