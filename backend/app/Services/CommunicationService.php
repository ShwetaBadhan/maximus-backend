<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Support\EmailTemplates;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CommunicationService
{
    public function __construct(
        private readonly EmailService $emailService,
        private readonly AuditService $auditService,
        private readonly EmailTemplateService $emailTemplateService,
    ) {
    }

    public function logs(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = EmailLog::query()->with(['user', 'related', 'candidate.user', 'application', 'sender']);

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('to_email', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        if (filled($filters['template_key'] ?? null)) {
            $query->where('template_key', $filters['template_key']);
        }

        if (filled($filters['email_type'] ?? null)) {
            $query->where('email_type', $filters['email_type']);
        }

        if (filled($filters['candidate_id'] ?? null)) {
            $query->where('candidate_id', $filters['candidate_id']);
        }

        if (filled($filters['application_id'] ?? null)) {
            $query->where('application_id', $filters['application_id']);
        }

        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }

        if (filled($filters['date_from'] ?? null)) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (filled($filters['date_to'] ?? null)) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query->latest()->paginate($perPage)->withQueryString();
    }

    public function show(EmailLog $emailLog): EmailLog
    {
        return $emailLog->load(['user', 'related', 'candidate.user', 'application', 'sender']);
    }

    public function templates(): array
    {
        $managed = $this->emailTemplateService->options();

        return $managed !== [] ? $managed : EmailTemplates::options();
    }

    public function send(array $data): array
    {
        $templateKey = $data['template_key'] ?? EmailTemplates::CUSTOM_MESSAGE;
        $emailTemplate = EmailTemplate::query()->where('template_key', $templateKey)->first();

        if ($emailTemplate !== null && ! $emailTemplate->is_active) {
            throw ValidationException::withMessages([
                'template_key' => 'The selected email template is not active.',
            ]);
        }

        if ($emailTemplate === null && ! EmailTemplates::exists($templateKey)) {
            throw ValidationException::withMessages([
                'template_key' => 'Unknown email template.',
            ]);
        }

        $recipients = $this->resolveRecipients($data);

        if ($recipients->isEmpty()) {
            throw ValidationException::withMessages([
                'recipients' => 'No recipients matched the selected audience.',
            ]);
        }

        $sent = 0;
        $skipped = 0;
        $failed = 0;
        $logs = [];
        $sharedRenderData = [
            'company_name' => config('app.name'),
            'sender_name' => auth()->user()?->name ?? 'The Maximus team',
            'portal_url' => route('applications.index'),
            'date' => now()->toFormattedDateString(),
            'current_year' => now()->year,
        ];
        $subjectOverride = trim((string) ($data['subject'] ?? ''));
        $bodyOverride = (string) ($data['body'] ?? '');
        $messageOverride = (string) ($data['message'] ?? '');

        foreach ($recipients as $recipient) {
            $email = $recipient['email'];
            $user = $recipient['user'];
            $renderData = array_merge($sharedRenderData, [
                'name' => $user?->name ?? $recipient['name'] ?? null,
                'email' => $email,
                'job_title' => $data['job_title'] ?? null,
                'job_reference' => $data['job_reference'] ?? null,
                'interview_date' => $data['interview_date'] ?? null,
                'interview_time' => $data['interview_time'] ?? null,
                'interview_location' => $data['interview_location'] ?? null,
                'interview_type' => $data['interview_type'] ?? null,
                'interviewer' => $data['interviewer'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
            $renderData['message'] = EmailTemplate::renderText($messageOverride, $renderData, true);

            if ($emailTemplate !== null) {
                $subjectLine = $subjectOverride !== ''
                    ? EmailTemplate::renderText($subjectOverride, $renderData)
                    : $emailTemplate->renderSubject($renderData);
                $body = EmailTemplate::renderText(
                    $bodyOverride !== '' ? $bodyOverride : $emailTemplate->body,
                    $renderData,
                    true
                );
                $queueTemplateKey = EmailTemplates::CUSTOM_MESSAGE;
                $view = 'emails.templates.managed';
            } else {
                $subjectLine = $subjectOverride !== '' ? EmailTemplate::renderText($subjectOverride, $renderData) : null;
                $body = EmailTemplate::renderText($bodyOverride, $renderData, true);
                $queueTemplateKey = $templateKey;
                $view = null;
            }

            $log = $this->emailService->queueTo(
                $queueTemplateKey,
                $email,
                [
                    'name' => $renderData['name'],
                    'body' => $body,
                    'job_title' => $renderData['job_title'],
                    'portal_url' => $renderData['portal_url'],
                ],
                $user,
                $user?->candidate,
                null,
                $subjectLine,
                [
                    'template_key' => $templateKey,
                    'email_type' => $data['email_type'] ?? 'announcement',
                    'message' => $body,
                    'candidate_id' => $recipient['candidate_id'] ?? null,
                    'application_id' => $data['application_id'] ?? null,
                    'sent_by' => auth()->id(),
                ],
                $view
            );

            if ($log === null) {
                $skipped++;

                continue;
            }

            $logs[] = $log->id;

            if ($log->status === 'failed') {
                $failed++;
            } else {
                $sent++;
            }
        }

        $this->auditService->log('communications.sent', null, 'Bulk communication sent', [
            'template' => $templateKey,
            'sent' => $sent,
            'skipped' => $skipped,
            'failed' => $failed,
        ]);

        return [
            'sent' => $sent,
            'skipped' => $skipped,
            'failed' => $failed,
            'email_log_ids' => $logs,
        ];
    }

    public function sendReminders(array $data): array
    {
        $applications = Application::query()
            ->with(['candidate.user', 'job'])
            ->whereIn('id', $data['application_ids'])
            ->get();

        if ($applications->isEmpty()) {
            throw ValidationException::withMessages([
                'application_ids' => 'No applications matched the selection.',
            ]);
        }

        $sent = 0;
        $skipped = 0;
        $failed = 0;
        $logs = [];

        foreach ($applications as $application) {
            $user = $application->candidate?->user;

            if ($user === null) {
                $skipped++;

                continue;
            }

            $log = $this->emailService->queueTo(
                EmailTemplates::CUSTOM_MESSAGE,
                $user->email,
                [
                    'name' => $user->name,
                    'body' => $data['message'],
                    'job_title' => $application->job?->title,
                    'portal_url' => route('applications.index'),
                ],
                $user,
                $application,
                true,
                $data['subject'],
                [
                    'email_type' => 'reminder',
                    'message' => $data['message'],
                    'candidate_id' => $application->candidate_id,
                    'application_id' => $application->id,
                    'sent_by' => auth()->id(),
                ]
            );

            if ($log === null) {
                $skipped++;

                continue;
            }

            $logs[] = $log->id;

            if ($log->status === 'failed') {
                $failed++;
            } else {
                $sent++;
            }
        }

        $this->auditService->log('communications.reminder_sent', null, 'Application reminder sent', [
            'applications' => $applications->pluck('id')->all(),
            'sent' => $sent,
            'skipped' => $skipped,
            'failed' => $failed,
        ]);

        return [
            'sent' => $sent,
            'skipped' => $skipped,
            'failed' => $failed,
            'email_log_ids' => $logs,
        ];
    }

    private function resolveRecipients(array $data)
    {
        $audience = $data['audience'] ?? 'manual';

        if ($audience === 'manual') {
            $email = $data['email'] ?? null;

            if (blank($email)) {
                throw ValidationException::withMessages([
                    'email' => 'A recipient email address is required.',
                ]);
            }

            $user = filled($data['candidate_id'] ?? null)
                ? Candidate::query()->with('user')->find($data['candidate_id'])?->user
                : User::query()->where('email', $email)->first();

            return collect([[
                'email' => $email,
                'name' => $data['name'] ?? $user?->name,
                'user' => $user,
                'candidate_id' => $user?->candidate?->id ?? $data['candidate_id'] ?? null,
            ]]);
        }

        if ($audience === 'candidate' || $audience === 'candidates') {
            $ids = $audience === 'candidate'
                ? array_filter([$data['candidate_id'] ?? null])
                : ($data['candidate_ids'] ?? []);

            $query = Candidate::query()->with('user')->whereIn('id', $ids);

            return $query->get()
                ->filter(fn (Candidate $candidate) => $candidate->user !== null)
                ->map(fn (Candidate $candidate) => [
                    'email' => $candidate->user->email,
                    'name' => $candidate->user->name,
                    'user' => $candidate->user,
                    'candidate_id' => $candidate->id,
                ])
                ->values();
        }

        if ($audience === 'all_candidates') {
            $query = Candidate::query()
                ->with('user')
                ->notArchived()
                ->whereHas('user', fn ($user) => $user->where('account_status', 'active'));

            if (filled($data['job_category_id'] ?? null)) {
                $query->where('professional_category_id', $data['job_category_id']);
            }

            if (filled($data['location'] ?? null)) {
                $query->where('location', 'like', '%'.$data['location'].'%');
            }

            return $query->get()
                ->filter(fn (Candidate $candidate) => $candidate->user !== null)
                ->map(fn (Candidate $candidate) => [
                    'email' => $candidate->user->email,
                    'name' => $candidate->user->name,
                    'user' => $candidate->user,
                    'candidate_id' => $candidate->id,
                ])
                ->values();
        }

        throw ValidationException::withMessages([
            'audience' => 'Unsupported audience.',
        ]);
    }
}
