<?php

namespace Tests\Feature\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\JobStatus;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\Interview;
use App\Models\Job;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class InterviewImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADERS = 'Candidate ID,Candidate Email,Job ID,Interview Date,Interview Time,Interview Type (Online / Offline),Interviewer Name,Interviewer Email,Meeting Link,Interview Location,Interview Notes';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->admin()->create();
        $this->admin->assignRole('Recruitment Admin');
    }

    public function test_admin_can_preview_and_commit_a_valid_interview_import(): void
    {
        [$candidate, $application] = $this->application();
        $job = $application->job;

        $preview = $this->preview([
            $this->row($candidate, $job, '2026-12-01', '10:00', 'Online', 'Jane Doe', 'jane@example.com', 'https://meet.example.com/abc'),
        ]);

        $preview->assertOk()
            ->assertJsonPath('data.summary.total', 1)
            ->assertJsonPath('data.summary.valid', 1)
            ->assertJsonPath('data.summary.ready_to_schedule', 1)
            ->assertJsonPath('data.rows.0.status', 'valid')
            ->assertJsonPath('data.rows.0.data.interview_type', 'Online')
            ->assertJsonPath('data.rows.0.resolved.type', 'video');

        $token = $preview->json('data.token');

        $commit = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/interviews/import/commit', ['token' => $token, 'notify' => true]);

        $commit->assertOk()
            ->assertJsonPath('data.scheduled', 1)
            ->assertJsonPath('data.failed', 0)
            ->assertJsonPath('data.skipped', 0)
            ->assertJsonPath('data.emails_sent', 1);

        $this->assertDatabaseHas('interviews', [
            'application_id' => $application->id,
            'interviewer_email' => 'jane@example.com',
            'type' => 'video',
            'status' => 'scheduled',
        ]);

        $interview = Interview::query()->firstOrFail();
        $this->assertStringStartsWith('INTV-', $interview->interview_id);
        $this->assertSame(ApplicationStatus::Interview, $application->fresh()->status);
    }

    public function test_online_interviews_require_a_meeting_link(): void
    {
        [$candidate, $application] = $this->application();

        $preview = $this->preview([
            $this->row($candidate, $application->job, '2026-12-01', '10:00', 'Online', 'Jane Doe', 'jane@example.com', ''),
        ]);

        $preview->assertOk()
            ->assertJsonPath('data.summary.invalid', 1)
            ->assertJsonPath('data.summary.ready_to_schedule', 0)
            ->assertJsonPath('data.rows.0.status', 'invalid');

        $this->assertStringContainsStringIgnoringCase('meeting link', $preview->json('data.rows.0.errors.0'));
    }

    public function test_conflicting_interviews_with_the_same_interviewer_are_flagged(): void
    {
        [$firstCandidate, $firstApplication] = $this->application();
        [$secondCandidate, $secondApplication] = $this->application();

        $preview = $this->preview([
            $this->row($firstCandidate, $firstApplication->job, '2026-12-01', '10:00', 'Offline', 'Jane Doe', 'jane@example.com', '', 'Office 1'),
            $this->row($secondCandidate, $secondApplication->job, '2026-12-01', '10:15', 'Offline', 'Jane Doe', 'jane@example.com', '', 'Office 2'),
        ]);

        $preview->assertOk()
            ->assertJsonPath('data.summary.total', 2)
            ->assertJsonPath('data.summary.valid', 1)
            ->assertJsonPath('data.summary.conflicts', 1)
            ->assertJsonPath('data.rows.1.status', 'conflict');
    }

    private function preview(array $rows): \Illuminate\Testing\TestResponse
    {
        $content = self::HEADERS."\n".implode("\n", $rows);
        $file = UploadedFile::fake()->createWithContent('interviews.csv', $content);

        return $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/interviews/import/preview', ['file' => $file]);
    }

    private function row(
        Candidate $candidate,
        Job $job,
        string $date,
        string $time,
        string $type,
        string $interviewerName,
        string $interviewerEmail,
        string $meetingLink,
        string $location = '',
    ): string {
        return implode(',', [
            $candidate->candidate_id,
            $candidate->user->email,
            $job->job_id,
            $date,
            $time,
            $type,
            $interviewerName,
            $interviewerEmail,
            $meetingLink,
            $location,
            'Please bring your portfolio.',
        ]);
    }

    /**
     * @return array{0: Candidate, 1: Application}
     */
    private function application(): array
    {
        $candidate = Candidate::factory()->create();
        $job = Job::factory()->create([
            'company_id' => Company::factory(),
            'status' => JobStatus::Published,
            'published_at' => now(),
        ]);

        $application = Application::create([
            'job_id' => $job->id,
            'candidate_id' => $candidate->id,
            'cv_snapshot_path' => 'cvs/test.pdf',
            'cv_original_name' => 'test.pdf',
            'status' => ApplicationStatus::Shortlisted,
            'status_updated_at' => now(),
        ]);

        return [$candidate, $application];
    }
}
