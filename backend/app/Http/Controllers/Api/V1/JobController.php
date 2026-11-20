<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\JobDetailResource;
use App\Http\Resources\JobSummaryResource;
use App\Models\EmploymentType;
use App\Models\ExperienceLevel;
use App\Models\Industry;
use App\Models\Job;
use App\Models\JobCategory;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JobController extends Controller
{
    private const RELATIONS = ['company.industries', 'industry', 'category', 'employmentType', 'experienceLevel'];

    public function index(Request $request): JsonResponse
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
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Job::query()->published()->with(self::RELATIONS);

        $this->applyFilters($query, $filters);
        $this->applySort($query, $filters['sort'] ?? 'latest');

        $perPage = (int) ($filters['per_page'] ?? 15);
        $jobs = $query->paginate($perPage);

        return ApiResponse::paginated(
            $jobs,
            JobSummaryResource::collection($jobs->items())
        );
    }

    public function facets(): JsonResponse
    {
        $base = Job::query()->published();

        $industries = $this->facetCounts(
            clone $base,
            'industry_id',
            Industry::query()->get(),
            'sort_order'
        );

        $categories = $this->facetCounts(
            clone $base,
            'job_category_id',
            JobCategory::query()->get(),
            'sort_order'
        );

        $employmentTypes = $this->facetCounts(
            clone $base,
            'employment_type_id',
            EmploymentType::query()->get(),
            'sort_order'
        );

        $experienceLevels = $this->facetCounts(
            clone $base,
            'experience_level_id',
            ExperienceLevel::query()->get(),
            'sort_order'
        );

        $now = now();

        return ApiResponse::success([
            'total' => (clone $base)->count(),
            'industries' => $industries,
            'job_categories' => $categories,
            'employment_types' => $employmentTypes,
            'experience_levels' => $experienceLevels,
            'salary' => [
                'min' => (clone $base)->whereNotNull('salary_min')->min('salary_min'),
                'max' => (clone $base)->whereNotNull('salary_max')->max('salary_max'),
            ],
            'date_posted' => [
                '24h' => (clone $base)->where('published_at', '>=', $now->copy()->subDay())->count(),
                '7d' => (clone $base)->where('published_at', '>=', $now->copy()->subDays(7))->count(),
                '30d' => (clone $base)->where('published_at', '>=', $now->copy()->subDays(30))->count(),
            ],
        ]);
    }

    public function show(Request $request, string $slug): JsonResponse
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

        return ApiResponse::success(new JobDetailResource($job));
    }

    public function similar(string $slug): JsonResponse
    {
        $job = Job::query()
            ->whereIn('status', [JobStatus::Published->value, JobStatus::Closed->value])
            ->where('slug', $slug)
            ->firstOrFail();

        $jobs = Job::query()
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

        return ApiResponse::success(JobSummaryResource::collection($jobs));
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        $query
            ->when($filters['keyword'] ?? null, function (Builder $q, $keyword) {
                $q->where(function (Builder $inner) use ($keyword) {
                    $inner->whereFullText(['title', 'description', 'requirements'], $keyword)
                        ->orWhere('title', 'like', '%'.$keyword.'%')
                        ->orWhere('description', 'like', '%'.$keyword.'%')
                        ->orWhere('requirements', 'like', '%'.$keyword.'%');
                });
            })
            ->when($filters['location'] ?? null, function (Builder $q, $location) {
                $q->where(function (Builder $inner) use ($location) {
                    $inner->where('location', 'like', '%'.$location.'%')
                        ->orWhere('city', 'like', '%'.$location.'%')
                        ->orWhere('country', 'like', '%'.$location.'%');
                });
            })
            ->when($filters['industry_id'] ?? null, fn (Builder $q, $id) => $q->where('industry_id', $id))
            ->when($filters['job_category_id'] ?? null, fn (Builder $q, $id) => $q->where('job_category_id', $id))
            ->when($filters['experience_level_id'] ?? null, fn (Builder $q, $id) => $q->where('experience_level_id', $id))
            ->when($filters['employment_type_id'] ?? null, fn (Builder $q, $id) => $q->where('employment_type_id', $id))
            ->when($filters['salary_min'] ?? null, function (Builder $q, $value) {
                $q->where(function (Builder $inner) use ($value) {
                    $inner->where('salary_max', '>=', $value)
                        ->orWhere(function (Builder $fallback) use ($value) {
                            $fallback->whereNull('salary_max')->where('salary_min', '>=', $value);
                        });
                });
            })
            ->when($filters['salary_max'] ?? null, fn (Builder $q, $value) => $q->where('salary_min', '<=', $value))
            ->when($filters['is_featured'] ?? null, fn (Builder $q, $value) => $q->where('is_featured', (bool) $value))
            ->when($filters['date_posted'] ?? null, function (Builder $q, $period) {
                $cutoff = match ($period) {
                    '24h' => now()->subDay(),
                    '7d' => now()->subDays(7),
                    '30d' => now()->subDays(30),
                    default => null,
                };

                if ($cutoff !== null) {
                    $q->where('published_at', '>=', $cutoff);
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

    private function facetCounts(Builder $base, string $column, $items, string $orderColumn): array
    {
        $counts = (clone $base)
            ->whereNotNull($column)
            ->selectRaw($column.', COUNT(*) as aggregate')
            ->groupBy($column)
            ->pluck('aggregate', $column);

        return $items
            ->sortBy($orderColumn)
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
