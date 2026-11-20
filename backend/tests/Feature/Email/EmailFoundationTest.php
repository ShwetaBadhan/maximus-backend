<?php

namespace Tests\Feature\Email;

use App\Listeners\LogEmailActivity;
use App\Mail\TemplatedMail;
use App\Models\Candidate;
use App\Models\CandidateNotificationSetting;
use App\Models\EmailLog;
use App\Models\User;
use App\Services\EmailService;
use App\Support\EmailTemplates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class EmailFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_template_renders_branded_html(): void
    {
        foreach (array_keys(EmailTemplates::all()) as $key) {
            $html = (new TemplatedMail($key, $this->sampleData()))->render();

            $this->assertStringContainsString('Maximus', $html, "Template [{$key}] is missing branding.");
            $this->assertStringContainsString('Jane Doe', $html, "Template [{$key}] is missing recipient data.");
        }
    }

    public function test_template_options_exclude_internal_templates(): void
    {
        $keys = array_column(EmailTemplates::options(), 'key');

        $this->assertContains(EmailTemplates::VERIFY_EMAIL, $keys);
        $this->assertNotContains(EmailTemplates::TEST_EMAIL, $keys);
    }

    public function test_transactional_email_is_queued_and_logged(): void
    {
        Mail::fake();

        $user = $this->candidate();

        $log = app(EmailService::class)->queue(
            EmailTemplates::APPLICATION_RECEIVED,
            $user,
            ['job_title' => 'Senior Laravel Engineer', 'job_reference' => 'MAX-100'],
        );

        $this->assertNotNull($log);
        $this->assertSame('queued', $log->status);
        $this->assertSame(0, $log->attempts);
        $this->assertDatabaseHas('email_logs', [
            'id' => $log->id,
            'user_id' => $user->id,
            'to_email' => $user->email,
            'template_key' => EmailTemplates::APPLICATION_RECEIVED,
            'status' => 'queued',
        ]);

        Mail::assertQueued(TemplatedMail::class, function (TemplatedMail $mail) use ($user) {
            return $mail->templateKey === EmailTemplates::APPLICATION_RECEIVED
                && $mail->hasTo($user->email);
        });
    }

    public function test_candidate_preferences_gate_non_transactional_email(): void
    {
        Mail::fake();

        $user = $this->candidate(['application_updates' => false]);

        $log = app(EmailService::class)->queue(
            EmailTemplates::APPLICATION_SHORTLISTED,
            $user,
            ['job_title' => 'Senior Laravel Engineer'],
        );

        $this->assertNull($log);
        $this->assertDatabaseCount('email_logs', 0);
        Mail::assertNothingQueued();

        $user->candidate->notificationSetting->update(['application_updates' => true]);

        $log = app(EmailService::class)->queue(
            EmailTemplates::APPLICATION_SHORTLISTED,
            $user->fresh('candidate.notificationSetting'),
            ['job_title' => 'Senior Laravel Engineer'],
        );

        $this->assertNotNull($log);
        Mail::assertQueued(TemplatedMail::class);
    }

    public function test_marketing_requires_opt_in_and_transactional_flag_bypasses_it(): void
    {
        Mail::fake();

        $user = $this->candidate(['marketing' => false]);
        $service = app(EmailService::class);

        $gated = $service->queue(
            EmailTemplates::CUSTOM_MESSAGE,
            $user,
            ['body' => '<p>Hello</p>'],
            subject: 'A message for you',
        );

        $this->assertNull($gated);

        $log = $service->queue(
            EmailTemplates::CUSTOM_MESSAGE,
            $user,
            ['body' => '<p>Hello</p>'],
            transactional: true,
            subject: 'A message for you',
        );

        $this->assertNotNull($log);
        $this->assertSame('A message for you', $log->subject);
        Mail::assertQueued(TemplatedMail::class);
    }

    public function test_successful_send_marks_log_as_sent(): void
    {
        $user = $this->candidate();

        $log = app(EmailService::class)->queue(
            EmailTemplates::VERIFY_EMAIL,
            $user,
            ['url' => 'https://maximus.test/verify', 'expires_minutes' => 60],
        );

        $this->assertNotNull($log);
        $log->refresh();

        $this->assertSame('sent', $log->status, (string) $log->error_message);
        $this->assertSame(1, $log->attempts);
        $this->assertNotNull($log->sent_at);
    }

    public function test_failed_send_records_error_and_attempts(): void
    {
        $log = EmailLog::query()->create([
            'to_email' => 'jane@example.com',
            'subject' => 'Verify your email address',
            'template_key' => EmailTemplates::VERIFY_EMAIL,
            'status' => 'queued',
            'attempts' => 3,
        ]);

        $mail = new TemplatedMail(EmailTemplates::VERIFY_EMAIL, $this->sampleData(), $log->id);
        $mail->failed(new RuntimeException('SMTP connection refused'));

        $log->refresh();

        $this->assertSame('failed', $log->status);
        $this->assertSame(3, $log->attempts);
        $this->assertSame('SMTP connection refused', $log->error_message);
    }

    public function test_each_send_attempt_is_recorded(): void
    {
        $log = EmailLog::query()->create([
            'to_email' => 'jane@example.com',
            'subject' => 'Verify your email address',
            'template_key' => EmailTemplates::VERIFY_EMAIL,
            'status' => 'queued',
            'attempts' => 0,
        ]);

        $listener = app(LogEmailActivity::class);

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $message = (new Email)->subject('Verify');
            $message->getHeaders()->addTextHeader('X-Email-Log-Id', (string) $log->id);

            $listener->sending(new MessageSending($message));

            $this->assertSame($attempt, $log->fresh()->attempts);
        }
    }

    public function test_test_mail_command_queues_and_logs_email(): void
    {
        Mail::fake();

        $this->artisan('mail:test', ['email' => 'ops@example.com'])
            ->assertSuccessful();

        $this->assertDatabaseHas('email_logs', [
            'to_email' => 'ops@example.com',
            'template_key' => EmailTemplates::TEST_EMAIL,
            'status' => 'queued',
        ]);

        Mail::assertQueued(TemplatedMail::class, fn (TemplatedMail $mail) => $mail->hasTo('ops@example.com'));
    }

    public function test_test_mail_command_rejects_invalid_address(): void
    {
        $this->artisan('mail:test', ['email' => 'not-an-email'])
            ->assertFailed();

        $this->assertDatabaseCount('email_logs', 0);
    }

    private function candidate(array $settings = []): User
    {
        $user = User::factory()->create();
        $candidate = Candidate::factory()->for($user)->create();

        CandidateNotificationSetting::query()->create(array_merge([
            'candidate_id' => $candidate->id,
            'application_updates' => true,
            'interview_updates' => true,
            'job_alerts' => true,
            'marketing' => false,
        ], $settings));

        return $user->fresh('candidate.notificationSetting');
    }

    private function sampleData(): array
    {
        return [
            'name' => 'Jane Doe',
            'url' => 'https://maximus.test/verify',
            'expires_minutes' => 60,
            'job_title' => 'Senior Laravel Engineer',
            'job_reference' => 'MAX-100',
            'applied_at' => '11 Nov 2026 10:00',
            'portal_url' => 'https://maximus.test/dashboard/applications',
            'interview_date' => '20 Nov 2026',
            'interview_time' => '10:00 AM',
            'interview_type' => 'Video call',
            'interview_location' => 'https://meet.example.test/abc',
            'interviewer' => 'Alex Morgan',
            'notes' => 'Please have your portfolio ready.',
            'status' => 'Rescheduled',
            'jobs' => [
                [
                    'title' => 'Senior Laravel Engineer',
                    'url' => 'https://maximus.test/jobs/senior-laravel-engineer',
                    'location' => 'Dubai, UAE',
                    'employment_type' => 'Full time',
                ],
            ],
            'unsubscribe_url' => 'https://maximus.test/dashboard/alerts',
            'body' => '<p>Hello <strong>Jane</strong>, this is a custom update.</p>',
            'enquiry_subject' => 'Question about a role',
            'message' => "Line one\nLine two",
            'sent_at' => '11 Nov 2026 10:00',
            'environment' => 'testing',
        ];
    }
}
