<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\InterviewType;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\User;
use App\Services\ApplicationService;
use App\Services\AuditService;
use App\Services\CommunicationService;
use App\Services\InterviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ApplicationController extends Controller
{
    public function __construct(
        private readonly ApplicationService $applicationService,
        private readonly CommunicationService $communicationService,
        private readonly InterviewService $interviewService,
        private readonly AuditService $auditService,
    ) {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'application_id' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', Rule::enum(ApplicationStatus::class)],
            'job_id' => ['nullable', 'integer'],
            'candidate_id' => ['nullable', 'integer'],
            'company_id' => ['nullable', 'integer'],
            'job_category_id' => ['nullable', 'integer'],
            'location' => ['nullable', 'string', 'max:150'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'trashed' => ['nullable', 'in:only'],
            'sort' => ['nullable', 'in:latest,status,candidate,application'],
            'direction' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return view('admin.applications.index', [
            'applications' => $this->applicationService->paginate($filters, (int) ($filters['per_page'] ?? 15)),
            'statuses' => ApplicationStatus::cases(),
            'categories' => JobCategory::query()->orderBy('name')->get(),
            'companies' => Company::query()->orderBy('name')->get(['id', 'company_id', 'name']),
            'jobs' => Job::query()->with('company')->orderBy('title')->get(['id', 'job_id', 'title', 'company_id']),
            'interviewTypes' => $this->interviewTypes(),
            'interviewers' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'filters' => $filters,
        ]);
    }

    public function export(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'application_id' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', Rule::enum(ApplicationStatus::class)],
            'job_id' => ['nullable', 'integer'],
            'candidate_id' => ['nullable', 'integer'],
            'company_id' => ['nullable', 'integer'],
            'job_category_id' => ['nullable', 'integer'],
            'location' => ['nullable', 'string', 'max:150'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer'],
        ]);

        $csv = $this->applicationService->export($filters, $filters['ids'] ?? []);

        $this->auditService->log('application.exported', null, 'Application CSV export completed', [
            'filters' => $filters,
        ]);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="applications-export.csv"',
        ]);
    }

    public function create(): View
    {
        return view('admin.applications.create', [
            'application' => new Application([
                'status' => ApplicationStatus::Applied->value,
            ]),
            'mode' => 'create',
            'candidates' => $this->candidateOptions(),
            'jobs' => $this->jobOptions(),
            'statuses' => ApplicationStatus::cases(),
            'sources' => $this->sources(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateApplication($request);
        $data['additional_information'] = $this->mergeSource(
            $data['additional_information'] ?? null,
            $data['source'] ?? null
        );
        unset($data['source']);

        $application = $this->applicationService->create($data);
        $this->auditService->log('application.created', $application, 'Application created');

        return redirect()->route('admin.applications.show', $application)
            ->with('status', 'Application created.')
            ->with('success', 'Application created.');
    }

    public function edit(Application $application): View
    {
        $application = $this->applicationService->find($application);

        return view('admin.applications.edit', [
            'application' => $application,
            'mode' => 'edit',
            'candidates' => $this->candidateOptions(),
            'jobs' => $this->jobOptions(),
            'statuses' => ApplicationStatus::cases(),
            'sources' => $this->sources(),
            'source' => $this->extractSource($application->additional_information),
            'additionalInformation' => $this->withoutSource($application->additional_information),
        ]);
    }

    public function update(Request $request, Application $application): RedirectResponse
    {
        $data = $this->validateApplication($request, $application);

        $source = array_key_exists('source', $data) ? $data['source'] : $this->extractSource($application->additional_information);
        $data['additional_information'] = $this->mergeSource(
            $data['additional_information'] ?? $application->additional_information,
            $source
        );
        unset($data['source']);

        $application = $this->applicationService->update($application, $data);

        if (isset($data['status']) && ApplicationStatus::from($data['status']) !== $application->status) {
            $target = ApplicationStatus::from($data['status']);

            abort_unless(
                $this->canMoveTo($request->user(), $target),
                403,
                'You do not have permission to move an application to this status.'
            );

            $application = $this->applicationService->updateStatus(
                $application,
                $target,
                'Status updated from the application edit form.'
            );
        }

        $this->auditService->log('application.updated', $application, 'Application updated');

        return redirect()->route('admin.applications.show', $application)
            ->with('status', 'Application updated.')
            ->with('success', 'Application updated.');
    }

    public function destroy(Application $application): RedirectResponse
    {
        $this->applicationService->delete($application);

        return redirect()->route('admin.applications.index')
            ->with('status', 'Application deleted.')
            ->with('success', 'Application deleted.');
    }

    public function restore(int $application): RedirectResponse
    {
        $restored = $this->applicationService->restore($application);
        $this->auditService->log('application.restored', $restored, 'Application restored');

        return redirect()->route('admin.applications.show', $restored)
            ->with('status', 'Application restored.')
            ->with('success', 'Application restored.');
    }

    public function bulkReminders(Request $request): RedirectResponse
    {
        $request->merge([
            'ids' => $request->input('ids', $request->input('application_ids', [])),
        ]);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:applications,id'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:20000'],
        ]);
        $data['application_ids'] = $data['ids'];

        $result = $this->communicationService->sendReminders($data);

        return back()->with('status', sprintf(
            'Reminders processed: %d sent, %d skipped, %d failed.',
            $result['sent'],
            $result['skipped'],
            $result['failed']
        ));
    }

    public function bulkInterviews(Request $request): RedirectResponse
    {
        $request->merge([
            'ids' => $request->input('ids', $request->input('application_ids', [])),
        ]);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:applications,id'],
            'interview_date' => ['required', 'date'],
            'interview_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:600'],
            'type' => ['nullable', Rule::enum(InterviewType::class)],
            'interviewer_ids' => ['nullable', 'array'],
            'interviewer_ids.*' => ['integer', 'exists:users,id'],
            'interviewer_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'interviewer_name' => ['nullable', 'string', 'max:150'],
            'interviewer_email' => ['nullable', 'email', 'max:255'],
            'meeting_link' => ['nullable', 'url', 'max:500'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'notify' => ['nullable', 'boolean'],
        ]);
        $data['application_ids'] = $data['ids'];

        $result = $this->interviewService->bulkCreate($data);

        return back()->with('status', sprintf(
            'Interviews processed: %d created, %d skipped, %d failed.',
            $result['created'],
            $result['skipped'],
            $result['failed']
        ));
    }

    public function show(Request $request, Application $application): View
    {
        $application = $this->applicationService->find($application);

        $statusOptions = collect($application->status?->allowedTransitions() ?? [])
            ->filter(fn (ApplicationStatus $status) => $this->canMoveTo($request->user(), $status))
            ->map(fn (ApplicationStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ])
            ->values();

        return view('admin.applications.show', [
            'application' => $application,
            'statusOptions' => $statusOptions,
            'statuses' => ApplicationStatus::cases(),
            'interviewTypes' => $this->interviewTypes(),
            'interviewers' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function updateStatus(Request $request, Application $application): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ApplicationStatus::class)],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $target = ApplicationStatus::from($data['status']);

        abort_unless(
            $this->canMoveTo($request->user(), $target),
            403,
            'You do not have permission to move an application to this status.'
        );

        $this->applicationService->updateStatus($application, $target, $data['note'] ?? null);

        return back()->with('status', 'Application status updated.')->with('success', 'Application status updated.');
    }

    public function storeNote(Request $request, Application $application): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:5000'],
        ]);

        $this->applicationService->addNote($application, $data['note']);

        return back()->with('status', 'Note added.')->with('success', 'Note added.');
    }

    public function downloadCv(Application $application)
    {
        $disk = Storage::disk(config('maximus.cv.disk'));

        if (blank($application->cv_snapshot_path) || ! $disk->exists($application->cv_snapshot_path)) {
            abort(404, 'The application CV snapshot could not be found.');
        }

        $this->auditService->log('application.cv_downloaded', $application, 'Application CV downloaded');

        return $disk->download(
            $application->cv_snapshot_path,
            $application->cv_original_name ?: 'application-cv.pdf'
        );
    }

    private function canMoveTo(User $user, ApplicationStatus $status): bool
    {
        $requiredPermission = match ($status) {
            ApplicationStatus::Shortlisted,
            ApplicationStatus::Interview,
            ApplicationStatus::Selected => 'applications.shortlist',
            ApplicationStatus::Rejected => 'applications.reject',
            default => null,
        };

        return $requiredPermission === null
            || $user->hasAnyPermission([$requiredPermission, 'applications.manage']);
    }

    private function validateApplication(Request $request, ?Application $application = null): array
    {
        return $request->validate([
            'candidate_id' => [$application === null ? 'required' : 'sometimes', 'integer', 'exists:candidates,id'],
            'job_id' => [$application === null ? 'required' : 'sometimes', 'integer', 'exists:jobs,id'],
            'cover_letter' => ['nullable', 'string', 'max:10000'],
            'additional_information' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', Rule::enum(ApplicationStatus::class)],
            'source' => ['nullable', 'string', 'max:100'],
        ]);
    }

    private function candidateOptions()
    {
        return Candidate::query()
            ->with(['user', 'professionalCategory'])
            ->orderBy('id')
            ->get()
            ->map(fn (Candidate $candidate) => [
                'id' => $candidate->id,
                'candidate_id' => $candidate->candidate_id,
                'name' => $candidate->user?->name ?? 'Unknown candidate',
                'email' => $candidate->user?->email,
                'category' => $candidate->professionalCategory?->name,
                'has_cv' => $candidate->hasCv(),
            ])
            ->all();
    }

    private function jobOptions()
    {
        return Job::query()
            ->with('company')
            ->orderBy('title')
            ->get()
            ->map(fn (Job $job) => [
                'id' => $job->id,
                'job_id' => $job->job_id,
                'title' => $job->title,
                'company' => $job->company?->name,
            ])
            ->all();
    }

    private function interviewTypes(): array
    {
        return collect(InterviewType::cases())
            ->mapWithKeys(fn (InterviewType $type) => [$type->value => $type->label()])
            ->all();
    }

    private function sources(): array
    {
        return [
            'Portal' => 'Portal',
            'Referral' => 'Referral',
            'Career Fair' => 'Career Fair',
            'Job Board' => 'Job Board',
            'Recruiter' => 'Recruiter',
            'Other' => 'Other',
        ];
    }

    private function mergeSource(?string $additionalInformation, ?string $source): ?string
    {
        $body = $this->withoutSource($additionalInformation);
        $source = $source === null ? null : trim($source);

        if ($source === null || $source === '') {
            return $body;
        }

        return 'Source: '.$source.($body !== null && $body !== '' ? "\n\n".$body : '');
    }

    private function extractSource(?string $additionalInformation): ?string
    {
        if ($additionalInformation === null || ! str_starts_with($additionalInformation, 'Source: ')) {
            return null;
        }

        $firstLine = strtok($additionalInformation, "\n");

        return $firstLine === false ? null : trim(substr($firstLine, strlen('Source: ')));
    }

    private function withoutSource(?string $additionalInformation): ?string
    {
        if ($additionalInformation === null || ! str_starts_with($additionalInformation, 'Source: ')) {
            return $additionalInformation;
        }

        $body = preg_replace('/^Source:.*(?:\R+|$)/u', '', $additionalInformation, 1);

        return $body === null ? null : ltrim($body, "\r\n");
    }
}
