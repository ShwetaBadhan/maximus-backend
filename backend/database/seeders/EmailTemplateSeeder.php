<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use Illuminate\Database\Seeder;

class EmailTemplateSeeder extends Seeder
{
    private const LEGACY_GENERAL_BODY = '<p>Hello {name},</p><p>{message}</p><p>Regards,<br>{sender_name}<br>{company_name}</p>';

    public function run(): void
    {
        $this->refreshGeneralMessage();

        foreach ($this->readyTemplates() as $key => $template) {
            EmailTemplate::query()->firstOrCreate(
                ['template_key' => $key],
                [
                    'label' => $template['label'],
                    'subject' => $template['subject'],
                    'body' => $template['body'],
                    'variables' => self::extractVariables($template['subject'], $template['body']),
                    'is_active' => true,
                ]
            );
        }
    }

    private function refreshGeneralMessage(): void
    {
        $template = EmailTemplate::query()->where('template_key', 'general_message')->first();
        $ready = [
            'label' => 'General update',
            'subject' => 'An update from {company_name}',
            'body' => '<p>Hello {name},</p><p>We wanted to share a quick update with you. If you have any questions, simply reply to this email and our team will be happy to help.</p><p>Regards,<br>{sender_name}<br>{company_name}</p>',
        ];

        if ($template === null) {
            EmailTemplate::query()->create([
                'template_key' => 'general_message',
                'label' => $ready['label'],
                'subject' => $ready['subject'],
                'body' => $ready['body'],
                'variables' => self::extractVariables($ready['subject'], $ready['body']),
                'is_active' => true,
            ]);

            return;
        }

        if (trim($template->body) === self::LEGACY_GENERAL_BODY || trim($template->body) === '') {
            $template->fill([
                'label' => $ready['label'],
                'subject' => $ready['subject'],
                'body' => $ready['body'],
                'variables' => self::extractVariables($ready['subject'], $ready['body']),
            ])->save();
        }
    }

    private function readyTemplates(): array
    {
        return [
            'interview_invitation_ready' => [
                'label' => 'Interview invitation',
                'subject' => 'Interview invitation - {job_title}',
                'body' => '<p>Hello {name},</p><p>We would like to invite you to an interview for <strong>{job_title}</strong>.</p><p><strong>Date:</strong> {interview_date}<br><strong>Time:</strong> {interview_time}<br><strong>Format:</strong> {interview_type}<br><strong>Location:</strong> {interview_location}</p><p>Please reply if you need to reschedule or require any assistance.</p><p>Regards,<br>{sender_name}<br>{company_name}</p>',
            ],
            'interview_reminder_ready' => [
                'label' => 'Interview reminder',
                'subject' => 'Reminder: Your interview for {job_title}',
                'body' => '<p>Hello {name},</p><p>This is a friendly reminder about your upcoming interview for <strong>{job_title}</strong>.</p><p><strong>Date:</strong> {interview_date}<br><strong>Time:</strong> {interview_time}<br><strong>Format:</strong> {interview_type}<br><strong>Location:</strong> {interview_location}</p><p>We look forward to speaking with you.</p><p>Regards,<br>{sender_name}<br>{company_name}</p>',
            ],
            'interview_follow_up' => [
                'label' => 'Interview follow-up',
                'subject' => 'Thank you for interviewing for {job_title}',
                'body' => '<p>Hello {name},</p><p>Thank you for taking the time to interview for <strong>{job_title}</strong>. We appreciated learning more about your experience.</p><p>Our team is reviewing the discussions and will be in touch shortly with the next steps.</p><p>Regards,<br>{sender_name}<br>{company_name}</p>',
            ],
            'application_received_ready' => [
                'label' => 'Application received',
                'subject' => 'We received your application for {job_title}',
                'body' => '<p>Hello {name},</p><p>Thank you for applying for <strong>{job_title}</strong>. Your application has been received and our recruitment team will review it shortly.</p><p>Reference: <strong>{job_reference}</strong></p><p>You can check your application status any time through your candidate portal.</p><p>Regards,<br>{company_name}</p>',
            ],
            'application_shortlisted_ready' => [
                'label' => 'Application shortlisted',
                'subject' => 'You have been shortlisted for {job_title}',
                'body' => '<p>Hello {name},</p><p>Good news! Your application for <strong>{job_title}</strong> has been shortlisted.</p><p>Our team will contact you soon with details about the next stage. In the meantime, you can review your application through your candidate portal.</p><p>Regards,<br>{sender_name}<br>{company_name}</p>',
            ],
            'application_selected_ready' => [
                'label' => 'Application selected',
                'subject' => 'Update on your {job_title} application',
                'body' => '<p>Hello {name},</p><p>We are pleased to let you know that you have been selected for <strong>{job_title}</strong>.</p><p>Our team will contact you shortly with the offer details and onboarding steps. If you have any questions in the meantime, please reply to this email.</p><p>Congratulations, and welcome to {company_name}.</p><p>Regards,<br>{sender_name}</p>',
            ],
            'application_not_selected_ready' => [
                'label' => 'Application not selected',
                'subject' => 'Update on your application for {job_title}',
                'body' => '<p>Hello {name},</p><p>Thank you for your interest in <strong>{job_title}</strong> and for the time you invested in the application process.</p><p>After careful consideration, we have decided to move forward with other candidates for this role. We appreciated the opportunity to learn about your experience and wish you every success.</p><p>Regards,<br>{sender_name}<br>{company_name}</p>',
            ],
            'document_request_ready' => [
                'label' => 'Document request',
                'subject' => 'Documents needed for your {job_title} application',
                'body' => '<p>Hello {name},</p><p>To continue with your application for <strong>{job_title}</strong>, please send us the outstanding documents at your earliest convenience.</p><p>If you have already submitted them, please disregard this reminder. You can reply directly to this email with the requested files.</p><p>Regards,<br>{sender_name}<br>{company_name}</p>',
            ],
            'candidate_reengagement_ready' => [
                'label' => 'Candidate re-engagement',
                'subject' => 'New opportunities at {company_name}',
                'body' => '<p>Hello {name},</p><p>We enjoyed speaking with you previously and wanted to let you know that new opportunities may be available at {company_name}.</p><p>If you are still open to new roles, please review the latest openings in your candidate portal or reply to this email.</p><p>Regards,<br>{sender_name}<br>{company_name}</p>',
            ],
            'onboarding_welcome_ready' => [
                'label' => 'Onboarding welcome',
                'subject' => 'Welcome to {company_name}',
                'body' => '<p>Hello {name},</p><p>Welcome to {company_name}. We are delighted to have you join the team for the <strong>{job_title}</strong> role.</p><p>Our team will share the onboarding schedule and next steps shortly. If you need anything before then, please reply to this email.</p><p>Regards,<br>{sender_name}<br>{company_name}</p>',
            ],
        ];
    }

    private static function extractVariables(string ...$values): array
    {
        preg_match_all('/\{([a-z_]+)\}/', implode(' ', $values), $matches);

        return array_values(array_unique($matches[1] ?? []));
    }
}
