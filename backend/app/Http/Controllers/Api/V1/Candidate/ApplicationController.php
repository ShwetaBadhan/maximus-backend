<?php

namespace App\Http\Controllers\Api\V1\Candidate;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\CandidateApplicationResource;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Interview;
use App\Models\Job;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    private const JOB_RELATIONS = ['job.company', 'job.employmentType', 'job.category', 'job.experienceLevel'];

    public function index(Request $request): JsonResponse
    {
        $candidate = $this->candidate($request);

        if (! $candidate) {
            return $this->notACandidate();
        }

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(ApplicationStatus::class)],
            'search' => ['nullable', 'string', 'max:150'],
            'sort' => ['nullable', 'in:latest,oldest,status'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Application::query()
            ->where('candidate_id', $candidate->id)
            ->with(self::JOB_RELATIONS)
            ->with(['latestInterview'])
            ->withCount('interviews');

        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }

        if (filled($filters['search'] ?? null)) {
            $search = trim($filters['search']);
            $query->whereHas('job', function ($builder) use ($search) {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        match ($filters['sort'] ?? 'latest') {
            'oldest' => $query->oldest('created_at'),
            'status' => $query->orderBy('status'),
            default => $query->latest('created_at'),
        };

        $query->orderByDesc('id');

        $applications = $query->paginate((int) ($filters['per_page'] ?? 10))->withQueryString();

        return ApiResponse::paginated(
            $applications,
            CandidateApplicationResource::collection($applications->items())
        );
    }

    public function summary(Request $request): JsonResponse
    {
        $candidate = $this->candidate($request);

        if (! $candidate) {
            return $this->notACandidate();
        }

        $counts = Application::query()
            ->where('candidate_id', $candidate->id)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $byStatus = collect(ApplicationStatus::cases())
            ->mapWithKeys(fn (ApplicationStatus $status) => [
                $status->value => (int) ($counts[$status->value] ?? 0),
            ])
            ->all();

        $active = collect([
            ApplicationStatus::Applied,
            ApplicationStatus::UnderReview,
            ApplicationStatus::Shortlisted,
            ApplicationStatus::Interview,
        ])->sum(fn (ApplicationStatus $status) => $byStatus[$status->value]);

        $upcomingInterviews = Interview::query()
            ->whereHas('application', fn ($query) => $query->where('candidate_id', $candidate->id))
            ->upcoming()
            ->count();

        return ApiResponse::success([
            'total' => array_sum($byStatus),
            'active' => $active,
            'offers' => $byStatus[ApplicationStatus::Selected->value],
            'rejected' => $byStatus[ApplicationStatus::Rejected->value],
            'withdrawn' => $byStatus[ApplicationStatus::Withdrawn->value],
            'upcoming_interviews' => $upcomingInterviews,
            'by_status' => $byStatus,
        ]);
    }

    public function show(Request $request, Application $application): JsonResponse
    {
        $candidate = $this->candidate($request);

        if (! $candidate) {
            return $this->notACandidate();
        }

        if ($application->candidate_id !== $candidate->id) {
            abort(404);
        }

        $application->load([
            ...self::JOB_RELATIONS,
            'latestInterview',
            'interviews',
            'histories',
        ]);

        return ApiResponse::success(new CandidateApplicationResource($application));
    }

    public function withdraw(Request $request, Application $application): JsonResponse
    {
        $candidate = $this->candidate($request);

        if (! $candidate) {
            return $this->notACandidate();
        }

        if ($application->candidate_id !== $candidate->id) {
            abort(404);
        }

        if (! $application->canTransitionTo(ApplicationStatus::Withdrawn)) {
            return ApiResponse::error(
                'CANNOT_WITHDRAW',
                'This application can no longer be withdrawn.',
                422
            );
        }

        DB::transaction(function () use ($application) {
            $from = $application->status;

            $application->forceFill([
                'status' => ApplicationStatus::Withdrawn->value,
                'status_updated_at' => now(),
            ])->save();

            $application->histories()->create([
                'from_status' => $from?->value,
                'to_status' => ApplicationStatus::Withdrawn->value,
                'note' => 'Application withdrawn by candidate.',
                'changed_by' => auth()->id(),
            ]);
        });

        $application->load([...self::JOB_RELATIONS, 'latestInterview', 'interviews', 'histories']);

        return ApiResponse::success(
            new CandidateApplicationResource($application),
            'Application withdrawn.'
        );
    }

    public function store(Request $request, string $slug): JsonResponse
    {
        $candidate = $this->candidate($request);

        if (! $candidate) {
            return $this->notACandidate();
        }

        $job = Job::query()
            ->where('slug', $slug)
            ->firstOrFail();

        if (! $job->isOpen()) {
            return ApiResponse::error('JOB_CLOSED', 'Applications are closed for this job.', 422);
        }

        if (blank($candidate->cv_path)) {
            return ApiResponse::error('CV_REQUIRED', 'Please upload your CV before applying.', 422);
        }

        $existing = Application::query()
            ->where('job_id', $job->id)
            ->where('candidate_id', $candidate->id)
            ->where('status', '!=', ApplicationStatus::Withdrawn->value)
            ->exists();

        if ($existing) {
            return ApiResponse::error('ALREADY_APPLIED', 'You have already applied for this job.', 422);
        }

        $data = $request->validate([
            'cover_letter' => ['nullable', 'string', 'max:10000'],
            'additional_information' => ['nullable', 'string', 'max:5000'],
        ]);

        $application = DB::transaction(function () use ($candidate, $job, $data) {
            $extension = pathinfo((string) $candidate->cv_path, PATHINFO_EXTENSION) ?: 'pdf';
            $snapshotPath = 'applications/'.$candidate->id.'/'.Str::uuid().'.'.$extension;

            Storage::disk(config('maximus.cv.disk'))->copy($candidate->cv_path, $snapshotPath);

            $application = Application::query()->create([
                'job_id' => $job->id,
                'candidate_id' => $candidate->id,
                'cv_snapshot_path' => $snapshotPath,
                'cv_original_name' => $candidate->cv_original_name ?? 'cv.pdf',
                'cover_letter' => $data['cover_letter'] ?? null,
                'additional_information' => $data['additional_information'] ?? null,
                'status' => ApplicationStatus::Applied->value,
                'status_updated_at' => now(),
            ]);

            $application->histories()->create([
                'from_status' => null,
                'to_status' => ApplicationStatus::Applied->value,
                'note' => 'Application submitted by candidate.',
                'changed_by' => null,
            ]);

            return $application;
        });

        return ApiResponse::success([
            'id' => $application->id,
            'status' => $application->status->value,
        ], 'Application submitted successfully.', 201);
    }

    private function candidate(Request $request): ?Candidate
    {
        return $request->user()?->candidate;
    }

    private function notACandidate(): JsonResponse
    {
        return ApiResponse::error('FORBIDDEN', 'Only candidates can access applications.', 403);
    }
}
