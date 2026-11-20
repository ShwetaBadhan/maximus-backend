@extends('admin.layouts.master')

@section('title', 'Jobs')
@section('heading', 'Job Management')
@section('subheading', 'Create, publish and manage every vacancy on the portal')

@section('content')
    @php
        $canEdit = auth()->user()?->can('jobs.edit');
        $canPublish = auth()->user()?->can('jobs.publish');
        $canClose = auth()->user()?->can('jobs.close');
        $canDelete = auth()->user()?->can('jobs.delete');
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="small text-secondary">{{ number_format($jobs->total()) }} {{ \Illuminate\Support\Str::plural('job', $jobs->total()) }} in this view</div>
        @if (auth()->user()?->can('jobs.create'))
            <x-admin.button :href="route('admin.jobs.create')" icon="bi-plus-lg">New job</x-admin.button>
        @endif
    </div>

    <x-admin.card title="Find jobs" subtitle="Filter by company, status, deadline or work mode" class="mb-4">
        <x-admin.filter :action="route('admin.jobs.index')">
            <div class="col-md-4">
                <label class="form-label small fw-semibold" for="filter-keyword">Keyword</label>
                <input class="form-control form-control-sm" id="filter-keyword" name="keyword" placeholder="Job title or location" value="{{ $filters['keyword'] ?? '' }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold" for="filter-company">Company</label>
                <select class="form-select form-select-sm" id="filter-company" name="company_id" data-searchable>
                    <option value="">All companies</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected((int) ($filters['company_id'] ?? 0) === $company->id)>{{ $company->company_id }} | {{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold" for="filter-category">Category</label>
                <select class="form-select form-select-sm" id="filter-category" name="job_category_id" data-searchable>
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) ($filters['job_category_id'] ?? 0) === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold" for="filter-status">Status</label>
                <select class="form-select form-select-sm" id="filter-status" name="status">
                    <option value="all" @selected(($filters['status'] ?? 'all') === 'all')>All statuses</option>
                    @foreach (['draft', 'scheduled', 'published', 'closed', 'archived'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? 'all') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold" for="filter-deadline">Deadline</label>
                <select class="form-select form-select-sm" id="filter-deadline" name="deadline">
                    <option value="all" @selected(($filters['deadline'] ?? 'all') === 'all')>Any deadline</option>
                    <option value="upcoming" @selected(($filters['deadline'] ?? '') === 'upcoming')>Upcoming or today</option>
                    <option value="overdue" @selected(($filters['deadline'] ?? '') === 'overdue')>Overdue</option>
                    <option value="none" @selected(($filters['deadline'] ?? '') === 'none')>No deadline</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold" for="filter-deadline-from">From</label>
                <input class="form-control form-control-sm" id="filter-deadline-from" name="deadline_from" type="date" value="{{ $filters['deadline_from'] ?? '' }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold" for="filter-deadline-to">To</label>
                <input class="form-control form-control-sm" id="filter-deadline-to" name="deadline_to" type="date" value="{{ $filters['deadline_to'] ?? '' }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold" for="filter-work-mode">Work mode</label>
                <select class="form-select form-select-sm" id="filter-work-mode" name="work_mode">
                    <option value="">Any mode</option>
                    <option value="onsite" @selected(($filters['work_mode'] ?? '') === 'onsite')>On-site</option>
                    <option value="remote" @selected(($filters['work_mode'] ?? '') === 'remote')>Remote</option>
                    <option value="hybrid" @selected(($filters['work_mode'] ?? '') === 'hybrid')>Hybrid</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold" for="filter-featured">Featured</label>
                <select class="form-select form-select-sm" id="filter-featured" name="is_featured">
                    <option value="">Any</option>
                    <option value="1" @selected(($filters['is_featured'] ?? '') === '1')>Featured</option>
                    <option value="0" @selected(($filters['is_featured'] ?? '') === '0')>Not featured</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold" for="filter-sort">Sort by</label>
                <select class="form-select form-select-sm" id="filter-sort" name="sort">
                    <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Newest</option>
                    <option value="title" @selected(($filters['sort'] ?? '') === 'title')>Title</option>
                    <option value="published_at" @selected(($filters['sort'] ?? '') === 'published_at')>Published</option>
                    <option value="deadline" @selected(($filters['sort'] ?? '') === 'deadline')>Deadline</option>
                    <option value="status" @selected(($filters['sort'] ?? '') === 'status')>Status</option>
                </select>
            </div>
            <div class="col-12 d-flex gap-2">
                <x-admin.button type="submit" size="sm" icon="bi-search">Apply filters</x-admin.button>
                <x-admin.button :href="route('admin.jobs.index')" variant="outline-secondary" size="sm">Reset</x-admin.button>
            </div>
        </x-admin.filter>
    </x-admin.card>

    <div class="card">
        <x-admin.table :headers="['Job', 'Company', 'Work mode', 'Status', 'Deadline', 'Views', 'Applications', 'Actions']">
            @forelse ($jobs as $job)
                <tr>
                    <td>
                        <div class="fw-semibold">
                            @if ($canEdit)
                                <a class="text-decoration-none" href="{{ route('admin.jobs.edit', $job) }}">{{ $job->title }}</a>
                            @else
                                {{ $job->title }}
                            @endif
                        </div>
                        <div class="small text-secondary">
                            {{ $job->job_id }} · {{ $job->category?->name ?: 'No category' }} · {{ $job->location }}
                            @if ($job->is_featured)
                                <x-admin.badge value="Featured" tone="warning" />
                            @endif
                        </div>
                    </td>
                    <td>
                        @if ($job->company)
                            <div class="small fw-semibold">{{ $job->company->name }}</div>
                            <div class="small text-secondary">{{ $job->company->company_id }}</div>
                        @else
                            <span class="small text-secondary">Unassigned</span>
                        @endif
                    </td>
                    <td><x-admin.badge :value="$job->work_mode?->label() ?? 'On-site'" tone="light" /></td>
                    <td><x-admin.badge :status="$job->status?->value" :value="$job->status?->label()" /></td>
                    <td class="small">
                        @if ($job->application_deadline)
                            {{ $job->application_deadline->format('M j, Y') }}
                            @if ($job->application_deadline->isPast() && $job->status !== \App\Enums\JobStatus::Closed)
                                <div class="text-danger small">Overdue</div>
                            @endif
                        @else
                            <span class="text-secondary">No deadline</span>
                        @endif
                    </td>
                    <td class="text-end small">{{ number_format($job->views_count) }}</td>
                    <td class="text-end small">{{ number_format($job->applications_count) }}</td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            @if ($canPublish && ! in_array($job->status, [\App\Enums\JobStatus::Published, \App\Enums\JobStatus::Closed], true))
                                <form method="POST" action="{{ route('admin.jobs.publish', $job) }}">
                                    @csrf
                                    <x-admin.button type="submit" variant="outline-success" size="sm">Publish</x-admin.button>
                                </form>
                            @endif
                            @if ($canPublish && $job->status === \App\Enums\JobStatus::Published)
                                <form method="POST" action="{{ route('admin.jobs.unpublish', $job) }}">
                                    @csrf
                                    <x-admin.button type="submit" variant="outline-secondary" size="sm">Unpublish</x-admin.button>
                                </form>
                            @endif
                            @if ($canPublish && $job->status === \App\Enums\JobStatus::Draft)
                                <x-admin.button variant="outline-info" size="sm" data-action="{{ route('admin.jobs.schedule', $job) }}" data-bs-target="#scheduleJobModal" data-bs-toggle="modal" data-job-title="{{ $job->title }}">Schedule</x-admin.button>
                            @endif
                            @if ($canClose && $job->status !== \App\Enums\JobStatus::Closed)
                                <form method="POST" action="{{ route('admin.jobs.close', $job) }}">
                                    @csrf
                                    <x-admin.button type="submit" variant="outline-dark" size="sm">Close</x-admin.button>
                                </form>
                            @endif
                            @if ($canEdit)
                                <form method="POST" action="{{ route('admin.jobs.feature', $job) }}">
                                    @csrf
                                    <input name="is_featured" type="hidden" value="{{ $job->is_featured ? 0 : 1 }}">
                                    <x-admin.button type="submit" variant="outline-warning" size="sm">{{ $job->is_featured ? 'Unfeature' : 'Feature' }}</x-admin.button>
                                </form>
                            @endif
                            @if ($canDelete)
                                <form method="POST" action="{{ route('admin.jobs.destroy', $job) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-admin.button type="submit" variant="outline-danger" size="sm" :confirm="'Delete '.$job->title.'?'">Delete</x-admin.button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8"><x-admin.empty message="No jobs match the current filters." icon="bi-briefcase" /></td>
                </tr>
            @endforelse
        </x-admin.table>
    </div>

    <x-admin.pagination :paginator="$jobs" />

    <x-admin.modal id="scheduleJobModal" title="Schedule job publication" size="md">
        <form id="scheduleJobForm" method="POST">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold" for="scheduled_at">Publish at</label>
                <input class="form-control" id="scheduled_at" name="scheduled_at" required type="datetime-local">
                <div class="form-text">Choose a future date and time. The job will be published automatically.</div>
            </div>
            <div class="small text-secondary" id="scheduleJobTitle"></div>
        </form>
        <x-slot:footer>
            <x-admin.button variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
            <x-admin.button type="submit" form="scheduleJobForm" icon="bi-clock">Schedule</x-admin.button>
        </x-slot:footer>
    </x-admin.modal>
@endsection

@push('scripts')
    <script>
        (() => {
            const modal = document.getElementById('scheduleJobModal');
            if (!modal) return;
            modal.addEventListener('show.bs.modal', (event) => {
                const button = event.relatedTarget;
                const form = document.getElementById('scheduleJobForm');
                const title = document.getElementById('scheduleJobTitle');
                if (button && form && title) {
                    form.action = button.dataset.action || '';
                    title.textContent = button.dataset.jobTitle || '';
                }
            });
        })();
    </script>
@endpush
