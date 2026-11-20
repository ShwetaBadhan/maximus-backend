<?php

namespace App\Http\Controllers\Web;

use App\Enums\ApplicationStatus;
use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\EmploymentType;
use App\Models\ExperienceLevel;
use App\Models\Industry;
use App\Models\Job;
use App\Models\JobCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobController extends Controller
{
    private const RELATIONS = ['company.industries', 'industry', 'category', 'employmentType', 'experienceLevel'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'keyword' => ['nullable', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:150'],
            'industry_id' => ['nullable', 'integer'],
            'job_category_id' => ['nullable', 'integer'],
            'experience_level_id' => ['nullable', 'integer'],
            'employment_type_id' => ['nullable', 'integer'],
            'salary_min' => ['nullable', 'numeric', 'min:0'],
            'salary_max' => ['nullable', 'numeric', 'min:0'],
            'date_posted' => ['nullable', 'in:24h,7d,30d,all'],
            'is_featured' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:latest,salary_high,salary_low,deadline'],
        ]);

        $query = Job::query()->published()->with(self::RELATIONS);

        $this->applyFilters($query, $filters);
        $this->applySort($query, $filters['sort'] ?? 'latest');

        $jobs = $query->paginate(12)->withQueryString();

        return view('public.jobs.index', [
            'jobs' => $jobs,
            'facets' => $this->facets(),
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $job = Job::query()
            ->with(self::RELATIONS)
            ->whereIn('status', [JobStatus::Published->value, JobStatus::Closed->value])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where('slug', $slug)
            ->firstOrFail();

        $job->increment('views_count');
        $job->refresh();
        $job->load(self::RELATIONS);

        $similar = Job::query()
            ->published()
            ->with(self::RELATIONS)
            ->whereKeyNot($job->id)
            ->where(function (Builder $query) use ($job) {
                if ($job->job_category_id !== null) {
                    $query->orWhere('job_category_id', $job->job_category_id);
                }

                if ($job->industry_id !== null) {
                    $query->orWhere('industry_id', $job->industry_id);
                }
            })
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();

        return view('public.jobs.show', [
            'job' => $job,
            'similarJobs' => $similar,
            'applyState' => $this->applyState($job, $request),
        ]);
    }

    /**
     * @return array{can_apply: bool, reason: ?string, existing_application_id: ?int}
     */
    private function applyState(Job $job, Request $request): array
    {
        $user = $request->user();
        $candidate = $user?->isCandidate() ? $user->candidate : null;

        if ($candidate === null) {
            return [
                'can_apply' => false,
                'reason' => 'guest',
                'existing_application_id' => null,
            ];
        }

        $existing = Application::query()
            ->where('job_id', $job->id)
            ->where('candidate_id', $candidate->id)
            ->where('status', '!=', ApplicationStatus::Withdrawn->value)
            ->first();

        $reason = match (true) {
            $existing !== null => 'already_applied',
            ! $job->isOpen() => 'job_closed',
            ! $candidate->hasCv() => 'cv_required',
            default => null,
        };

        return [
            'can_apply' => $reason === null,
            'reason' => $reason,
            'existing_application_id' => $existing?->id,
        ];
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        $query
            ->when($filters['keyword'] ?? null, function (Builder $query, string $keyword) {
                $query->where(function (Builder $inner) use ($keyword) {
                    $inner->whereFullText(['title', 'description', 'requirements'], $keyword)
                        ->orWhere('title', 'like', '%'.$keyword.'%')
                        ->orWhere('description', 'like', '%'.$keyword.'%')
                        ->orWhere('requirements', 'like', '%'.$keyword.'%');
                });
            })
            ->when($filters['location'] ?? null, function (Builder $query, string $location) {
                $query->where(function (Builder $inner) use ($location) {
                    $inner->where('location', 'like', '%'.$location.'%')
                        ->orWhere('city', 'like', '%'.$location.'%')
                        ->orWhere('country', 'like', '%'.$location.'%');
                });
            })
            ->when($filters['industry_id'] ?? null, fn (Builder $query, $id) => $query->where('industry_id', $id))
            ->when($filters['job_category_id'] ?? null, fn (Builder $query, $id) => $query->where('job_category_id', $id))
            ->when($filters['experience_level_id'] ?? null, fn (Builder $query, $id) => $query->where('experience_level_id', $id))
            ->when($filters['employment_type_id'] ?? null, fn (Builder $query, $id) => $query->where('employment_type_id', $id))
            ->when($filters['salary_min'] ?? null, function (Builder $query, $value) {
                $query->where(function (Builder $inner) use ($value) {
                    $inner->where('salary_max', '>=', $value)
                        ->orWhere(function (Builder $fallback) use ($value) {
                            $fallback->whereNull('salary_max')->where('salary_min', '>=', $value);
                        });
                });
            })
            ->when($filters['salary_max'] ?? null, fn (Builder $query, $value) => $query->where('salary_min', '<=', $value))
            ->when($filters['is_featured'] ?? null, fn (Builder $query, $value) => $query->where('is_featured', (bool) $value))
            ->when($filters['date_posted'] ?? null, function (Builder $query, string $period) {
                $cutoff = match ($period) {
                    '24h' => now()->subDay(),
                    '7d' => now()->subDays(7),
                    '30d' => now()->subDays(30),
                    default => null,
                };

                if ($cutoff !== null) {
                    $query->where('published_at', '>=', $cutoff);
                }
            });
    }

    private function applySort(Builder $query, string $sort): void
    {
        $query->orderByDesc('is_featured');

        match ($sort) {
            'salary_high' => $query->orderByRaw('salary_max IS NULL, salary_max DESC'),
            'salary_low' => $query->orderByRaw('salary_min IS NULL, salary_min ASC'),
            'deadline' => $query->orderByRaw('application_deadline IS NULL, application_deadline ASC'),
            default => $query->orderByDesc('published_at'),
        };

        $query->orderByDesc('id');
    }

    /**
     * @return array{
     *     total: int,
     *     industries: array,
     *     job_categories: array,
     *     employment_types: array,
     *     experience_levels: array
     * }
     */
    private function facets(): array
    {
        $base = Job::query()->published();

        return [
            'total' => (clone $base)->count(),
            'industries' => $this->facetCounts(clone $base, 'industry_id', Industry::query()->get()),
            'job_categories' => $this->facetCounts(clone $base, 'job_category_id', JobCategory::query()->get()),
            'employment_types' => $this->facetCounts(clone $base, 'employment_type_id', EmploymentType::query()->get()),
            'experience_levels' => $this->facetCounts(clone $base, 'experience_level_id', ExperienceLevel::query()->get()),
        ];
    }

    private function facetCounts(Builder $base, string $column, $items): array
    {
        $counts = (clone $base)
            ->whereNotNull($column)
            ->selectRaw($column.', COUNT(*) as aggregate')
            ->groupBy($column)
            ->pluck('aggregate', $column);

        return $items
            ->sortBy(fn ($item) => [$item->sort_order ?? 0, $item->name])
            ->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'count' => (int) ($counts[$item->id] ?? 0),
            ])
            ->filter(fn (array $item) => $item['count'] > 0)
            ->values()
            ->all();
    }
}
