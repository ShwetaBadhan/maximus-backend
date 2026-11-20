<?php

namespace App\Support;

use InvalidArgumentException;

final class EmailTemplates
{
    public const VERIFY_EMAIL = 'verify_email';

    public const RESET_PASSWORD = 'reset_password';

    public const APPLICATION_RECEIVED = 'application_received';

    public const APPLICATION_SHORTLISTED = 'application_shortlisted';

    public const APPLICATION_SELECTED = 'application_selected';

    public const APPLICATION_REJECTED = 'application_rejected';

    public const INTERVIEW_INVITATION = 'interview_invitation';

    public const INTERVIEW_UPDATED = 'interview_updated';

    public const INTERVIEW_REMINDER = 'interview_reminder';

    public const JOB_ALERT_DIGEST = 'job_alert_digest';

    public const CUSTOM_MESSAGE = 'custom_message';

    public const ENQUIRY_RECEIVED = 'enquiry_received';

    public const TEST_EMAIL = 'test_email';

    private const TEMPLATES = [
        self::VERIFY_EMAIL => [
            'label' => 'Email verification',
            'view' => 'emails.templates.verify-email',
            'subject' => 'Verify your email address',
            'preference' => null,
            'transactional' => true,
            'variables' => ['name', 'url', 'expires_minutes'],
        ],
        self::RESET_PASSWORD => [
            'label' => 'Password reset',
            'view' => 'emails.templates.reset-password',
            'subject' => 'Reset your password',
            'preference' => null,
            'transactional' => true,
            'variables' => ['name', 'url', 'expires_minutes'],
        ],
        self::APPLICATION_RECEIVED => [
            'label' => 'Application received',
            'view' => 'emails.templates.application-received',
            'subject' => 'Application received - {job_title}',
            'preference' => null,
            'transactional' => true,
            'variables' => ['name', 'job_title', 'job_reference', 'applied_at', 'portal_url'],
        ],
        self::APPLICATION_SHORTLISTED => [
            'label' => 'Application shortlisted',
            'view' => 'emails.templates.application-shortlisted',
            'subject' => 'You have been shortlisted for {job_title}',
            'preference' => 'application_updates',
            'transactional' => false,
            'variables' => ['name', 'job_title', 'portal_url'],
        ],
        self::APPLICATION_SELECTED => [
            'label' => 'Application selected',
            'view' => 'emails.templates.application-selected',
            'subject' => 'You have been selected for {job_title}',
            'preference' => 'application_updates',
            'transactional' => false,
            'variables' => ['name', 'job_title', 'portal_url'],
        ],
        self::APPLICATION_REJECTED => [
            'label' => 'Application rejected',
            'view' => 'emails.templates.application-rejected',
            'subject' => 'Update on your application for {job_title}',
            'preference' => 'application_updates',
            'transactional' => false,
            'variables' => ['name', 'job_title'],
        ],
        self::INTERVIEW_INVITATION => [
            'label' => 'Interview invitation',
            'view' => 'emails.templates.interview-invitation',
            'subject' => 'Interview invitation - {job_title}',
            'preference' => 'interview_updates',
            'transactional' => false,
            'variables' => [
                'name',
                'interview_id',
                'job_title',
                'company_name',
                'interview_date',
                'interview_time',
                'interview_type',
                'interview_location',
                'meeting_link',
                'interviewer',
                'interviewer_email',
                'notes',
                'portal_url',
            ],
        ],
        self::INTERVIEW_UPDATED => [
            'label' => 'Interview updated',
            'view' => 'emails.templates.interview-updated',
            'subject' => 'Interview update - {job_title}',
            'preference' => 'interview_updates',
            'transactional' => false,
            'variables' => [
                'name',
                'interview_id',
                'job_title',
                'company_name',
                'status',
                'interview_date',
                'interview_time',
                'interview_location',
                'meeting_link',
                'interviewer',
                'interviewer_email',
                'portal_url',
            ],
        ],
        self::INTERVIEW_REMINDER => [
            'label' => 'Interview reminder',
            'view' => 'emails.templates.interview-reminder',
            'subject' => 'Interview reminder - {job_title}',
            'preference' => 'interview_updates',
            'transactional' => false,
            'variables' => [
                'name',
                'interview_id',
                'job_title',
                'company_name',
                'interview_date',
                'interview_time',
                'interview_type',
                'interview_location',
                'meeting_link',
                'portal_url',
            ],
        ],
        self::JOB_ALERT_DIGEST => [
            'label' => 'Job alert digest',
            'view' => 'emails.templates.job-alert-digest',
            'subject' => 'Your job alert digest',
            'preference' => 'job_alerts',
            'transactional' => false,
            'variables' => ['name', 'jobs', 'unsubscribe_url'],
        ],
        self::CUSTOM_MESSAGE => [
            'label' => 'Custom message',
            'view' => 'emails.templates.custom-message',
            'subject' => 'A message from Maximus',
            'preference' => 'marketing',
            'transactional' => false,
            'variables' => ['name', 'body'],
        ],
        self::ENQUIRY_RECEIVED => [
            'label' => 'Enquiry acknowledgement',
            'view' => 'emails.templates.enquiry-received',
            'subject' => 'We received your message',
            'preference' => null,
            'transactional' => true,
            'variables' => ['name', 'enquiry_subject', 'message'],
        ],
        self::TEST_EMAIL => [
            'label' => 'Test email',
            'view' => 'emails.templates.test-email',
            'subject' => 'Maximus test email',
            'preference' => null,
            'transactional' => true,
            'variables' => ['name', 'sent_at', 'environment'],
            'internal' => true,
        ],
    ];

    public static function all(): array
    {
        return self::TEMPLATES;
    }

    public static function exists(string $key): bool
    {
        return isset(self::TEMPLATES[$key]);
    }

    public static function get(string $key): array
    {
        if (! self::exists($key)) {
            throw new InvalidArgumentException("Unknown email template [{$key}].");
        }

        return self::TEMPLATES[$key];
    }

    public static function view(string $key): string
    {
        return self::get($key)['view'];
    }

    public static function preference(string $key): ?string
    {
        return self::get($key)['preference'];
    }

    public static function transactional(string $key): bool
    {
        return self::get($key)['transactional'];
    }

    public static function variables(string $key): array
    {
        return self::get($key)['variables'];
    }

    public static function subject(string $key, array $data = []): string
    {
        $subject = self::get($key)['subject'];

        return preg_replace_callback('/\{([a-z_]+)\}/', function (array $match) use ($data) {
            $value = $data[$match[1]] ?? null;

            return is_scalar($value) ? (string) $value : $match[0];
        }, $subject);
    }

    public static function options(): array
    {
        return collect(self::TEMPLATES)
            ->reject(fn (array $template) => $template['internal'] ?? false)
            ->map(fn (array $template, string $key) => [
                'key' => $key,
                'label' => $template['label'],
                'subject' => $template['subject'],
                'transactional' => $template['transactional'],
                'preference' => $template['preference'],
                'variables' => $template['variables'],
            ])
            ->values()
            ->all();
    }
}
