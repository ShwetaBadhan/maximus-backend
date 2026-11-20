<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CompanyStatus;
use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JobRequest;
use App\Models\Company;
use App\Models\EmploymentType;
use App\Models\ExperienceLevel;
use App\Models\Industry;
use App\Models\Job;
use App\Models\JobCategory;
use App\Services\JobPublicationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Mews\Purifier\Facades\Purifier;

class JobController extends Controller
{
    private const RELATIONS = ['company.industries', 'industry', 'category', 'employmentType', 'experienceLevel'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:draft,scheduled,published,closed,archived,all'],
            'keyword' => ['nullable', 'string', 'max:150'],
            'job_category_id' => ['nullable', 'integer'],
            'company_id' => ['nullable', 'integer'],
            'location' => ['nullable', 'string', 'max:150'],
            'work_mode' => ['nullable', 'in:onsite,remote,hybrid'],
            'deadline' => ['nullable', 'in:all,upcoming,overdue,none'],
            'deadline_from' => ['nullable', 'date'],
            'deadline_to' => ['nullable', 'date', 'after_or_equal:deadline_from'],
            'is_featured' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:latest,title,published_at,deadline,status'],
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
            ->when(($filters['deadline'] ?? null) === 'upcoming', fn (Builder $q) => $q->whereDate('application_deadline', '>=', today()))
            ->when(($filters['deadline'] ?? null) === 'overdue', fn (Builder $q) => $q->whereDate('application_deadline', '<', today()))
            ->when(($filters['deadline'] ?? null) === 'none', fn (Builder $q) => $q->whereNull('application_deadline'))
            ->when($filters['deadline_from'] ?? null, fn (Builder $q, $value) => $q->whereDate('application_deadline', '>=', $value))
            ->when($filters['deadline_to'] ?? null, fn (Builder $q, $value) => $q->whereDate('application_deadline', '<=', $value))
            ->when(isset($filters['is_featured']) && $filters['is_featured'] !== '', fn (Builder $q) => $q->where('is_featured', (bool) $filters['is_featured']));

        match ($filters['sort'] ?? 'latest') {
            'title' => $query->orderBy('title'),
            'published_at' => $query->orderByDesc('published_at'),
            'deadline' => $query->orderByRaw('application_deadline IS NULL, application_deadline ASC'),
            'status' => $query->orderBy('status'),
            default => $query->orderByDesc('created_at'),
        };

        return view('admin.jobs.index', [
            'jobs' => $query->paginate(15)->withQueryString(),
            'filters' => $filters,
            'companies' => Company::query()->orderBy('name')->get(['id', 'company_id', 'name']),
            'categories' => JobCategory::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        return view('admin.jobs.form', [
            'job' => new Job([
                'salary_currency' => 'USD',
                'salary_period' => 'year',
                'vacancies_count' => 1,
                'work_mode' => 'onsite',
            ]),
            'mode' => 'create',
            'options' => $this->formOptions(),
        ]);
    }

    public function store(JobRequest $request, JobPublicationService $publication): RedirectResponse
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

        return redirect()->route('admin.jobs.edit', $job)->with('status', 'Job created as draft.');
    }

    public function edit(Job $job): View
    {
        $job->load([...self::RELATIONS, 'statusHistories.changedBy'])->loadCount('applications');

        return view('admin.jobs.form', [
            'job' => $job,
            'mode' => 'edit',
            'options' => $this->formOptions($job),
        ]);
    }

    public function update(JobRequest $request, Job $job): RedirectResponse
    {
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

        return redirect()->route('admin.jobs.edit', $job)->with('status', 'Job updated.');
    }

    public function destroy(Job $job): RedirectResponse
    {
        $job->delete();

        return redirect()->route('admin.jobs.index')->with('status', 'Job deleted.');
    }

    public function publish(Request $request, JobPublicationService $publication, Job $job): RedirectResponse
    {
        $publication->publish($job, $request->user()->id);

        return back()->with('status', 'Job published.');
    }

    public function unpublish(Request $request, JobPublicationService $publication, Job $job): RedirectResponse
    {
        $publication->unpublish($job, $request->user()->id);

        return back()->with('status', 'Job moved to draft.');
    }

    public function schedule(Request $request, JobPublicationService $publication, Job $job): RedirectResponse
    {
        $data = $request->validate([
            'scheduled_at' => ['required', 'date', 'after:now'],
        ]);

        $publication->schedule($job, $data['scheduled_at'], $request->user()->id);

        return back()->with('status', 'Job scheduled.');
    }

    public function feature(Request $request, Job $job): RedirectResponse
    {
        $data = $request->validate([
            'is_featured' => ['required', 'boolean'],
            'featured_until' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $featured = (bool) $data['is_featured'];

        $job->update([
            'is_featured' => $featured,
            'featured_until' => $featured ? ($data['featured_until'] ?? null) : null,
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('status', $featured ? 'Job featured.' : 'Job unfeatured.');
    }

    public function close(Request $request, JobPublicationService $publication, Job $job): RedirectResponse
    {
        $publication->close($job, $request->user()->id);

        return back()->with('status', 'Job closed.');
    }

    private function formOptions(?Job $job = null): array
    {
        $companyQuery = Company::query()->select(['id', 'company_id', 'name']);

        if ($job?->company_id) {
            $companyQuery->where(function (Builder $query) use ($job) {
                $query->where('status', CompanyStatus::Active->value)
                    ->orWhere('id', $job->company_id);
            });
        } else {
            $companyQuery->where('status', CompanyStatus::Active->value);
        }

        return [
            'companies' => $companyQuery->orderBy('name')->get(),
            'industries' => Industry::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'categories' => JobCategory::query()->orderBy('name')->get(['id', 'name', 'industry_id']),
            'employmentTypes' => EmploymentType::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'experienceLevels' => ExperienceLevel::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
        ];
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
