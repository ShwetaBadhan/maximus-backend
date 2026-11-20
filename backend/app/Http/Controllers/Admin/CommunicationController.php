<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\Interview;
use App\Models\JobCategory;
use App\Services\AuditService;
use App\Services\CommunicationService;
use App\Services\EmailService;
use App\Support\EmailTemplates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommunicationController extends Controller
{
    public function __construct(
        private readonly CommunicationService $communicationService,
        private readonly EmailService $emailService,
        private readonly AuditService $auditService,
    ) {
    }

    public function logs(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'template_key' => ['nullable', 'string', 'max:60'],
            'email_type' => ['nullable', 'string', 'max:30'],
            'candidate_id' => ['nullable', 'integer'],
            'application_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:queued,sent,failed'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $logs = $this->communicationService->logs($filters, (int) ($filters['per_page'] ?? 15));

        return view('admin.email-logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'templates' => $this->communicationService->templates(),
            'candidates' => $this->candidateOptions(),
            'applications' => $this->applicationOptions(),
        ]);
    }

    public function show(EmailLog $emailLog): View
    {
        $log = $this->communicationService->show($emailLog);
        $log->loadMissing(['application.job', 'application.candidate.user', 'application.interviews']);

        if ($log->related instanceof Interview) {
            $log->related->loadMissing(['application.job', 'application.candidate.user']);
        }

        return view('admin.email-logs.show', ['log' => $log]);
    }

    public function resend(Request $request, EmailLog $emailLog): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $log = $this->communicationService->show($emailLog);
        $templateKey = (string) $log->template_key;
        $managed = EmailTemplate::query()->where('template_key', $templateKey)->exists();

        if ($templateKey === '' || (! $managed && ! EmailTemplates::exists($templateKey))) {
            $templateKey = EmailTemplates::CUSTOM_MESSAGE;
            $managed = false;
        }

        $queueTemplateKey = $managed ? EmailTemplates::CUSTOM_MESSAGE : $templateKey;
        $recipient = $data['email'] ?? $log->to_email;
        $user = $log->user ?? $log->candidate?->user;
        $related = $log->related ?? $log->application ?? $log->candidate;
        $application = $log->application ?? ($log->related instanceof Application ? $log->related : null);
        $interview = $log->related instanceof Interview
            ? $log->related
            : $application?->interviews()->latest('interview_date')->first();

        $variables = [
            'name' => $user?->name,
            'email' => $recipient,
            'body' => $log->message,
            'message' => $log->message,
            'subject' => $log->subject,
            'job_title' => $application?->job?->title,
            'job_reference' => $application?->job?->job_id,
            'company_name' => config('app.name'),
            'sender_name' => auth()->user()?->name,
            'portal_url' => route('applications.index'),
            'date' => now()->toFormattedDateString(),
            'current_year' => now()->year,
            'interview_date' => $interview?->interview_date?->toFormattedDateString(),
            'interview_time' => $interview?->interview_time,
            'interview_location' => $interview?->location,
            'interview_type' => $interview?->type?->label(),
            'interviewer' => $interview?->interviewer_name,
            'notes' => $interview?->notes,
        ];

        $resendLog = $this->emailService->queueTo(
            $queueTemplateKey,
            $recipient,
            $variables,
            $user,
            $related,
            true,
            $log->subject,
            [
                'template_key' => $templateKey,
                'email_type' => $log->email_type ?: 'resend',
                'message' => $log->message,
                'candidate_id' => $log->candidate_id,
                'application_id' => $log->application_id,
                'sent_by' => auth()->id(),
            ],
            $managed ? 'emails.templates.managed' : null
        );

        $this->auditService->log('email_log.resent', $resendLog ?? $emailLog, 'Email resend queued', [
            'source_log_id' => $emailLog->id,
            'new_log_id' => $resendLog?->id,
            'to' => $recipient,
            'template_key' => $templateKey,
        ]);

        return back()->with(
            'status',
            $resendLog === null ? 'The email resend could not be queued.' : 'Email resend queued successfully.'
        );
    }

    public function index(): View
    {
        return view('admin.communications.index', [
            'templates' => $this->communicationService->templates(),
            'candidates' => $this->candidateOptions(),
            'categories' => JobCategory::query()->orderBy('name')->pluck('name', 'id')->all(),
            'applications' => $this->applicationOptions(),
            'tokenFields' => [
                'job_title' => ['label' => 'Job title', 'placeholder' => 'Senior Laravel Engineer'],
                'job_reference' => ['label' => 'Job reference', 'placeholder' => 'JOB-2026-001'],
                'interview_date' => ['label' => 'Interview date', 'placeholder' => '25 November 2026'],
                'interview_time' => ['label' => 'Interview time', 'placeholder' => '10:00 AM'],
                'interview_location' => ['label' => 'Interview location', 'placeholder' => 'Head Office / Google Meet'],
                'interview_type' => ['label' => 'Interview format', 'placeholder' => 'Video call'],
                'interviewer' => ['label' => 'Interviewer', 'placeholder' => 'Hiring Manager'],
                'notes' => ['label' => 'Notes', 'placeholder' => 'Optional notes', 'textarea' => true],
                'message' => ['label' => 'Message text', 'placeholder' => 'Used for the {message} token', 'textarea' => true],
            ],
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'audience' => ['required', 'in:manual,candidate,candidates,all_candidates'],
            'email' => ['nullable', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'candidate_id' => ['nullable', 'integer', 'exists:candidates,id'],
            'candidate_ids' => ['required_if:audience,candidates', 'array'],
            'candidate_ids.*' => ['integer', 'exists:candidates,id'],
            'job_category_id' => ['nullable', 'integer', 'exists:job_categories,id'],
            'location' => ['nullable', 'string', 'max:150'],
            'job_title' => ['nullable', 'string', 'max:200'],
            'job_reference' => ['nullable', 'string', 'max:100'],
            'interview_date' => ['nullable', 'string', 'max:100'],
            'interview_time' => ['nullable', 'string', 'max:100'],
            'interview_location' => ['nullable', 'string', 'max:200'],
            'interview_type' => ['nullable', 'string', 'max:100'],
            'interviewer' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'template_key' => ['required', 'string', 'max:80'],
            'email_type' => ['nullable', 'string', 'max:30'],
            'application_id' => ['nullable', 'integer', 'exists:applications,id'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:20000'],
            'message' => ['nullable', 'string', 'max:20000'],
        ]);

        $result = $this->communicationService->send($data);

        return back()->with('status', sprintf(
            'Communication processed: %d sent, %d skipped, %d failed.',
            $result['sent'],
            $result['skipped'],
            $result['failed']
        ));
    }

    public function reminders(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'application_ids' => ['required', 'array', 'min:1'],
            'application_ids.*' => ['integer', 'exists:applications,id'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:20000'],
        ]);

        $result = $this->communicationService->sendReminders($data);

        return back()->with('status', sprintf(
            'Reminders processed: %d sent, %d skipped, %d failed.',
            $result['sent'],
            $result['skipped'],
            $result['failed']
        ));
    }

    private function candidateOptions(): array
    {
        return Candidate::query()
            ->with('user')
            ->whereHas('user')
            ->notArchived()
            ->limit(500)
            ->get()
            ->mapWithKeys(fn (Candidate $candidate) => [
                $candidate->id => trim(($candidate->user?->name ?? $candidate->candidate_id).' — '.$candidate->user?->email, ' —'),
            ])
            ->all();
    }

    private function applicationOptions(): array
    {
        return Application::query()
            ->with(['candidate.user', 'job'])
            ->limit(300)
            ->get()
            ->mapWithKeys(fn (Application $application) => [
                $application->id => $application->application_id.' — '
                    .($application->candidate?->user?->name ?? 'Unknown candidate')
                    .' — '.($application->job?->title ?? 'Unknown job'),
            ])
            ->all();
    }
}
