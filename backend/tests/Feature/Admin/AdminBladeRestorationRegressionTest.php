<?php

namespace Tests\Feature\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\InterviewStatus;
use App\Enums\InterviewType;
use App\Enums\JobStatus;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\Interview;
use App\Models\Job;
use App\Models\User;
use App\Services\InterviewImportService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

class AdminBladeRestorationRegressionTest extends TestCase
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

    public function test_success_only_flash_is_rendered(): void
    {
        $this->actingAs($this->admin)
            ->withSession(['success' => 'Saved through Blade.'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Saved through Blade.');
    }

    public function test_application_selection_form_wires_bulk_actions_and_ids(): void
    {
        [$application] = $this->application();

        $this->actingAs($this->admin)
            ->get(route('admin.applications.index'))
            ->assertOk()
            ->assertSee('name="ids[]"', false)
            ->assertSee('formmethod="GET"', false)
            ->assertSee(route('admin.applications.export'), false)
            ->assertSee(route('admin.applications.bulk-interviews'), false)
            ->assertSee((string) $application->id);
    }

    public function test_bulk_reminders_accept_ids_from_blade_selection_form(): void
    {
        Mail::fake();

        [$application] = $this->application();

        $this->actingAs($this->admin)
            ->post(route('admin.applications.bulk-reminders'), [
                'ids' => [$application->id],
                'subject' => 'Application reminder',
                'message' => 'Please complete your profile.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('email_logs', [
            'application_id' => $application->id,
            'to_email' => $application->candidate->user->email,
            'subject' => 'Application reminder',
            'email_type' => 'reminder',
        ]);
    }

    public function test_managed_template_email_resend_uses_custom_message_template(): void
    {
        Mail::fake();

        EmailTemplate::create([
            'template_key' => 'custom_blade_template',
            'label' => 'Custom Blade Template',
            'subject' => 'Original managed subject',
            'body' => 'Original managed body for {{ name }}.',
            'variables' => ['name'],
            'is_active' => true,
        ]);

        $log = EmailLog::create([
            'user_id' => $this->admin->id,
            'to_email' => 'candidate@example.com',
            'subject' => 'Original managed subject',
            'template_key' => 'custom_blade_template',
            'email_type' => 'announcement',
            'message' => 'Original managed body.',
            'status' => 'sent',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.email-logs.resend', $log), [
                'email' => 'resend@example.com',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('email_logs', [
            'to_email' => 'resend@example.com',
            'template_key' => 'custom_blade_template',
            'subject' => 'Original managed subject',
        ]);
    }

    public function test_interview_import_resend_preserves_result_state(): void
    {
        $service = Mockery::mock(InterviewImportService::class);
        $service->shouldReceive('resendFailures')
            ->once()
            ->with('token-123', $this->admin->id)
            ->andReturn([
                'sent' => 1,
                'failed' => 0,
                'skipped' => 0,
                'failed_email_interview_ids' => [],
                'result' => [
                    'token' => 'token-123',
                    'batch_id' => 'BATCH-1',
                    'total' => 1,
                    'scheduled' => 1,
                    'failed' => 0,
                    'skipped' => 0,
                    'emails_sent' => 1,
                    'emails_failed' => 0,
                    'emails_skipped' => 0,
                    'failed_email_interview_ids' => [],
                ],
            ]);

        $this->app->instance(InterviewImportService::class, $service);

        $this->actingAs($this->admin)
            ->post(route('admin.interviews.import.resend', 'token-123'))
            ->assertRedirect(route('admin.interviews.import'))
            ->assertSessionHas('interview_import.token', 'token-123')
            ->assertSessionHas('interview_import.step', 5)
            ->assertSessionHas('interview_import.result.batch_id', 'BATCH-1');

        $this->actingAs($this->admin)
            ->get(route('admin.interviews.import'))
            ->assertOk()
            ->assertSee('Step 5: Results')
            ->assertSee('Failed invitation resend processed.');
    }

    public function test_reschedule_without_javascript_sets_scheduled_status(): void
    {
        Mail::fake();

        [$application] = $this->application();
        $interview = Interview::create([
            'application_id' => $application->id,
            'interview_date' => now()->addDay()->toDateString(),
            'interview_time' => '10:00',
            'duration_minutes' => 30,
            'type' => InterviewType::Video->value,
            'interviewer_name' => 'Blade Interviewer',
            'interviewer_email' => 'interviewer@example.com',
            'meeting_link' => 'https://meet.example.com/blade',
            'status' => InterviewStatus::Rescheduled->value,
            'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.interviews.reschedule.store', $interview), [
                'interview_date' => now()->addDays(2)->toDateString(),
                'interview_time' => '11:00',
                'duration_minutes' => 30,
                'type' => InterviewType::Video->value,
                'mark_rescheduled' => '0',
            ])
            ->assertRedirect(route('admin.interviews.show', $interview))
            ->assertSessionHasNoErrors();

        $this->assertSame(InterviewStatus::Scheduled, $interview->fresh()->status);
    }

    public function test_searchable_dropdown_markup_is_available_in_admin_views(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('window.AdminSearchableSelect', false)
            ->assertSee('admin-searchable-menu', false)
            ->assertSee('top: calc(100% + .25rem);', false)
            ->assertDontSee('drop-up', false);

        $this->actingAs($this->admin)
            ->get(route('admin.applications.index'))
            ->assertOk()
            ->assertSee('id="filter-job" name="job_id" data-searchable', false)
            ->assertSee('data-placeholder="Select interviewer"', false);

        $this->actingAs($this->admin)
            ->get(route('admin.interviews.create'))
            ->assertOk()
            ->assertSee('id="application_id" name="application_id" data-searchable', false)
            ->assertSee('id="interviewer_user_id" name="interviewer_user_id" data-searchable', false);
    }

    /**
     * @return array{0: Application}
     */
    private function application(): array
    {
        $candidateUser = User::factory()->create([
            'name' => 'Blade Candidate',
            'email' => 'blade-candidate@example.com',
        ]);
        $candidate = Candidate::factory()->create(['user_id' => $candidateUser->id]);
        $job = Job::factory()->create([
            'company_id' => Company::factory(),
            'status' => JobStatus::Published,
            'published_at' => now(),
        ]);

        $application = Application::create([
            'job_id' => $job->id,
            'candidate_id' => $candidate->id,
            'cv_snapshot_path' => 'cvs/blade.pdf',
            'cv_original_name' => 'blade.pdf',
            'status' => ApplicationStatus::Applied->value,
            'status_updated_at' => now(),
        ]);

        return [$application];
    }
}
