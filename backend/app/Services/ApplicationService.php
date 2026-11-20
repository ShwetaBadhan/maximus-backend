<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Job;
use App\Support\EmailTemplates;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApplicationService
{
    public function __construct(
        private readonly EmailService $emailService,
        private readonly AuditService $auditService,
    ) {
    }

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Application::query()
            ->with([
                'candidate.user',
                'candidate.professionalCategory',
                'job.company',
                'reviewer',
                'latestInterview',
            ])
            ->withCount(['notes', 'interviews']);

        $this->applyFilters($query, $filters);

        $sort = $filters['sort'] ?? 'latest';
        $direction = strtolower($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        match ($sort) {
            'status' => $query->orderBy('status', $direction),
            'candidate' => $query->join('candidates', 'candidates.id', '=', 'applications.candidate_id')
                ->join('users', 'users.id', '=', 'candidates.user_id')
                ->orderBy('users.name', $direction)
                ->select('applications.*'),
            'application' => $query->orderBy('application_id', $direction),
            default => $query->orderBy('created_at', $direction),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    public function export(array $filters = [], array $ids = []): string
    {
        $query = Application::query()->with([
            'candidate.user',
            'job.company',
            'job.employmentType',
            'reviewer',
        ]);

        if ($ids !== []) {
            $query->whereIn('id', $ids);
        }

        $this->applyFilters($query, $filters);

        $rows = $query->orderByDesc('created_at')->get();

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, [
            'Application ID', 'Candidate', 'Email', 'Job ID', 'Job Title', 'Company',
            'Status', 'Applied At', 'Status Updated At', 'Reviewer',
        ]);

        foreach ($rows as $application) {
            fputcsv($handle, [
                $application->application_id,
                $application->candidate?->user?->name,
                $application->candidate?->user?->email,
                $application->job?->job_id,
                $application->job?->title,
                $application->job?->company?->name,
                $application->status?->label(),
                $application->created_at?->toIso8601String(),
                $application->status_updated_at?->toIso8601String(),
                $application->reviewer?->name,
            ]);
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return "\xEF\xBB\xBF".$content;
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('application_id', 'like', "%{$search}%")
                    ->orWhere('job_id', 'like', "%{$search}%")
                    ->orWhere('candidate_id', 'like', "%{$search}%")
                    ->orWhereHas('candidate.user', function ($user) use ($search) {
                        $user->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('job', function ($job) use ($search) {
                        $job->where('job_id', 'like', "%{$search}%")
                            ->orWhere('title', 'like', "%{$search}%");
                    });
            });
        }

        if (filled($filters['application_id'] ?? null)) {
            $query->where('application_id', $filters['application_id']);
        }

        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }

        if (filled($filters['job_id'] ?? null)) {
            $query->where('job_id', $filters['job_id']);
        }

        if (filled($filters['candidate_id'] ?? null)) {
            $query->where('candidate_id', $filters['candidate_id']);
        }

        if (filled($filters['company_id'] ?? null)) {
            $query->whereHas('job', fn ($job) => $job->where('company_id', $filters['company_id']));
        }

        if (filled($filters['job_category_id'] ?? null)) {
            $query->whereHas('job', fn ($job) => $job->where('job_category_id', $filters['job_category_id']));
        }

        if (filled($filters['location'] ?? null)) {
            $query->whereHas('job', function ($job) use ($filters) {
                $job->where('location', 'like', '%'.$filters['location'].'%')
                    ->orWhere('city', 'like', '%'.$filters['location'].'%');
            });
        }

        if (filled($filters['date_from'] ?? null)) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (filled($filters['date_to'] ?? null)) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (($filters['trashed'] ?? null) === 'only') {
            $query->onlyTrashed();
        }
    }

    public function find(Application $application): Application
    {
        return $application->load([
            'candidate.user',
            'candidate.professionalCategory',
            'candidate.educations',
            'candidate.experiences.employmentType',
            'candidate.skills',
            'candidate.certifications',
            'candidate.languages',
            'job.company',
            'job.employmentType',
            'job.category',
            'reviewer',
            'histories.changedBy',
            'notes.admin',
            'interviews.interviewer',
            'interviews.creator',
        ]);
    }

    public function create(array $data): Application
    {
        $candidate = Candidate::query()->with('user')->findOrFail($data['candidate_id']);
        $job = Job::query()->findOrFail($data['job_id']);

        if (blank($candidate->cv_path)) {
            throw ValidationException::withMessages([
                'candidate_id' => 'The candidate must have a CV before an application can be created.',
            ]);
        }

        $existing = Application::query()
            ->where('candidate_id', $candidate->id)
            ->where('job_id', $job->id)
            ->where('status', '!=', ApplicationStatus::Withdrawn->value)
            ->exists();

        if ($existing) {
            throw ValidationException::withMessages([
                'candidate_id' => 'This candidate already has an active application for the selected job.',
            ]);
        }

        return DB::transaction(function () use ($data, $candidate, $job) {
            $snapshotPath = 'applications/'.$candidate->id.'/'.Str::uuid().'.'.pathinfo($candidate->cv_path, PATHINFO_EXTENSION);

            Storage::disk(config('maximus.cv.disk'))->copy($candidate->cv_path, $snapshotPath);

            $application = Application::query()->create([
                'job_id' => $job->id,
                'candidate_id' => $candidate->id,
                'cv_snapshot_path' => $snapshotPath,
                'cv_original_name' => $candidate->cv_original_name ?? 'cv.pdf',
                'cover_letter' => $data['cover_letter'] ?? null,
                'additional_information' => $data['additional_information'] ?? null,
                'status' => $data['status'] ?? ApplicationStatus::Applied->value,
                'status_updated_at' => now(),
                'reviewed_by' => auth()->id(),
            ]);

            $this->recordHistory($application, null, $application->status, 'Application created by administrator.');

            $this->auditService->log('application.created', $application, 'Application created', [
                'job_id' => $job->id,
                'candidate_id' => $candidate->id,
            ]);

            return $this->find($application);
        });
    }

    public function update(Application $application, array $data): Application
    {
        $application->update([
            'cover_letter' => $data['cover_letter'] ?? $application->cover_letter,
            'additional_information' => $data['additional_information'] ?? $application->additional_information,
            'reviewed_by' => auth()->id(),
        ]);

        return $this->find($application->refresh());
    }

    public function updateStatus(Application $application, ApplicationStatus $status, ?string $note = null): Application
    {
        if ($application->status === $status) {
            return $this->find($application);
        }

        if (! $application->status->canTransitionTo($status)) {
            throw ValidationException::withMessages([
                'status' => "Cannot move an application from {$application->status->label()} to {$status->label()}.",
            ]);
        }

        return DB::transaction(function () use ($application, $status, $note) {
            $from = $application->status;

            $application->forceFill([
                'status' => $status->value,
                'status_updated_at' => now(),
                'reviewed_by' => auth()->id(),
            ])->save();

            $this->recordHistory($application, $from, $status, $note);

            $this->sendStatusEmail($application->refresh(), $status);

            $this->auditService->log('application.status_changed', $application, "Application moved from {$from->label()} to {$status->label()}", [
                'from' => $from->value,
                'to' => $status->value,
            ]);

            return $this->find($application->refresh());
        });
    }

    public function addNote(Application $application, string $note): Application
    {
        $application->notes()->create([
            'admin_id' => auth()->id(),
            'note' => $note,
        ]);

        $this->auditService->log('application.note_added', $application, 'Internal note added');

        return $this->find($application->refresh());
    }

    public function delete(Application $application): void
    {
        $application->delete();

        $this->auditService->log('application.deleted', $application, 'Application deleted');
    }

    public function restore(int $applicationId): Application
    {
        $application = Application::query()->onlyTrashed()->findOrFail($applicationId);
        $application->restore();

        $this->auditService->log('application.restored', $application, 'Application restored');

        return $this->find($application);
    }

    private function recordHistory(
        Application $application,
        ?ApplicationStatus $from,
        ApplicationStatus $to,
        ?string $note = null
    ): void {
        $application->histories()->create([
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'note' => $note,
            'changed_by' => auth()->id(),
        ]);
    }

    private function sendStatusEmail(Application $application, ApplicationStatus $status): void
    {
        $candidateUser = $application->candidate?->user;

        if ($candidateUser === null) {
            return;
        }

        $data = [
            'job_title' => $application->job?->title,
            'portal_url' => route('applications.index'),
        ];

        $template = match ($status) {
            ApplicationStatus::Shortlisted => EmailTemplates::APPLICATION_SHORTLISTED,
            ApplicationStatus::Selected => EmailTemplates::APPLICATION_SELECTED,
            ApplicationStatus::Rejected => EmailTemplates::APPLICATION_REJECTED,
            default => null,
        };

        if ($template === null) {
            return;
        }

        $this->emailService->queue($template, $candidateUser, $data, $application);
    }
}
