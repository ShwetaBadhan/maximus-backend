<?php

namespace App\Http\Controllers\Web;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Interview;
use App\Models\Job;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CandidateApplicationController extends Controller
{
    private const JOB_RELATIONS = ['job.company', 'job.employmentType', 'job.category', 'job.experienceLevel'];

    public function index(Request $request): View
    {
        $candidate = $this->candidate($request);

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(ApplicationStatus::class)],
            'search' => ['nullable', 'string', 'max:150'],
            'sort' => ['nullable', 'in:latest,oldest,status'],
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

        return view('public.candidate.applications.index', [
            'applications' => $query->paginate(10)->withQueryString(),
            'summary' => $this->summary($candidate),
        ]);
    }

    public function show(Request $request, Application $application): View
    {
        $candidate = $this->candidate($request);

        abort_unless($application->candidate_id === $candidate->id, 404);

        $application->load([
            ...self::JOB_RELATIONS,
            'latestInterview',
            'interviews',
            'histories',
        ]);

        return view('public.candidate.applications.show', [
            'application' => $application,
            'timeline' => $application->histories->sortBy('created_at'),
        ]);
    }

    public function apply(Request $request, string $slug): RedirectResponse
    {
        $candidate = $this->candidate($request);

        $job = Job::query()->where('slug', $slug)->firstOrFail();

        if (! $job->isOpen()) {
            return back()->with('error', 'Applications are closed for this job.');
        }

        if (blank($candidate->cv_path)) {
            return back()->with('error', 'Please upload your CV before applying.');
        }

        $existing = Application::query()
            ->where('job_id', $job->id)
            ->where('candidate_id', $candidate->id)
            ->where('status', '!=', ApplicationStatus::Withdrawn->value)
            ->exists();

        if ($existing) {
            return back()->with('error', 'You have already applied for this job.');
        }

        $data = $request->validate([
            'cover_letter' => ['nullable', 'string', 'max:10000'],
            'additional_information' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($candidate, $job, $data) {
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
        });

        return redirect()
            ->route('jobs.show', $job->slug)
            ->with('success', 'Application submitted successfully.');
    }

    public function withdraw(Request $request, Application $application): RedirectResponse
    {
        $candidate = $this->candidate($request);

        abort_unless($application->candidate_id === $candidate->id, 404);

        if (! $application->canTransitionTo(ApplicationStatus::Withdrawn)) {
            return back()->with('error', 'This application can no longer be withdrawn.');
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

        return back()->with('success', 'Application withdrawn.');
    }

    /**
     * @return array{
     *     total: int,
     *     active: int,
     *     offers: int,
     *     rejected: int,
     *     withdrawn: int,
     *     upcoming_interviews: int,
     *     by_status: array<string, int>
     * }
     */
    private function summary(Candidate $candidate): array
    {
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

        return [
            'total' => array_sum($byStatus),
            'active' => $active,
            'offers' => $byStatus[ApplicationStatus::Selected->value],
            'rejected' => $byStatus[ApplicationStatus::Rejected->value],
            'withdrawn' => $byStatus[ApplicationStatus::Withdrawn->value],
            'upcoming_interviews' => $upcomingInterviews,
            'by_status' => $byStatus,
        ];
    }

    private function candidate(Request $request): Candidate
    {
        $user = $request->user();

        abort_unless($user?->isCandidate(), 403, 'Only candidates can access applications.');

        $candidate = $user->candidate;

        abort_if($candidate === null, 403, 'Only candidates can access applications.');

        return $candidate;
    }
}
