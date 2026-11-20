<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\CompanyStatus;
use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FeatureJobRequest;
use App\Http\Requests\Admin\JobRequest;
use App\Http\Requests\Admin\ScheduleJobRequest;
use App\Http\Resources\AdminJobResource;
use App\Models\Company;
use App\Models\Job;
use App\Services\JobPublicationService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mews\Purifier\Facades\Purifier;

class JobController extends Controller
{
    private const RELATIONS = ['company.industries', 'industry', 'category', 'employmentType', 'experienceLevel'];

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:draft,scheduled,published,closed,archived,all'],
            'keyword' => ['nullable', 'string', 'max:150'],
            'job_category_id' => ['nullable', 'integer'],
            'company_id' => ['nullable', 'integer'],
            'location' => ['nullable', 'string', 'max:150'],
            'work_mode' => ['nullable', 'in:onsite,remote,hybrid'],
            'is_featured' => ['nullable', 'boolean'],
            'deadline_from' => ['nullable', 'date'],
            'deadline_to' => ['nullable', 'date'],
            'sort' => ['nullable', 'in:latest,title,published_at,deadline,status'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Job::query()->with(self::RELATIONS)->withCount('applications');

        $query->when(
            isset($filters['status']) && $filters['status'] !== 'all',
            fn (Builder $q) => $q->where('status', $filters['status'])
        );

        $query->when($filters['keyword'] ?? null, function (Builder $q, $keyword) {
            $q->where(function (Builder $inner) use ($keyword) {
                $inner->where('title', 'like', '%'.$keyword.'%')
                    ->orWhere('location', 'like', '%'.$keyword.'%')
                    ->orWhere('city', 'like', '%'.$keyword.'%');
            });
        });

        $query
            ->when($filters['job_category_id'] ?? null, fn (Builder $q, $id) => $q->where('job_category_id', $id))
            ->when($filters['company_id'] ?? null, fn (Builder $q, $id) => $q->where('company_id', $id))
            ->when($filters['location'] ?? null, fn (Builder $q, $value) => $q->where(function (Builder $inner) use ($value) {
                $inner->where('location', 'like', '%'.$value.'%')
                    ->orWhere('city', 'like', '%'.$value.'%');
            }))
            ->when($filters['work_mode'] ?? null, fn (Builder $q, $value) => $q->where('work_mode', $value))
            ->when($filters['is_featured'] ?? null, fn (Builder $q, $value) => $q->where('is_featured', (bool) $value))
            ->when($filters['deadline_from'] ?? null, fn (Builder $q, $date) => $q->whereDate('application_deadline', '>=', $date))
            ->when($filters['deadline_to'] ?? null, fn (Builder $q, $date) => $q->whereDate('application_deadline', '<=', $date));

        match ($filters['sort'] ?? 'latest') {
            'title' => $query->orderBy('title'),
            'published_at' => $query->orderByDesc('published_at'),
            'deadline' => $query->orderByRaw('application_deadline IS NULL, application_deadline ASC'),
            'status' => $query->orderBy('status'),
            default => $query->orderByDesc('created_at'),
        };

        $jobs = $query->paginate((int) ($filters['per_page'] ?? 15));

        return ApiResponse::paginated(
            $jobs,
            AdminJobResource::collection($jobs->items())
        );
    }

    public function store(JobRequest $request, JobPublicationService $publication): JsonResponse
    {
        $data = $this->sanitize($request->validated());
        $this->assertCompanyAvailable((int) $data['company_id']);
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['status'] = JobStatus::Draft;
        $data['created_by'] = $request->user()->id;

        if (! ($data['is_featured'] ?? false)) {
            $data['featured_until'] = null;
        }

        $job = Job::create($data);
        $publication->recordCreation($job, $request->user()->id);
        $job->load(self::RELATIONS);

        return ApiResponse::success(
            new AdminJobResource($job),
            'Job created as draft.',
            201
        );
    }

    public function show(int $id): JsonResponse
    {
        $job = Job::query()
            ->with([...self::RELATIONS, 'statusHistories.changedBy'])
            ->withCount('applications')
            ->findOrFail($id);

        return ApiResponse::success(new AdminJobResource($job));
    }

    public function update(JobRequest $request, int $id): JsonResponse
    {
        $job = Job::findOrFail($id);
        $data = $this->sanitize($request->validated());

        if ((int) $data['company_id'] !== (int) $job->company_id) {
            $this->assertCompanyAvailable((int) $data['company_id']);
        }

        $data['updated_by'] = $request->user()->id;

        if (array_key_exists('is_featured', $data) && ! $data['is_featured']) {
            $data['featured_until'] = null;
        }

        $job->fill($data);

        if ($job->isDirty('title') && $job->status === JobStatus::Draft) {
            $job->slug = $this->uniqueSlug($data['title'], $job->id);
        }

        $job->save();
        $job->load(self::RELATIONS);

        return ApiResponse::success(new AdminJobResource($job), 'Job updated.');
    }

    public function destroy(int $id): JsonResponse
    {
        $job = Job::findOrFail($id);
        $job->delete();

        return ApiResponse::success(null, 'Job deleted.');
    }

    public function publish(
        Request $request,
        JobPublicationService $publication,
        int $id
    ): JsonResponse {
        $job = Job::findOrFail($id);

        $publication->publish($job, $request->user()->id);

        return ApiResponse::success(new AdminJobResource($job->load(self::RELATIONS)), 'Job published.');
    }

    public function unpublish(
        Request $request,
        JobPublicationService $publication,
        int $id
    ): JsonResponse {
        $job = Job::findOrFail($id);

        $publication->unpublish($job, $request->user()->id);

        return ApiResponse::success(new AdminJobResource($job->load(self::RELATIONS)), 'Job moved to draft.');
    }

    public function schedule(
        ScheduleJobRequest $request,
        JobPublicationService $publication,
        int $id
    ): JsonResponse {
        $job = Job::findOrFail($id);

        $publication->schedule($job, $request->validated('scheduled_at'), $request->user()->id);

        return ApiResponse::success(new AdminJobResource($job->load(self::RELATIONS)), 'Job scheduled.');
    }

    public function feature(FeatureJobRequest $request, int $id): JsonResponse
    {
        $job = Job::findOrFail($id);

        $featured = $request->boolean('is_featured');

        $job->update([
            'is_featured' => $featured,
            'featured_until' => $featured ? $request->validated('featured_until') : null,
            'updated_by' => $request->user()->id,
        ]);

        return ApiResponse::success(
            new AdminJobResource($job->load(self::RELATIONS)),
            $featured ? 'Job featured.' : 'Job unfeatured.'
        );
    }

    public function close(
        Request $request,
        JobPublicationService $publication,
        int $id
    ): JsonResponse {
        $job = Job::findOrFail($id);

        $publication->close($job, $request->user()->id);

        return ApiResponse::success(new AdminJobResource($job->load(self::RELATIONS)), 'Job closed.');
    }

    private function assertCompanyAvailable(int $companyId): void
    {
        $company = Company::query()->findOrFail($companyId);

        if ($company->status !== CompanyStatus::Active) {
            throw ValidationException::withMessages([
                'company_id' => ['Only active companies can be used for job postings.'],
            ]);
        }
    }

    private function sanitize(array $data): array
    {
        foreach (['description', 'responsibilities', 'requirements', 'benefits'] as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = Purifier::clean($data[$field], 'jobs');
            }
        }

        return $data;
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $suffix = 1;

        while (
            Job::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.(++$suffix);
        }

        return $slug;
    }
}
