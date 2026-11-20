<?php

namespace Tests\Feature\Admin;

use App\Mail\TemplatedMail;
use App\Models\EmailTemplate;
use App\Models\User;
use Database\Seeders\EmailTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailTemplateManagementTest extends TestCase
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

    public function test_admin_can_create_update_and_delete_an_email_template(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/email-templates', [
                'template_key' => 'welcome_note',
                'label' => 'Welcome note',
                'subject' => 'Welcome {name}',
                'body' => '<p>Hello {name}, welcome aboard.</p>',
                'is_active' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.key', 'welcome_note')
            ->assertJsonPath('data.variables.0', 'name');

        $templateId = $response->json('data.id');

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/v1/admin/email-templates/{$templateId}", [
                'label' => 'Updated welcome note',
                'subject' => 'Welcome again {name}',
                'body' => '<p>Hello {name}, thanks for joining.</p>',
                'is_active' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.label', 'Updated welcome note')
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('email_templates', [
            'id' => $templateId,
            'template_key' => 'welcome_note',
            'label' => 'Updated welcome note',
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/admin/email-templates/{$templateId}")
            ->assertOk();

        $this->assertDatabaseMissing('email_templates', ['id' => $templateId]);
    }

    public function test_options_only_include_active_templates(): void
    {
        EmailTemplate::query()->create([
            'template_key' => 'active_note',
            'label' => 'Active note',
            'subject' => 'Active {name}',
            'body' => '<p>Active</p>',
            'variables' => ['name'],
            'is_active' => true,
        ]);

        EmailTemplate::query()->create([
            'template_key' => 'inactive_note',
            'label' => 'Inactive note',
            'subject' => 'Inactive {name}',
            'body' => '<p>Inactive</p>',
            'variables' => ['name'],
            'is_active' => false,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/email-templates/options')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.key', 'active_note');
    }

    public function test_ready_templates_are_seeded_without_required_message_placeholder(): void
    {
        $this->seed(EmailTemplateSeeder::class);

        $general = EmailTemplate::query()->where('template_key', 'general_message')->firstOrFail();
        $interview = EmailTemplate::query()->where('template_key', 'interview_invitation_ready')->firstOrFail();

        $this->assertStringNotContainsString('{message}', $general->body);
        $this->assertStringContainsString('{name}', $general->body);
        $this->assertStringContainsString('{interview_date}', $interview->body);
        $this->assertContains('job_title', $interview->variables);
    }

    public function test_ready_template_extra_placeholders_are_rendered(): void
    {
        Mail::fake();

        EmailTemplate::query()->create([
            'template_key' => 'interview_ready',
            'label' => 'Interview ready',
            'subject' => 'Interview for {job_title}',
            'body' => '<p>Hello {name}, your interview is on {interview_date} at {interview_time} in {interview_location}.</p>',
            'variables' => ['name', 'job_title', 'interview_date', 'interview_time', 'interview_location'],
            'is_active' => true,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/communications/send', [
                'audience' => 'manual',
                'email' => 'candidate@example.test',
                'name' => 'Jane',
                'template_key' => 'interview_ready',
                'job_title' => 'Laravel Developer',
                'interview_date' => '25 November 2026',
                'interview_time' => '10:00 AM',
                'interview_location' => 'Head Office',
            ])
            ->assertOk()
            ->assertJsonPath('data.sent', 1);

        $this->assertDatabaseHas('email_logs', [
            'template_key' => 'interview_ready',
            'subject' => 'Interview for Laravel Developer',
            'message' => '<p>Hello Jane, your interview is on 25 November 2026 at 10:00 AM in Head Office.</p>',
        ]);
    }

    public function test_sending_uses_selected_template_and_logs_its_key(): void
    {
        Mail::fake();

        EmailTemplate::query()->create([
            'template_key' => 'welcome_note',
            'label' => 'Welcome note',
            'subject' => 'Welcome {name}',
            'body' => '<p>Hello {name},</p><p>{message}</p>',
            'variables' => ['name', 'message'],
            'is_active' => true,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/communications/send', [
                'audience' => 'manual',
                'email' => 'jane@example.test',
                'name' => 'Jane',
                'template_key' => 'welcome_note',
                'subject' => '',
                'body' => '',
                'message' => 'We will be in touch soon.',
            ])
            ->assertOk()
            ->assertJsonPath('data.sent', 1);

        $this->assertDatabaseHas('email_logs', [
            'to_email' => 'jane@example.test',
            'template_key' => 'welcome_note',
            'subject' => 'Welcome Jane',
            'message' => '<p>Hello Jane,</p><p>We will be in touch soon.</p>',
        ]);

        Mail::assertQueued(TemplatedMail::class, function (TemplatedMail $mail) {
            return $mail->templateKey === 'custom_message'
                && $mail->templateView === 'emails.templates.managed'
                && $mail->subjectLine === 'Welcome Jane'
                && str_contains((string) $mail->data['body'], 'Hello Jane');
        });
    }
}
