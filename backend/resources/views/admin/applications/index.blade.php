@extends('admin.layouts.master')

@section('title', 'Applications')
@section('heading', 'Application Management')
@section('subheading', 'Review applications, update statuses and manage bulk follow-ups')

@section('content')
    <x-admin.alert type="info" :dismissible="false">
        Filter by business ID, status, job or date range. Select rows to export or run bulk reminders and interview scheduling.
    </x-admin.alert>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <x-admin.stat label="Total applications" :value="number_format($applications->total())" icon="bi-file-earmark-text" tone="primary" />
        </div>
        <div class="col-6 col-xl-3">
            <x-admin.stat label="On this page" :value="$applications->count()" icon="bi-list-check" tone="info" />
        </div>
        <div class="col-6 col-xl-3">
            <x-admin.stat label="Under review" :value="number_format(\App\Models\Application::query()->where('status', 'under_review')->count())" icon="bi-eye" tone="warning" />
        </div>
        <div class="col-6 col-xl-3">
            <x-admin.stat label="Deleted" :value="number_format(\App\Models\Application::onlyTrashed()->count())" icon="bi-trash" tone="secondary" />
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <x-admin.filter :action="route('admin.applications.index')" class="flex-grow-1">
            <div class="col-12 col-md-6 col-xl-3">
                <label class="form-label small" for="filter-search">Search</label>
                <input class="form-control form-control-sm" id="filter-search" name="search" placeholder="Candidate, job or CV" value="{{ $filters['search'] ?? '' }}">
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-application-id">Application ID</label>
                <input class="form-control form-control-sm" id="filter-application-id" name="application_id" placeholder="APP-..." value="{{ $filters['application_id'] ?? '' }}">
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-status">Status</label>
                <select class="form-select form-select-sm" id="filter-status" name="status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-job">Job</label>
                <select class="form-select form-select-sm" id="filter-job" name="job_id" data-searchable>
                    <option value="">All jobs</option>
                    @foreach ($jobs as $job)
                        <option value="{{ $job->id }}" @selected((int) ($filters['job_id'] ?? 0) === $job->id)>{{ $job->job_id }} - {{ $job->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-candidate">Candidate ID</label>
                <input class="form-control form-control-sm" id="filter-candidate" name="candidate_id" type="number" min="1" value="{{ $filters['candidate_id'] ?? '' }}">
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-company">Company</label>
                <select class="form-select form-select-sm" id="filter-company" name="company_id" data-searchable>
                    <option value="">All companies</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected((int) ($filters['company_id'] ?? 0) === $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-category">Category</label>
                <select class="form-select form-select-sm" id="filter-category" name="job_category_id" data-searchable>
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) ($filters['job_category_id'] ?? 0) === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-location">Location</label>
                <input class="form-control form-control-sm" id="filter-location" name="location" placeholder="City or country" value="{{ $filters['location'] ?? '' }}">
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-from">Applied from</label>
                <input class="form-control form-control-sm" id="filter-from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}">
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-to">Applied to</label>
                <input class="form-control form-control-sm" id="filter-to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}">
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-trashed">Records</label>
                <select class="form-select form-select-sm" id="filter-trashed" name="trashed">
                    <option value="">Active only</option>
                    <option value="only" @selected(($filters['trashed'] ?? '') === 'only')>Deleted only</option>
                </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-sort">Sort by</label>
                <select class="form-select form-select-sm" id="filter-sort" name="sort">
                    <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Newest</option>
                    <option value="status" @selected(($filters['sort'] ?? '') === 'status')>Status</option>
                    <option value="candidate" @selected(($filters['sort'] ?? '') === 'candidate')>Candidate</option>
                    <option value="application" @selected(($filters['sort'] ?? '') === 'application')>Application ID</option>
                </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-direction">Direction</label>
                <select class="form-select form-select-sm" id="filter-direction" name="direction">
                    <option value="desc" @selected(($filters['direction'] ?? 'desc') === 'desc')>Descending</option>
                    <option value="asc" @selected(($filters['direction'] ?? '') === 'asc')>Ascending</option>
                </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-per-page">Per page</label>
                <select class="form-select form-select-sm" id="filter-per-page" name="per_page">
                    @foreach ([15, 25, 50, 100] as $perPage)
                        <option value="{{ $perPage }}" @selected((int) ($filters['per_page'] ?? 15) === $perPage)>{{ $perPage }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2 d-flex align-items-end gap-2">
                <x-admin.button type="submit" size="sm" icon="bi-search">Filter</x-admin.button>
                <x-admin.button :href="route('admin.applications.index')" variant="outline-secondary" size="sm">Reset</x-admin.button>
            </div>
        </x-admin.filter>

        <div class="d-flex flex-wrap gap-2 align-items-start">
            @canany(['applications.create', 'applications.manage'])
                <x-admin.button :href="route('admin.applications.create')" icon="bi-file-earmark-plus">New application</x-admin.button>
            @endcanany
            <x-admin.button :href="route('admin.applications.export', $filters)" variant="outline-secondary" icon="bi-download">Export all</x-admin.button>
        </div>
    </div>

    <form id="application-actions-form" method="POST" action="{{ route('admin.applications.bulk-reminders') }}">
        @csrf
        @foreach ($filters as $key => $value)
            @if (is_scalar($value) && ! in_array($key, ['ids'], true))
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endif
        @endforeach

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="text-secondary small">Select rows for bulk actions or export.</div>
            <div class="d-flex flex-wrap gap-2">
                <x-admin.button type="submit" formmethod="GET" formaction="{{ route('admin.applications.export') }}" variant="outline-secondary" size="sm" icon="bi-download">Export selected</x-admin.button>
                <x-admin.button type="button" variant="outline-primary" size="sm" icon="bi-envelope" data-bs-toggle="modal" data-bs-target="#bulk-reminder-modal">Bulk reminders</x-admin.button>
                <x-admin.button type="button" variant="outline-primary" size="sm" icon="bi-calendar-plus" data-bs-toggle="modal" data-bs-target="#bulk-interview-modal">Bulk interviews</x-admin.button>
            </div>
        </div>

        <x-admin.card title="Application directory" subtitle="Business IDs, candidate details, status and interview totals">

        <x-admin.table :headers="['', 'Application', 'Candidate', 'Job', 'Status', 'Interviews', 'Applied', 'Actions']">
            @forelse ($applications as $application)
                <tr>
                    <td>
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="ids[]"
                            value="{{ $application->id }}"
                            aria-label="Select application {{ $application->application_id }}"
                        >
                    </td>
                    <td>
                        <a class="fw-semibold text-decoration-none" href="{{ route('admin.applications.show', $application) }}">{{ $application->application_id }}</a>
                        @if ($application->trashed())
                            <div><x-admin.badge status="archived" value="Deleted" /></div>
                        @endif
                        @if ($application->cv_snapshot_path)
                            <div class="small text-secondary"><i class="bi bi-paperclip"></i> CV attached</div>
                        @endif
                    </td>
                    <td>
                        @if ($application->candidate)
                            <a class="fw-semibold text-decoration-none" href="{{ route('admin.candidates.show', $application->candidate) }}">{{ $application->candidate->user?->name ?? 'Unknown candidate' }}</a>
                            <div class="small text-secondary">{{ $application->candidate->user?->email }}</div>
                        @else
                            <span class="text-secondary">Candidate removed</span>
                        @endif
                    </td>
                    <td>
                        <div class="fw-semibold">{{ $application->job?->title ?? 'Job removed' }}</div>
                        <div class="small text-secondary">
                            {{ $application->job?->company?->name ?: 'Company unavailable' }}
                            @if ($application->job?->job_id) &middot; {{ $application->job->job_id }} @endif
                        </div>
                    </td>
                    <td>
                        <x-admin.badge :status="$application->status?->value" :value="$application->status?->label()" />
                    </td>
                    <td><x-admin.badge :value="$application->interviews_count" tone="light" /></td>
                    <td class="small text-secondary">{{ $application->created_at?->format('M j, Y g:i A') }}</td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            <x-admin.button :href="route('admin.applications.show', $application)" variant="outline-secondary" size="sm">View</x-admin.button>
                            @canany(['applications.edit', 'applications.manage'])
                                <x-admin.button :href="route('admin.applications.edit', $application)" variant="outline-primary" size="sm">Edit</x-admin.button>
                            @endcanany
                            @if ($application->cv_snapshot_path)
                                <x-admin.button :href="route('admin.applications.cv', $application)" variant="outline-secondary" size="sm" icon="bi-download">CV</x-admin.button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">
                        <x-admin.empty message="No applications found." icon="bi-file-earmark-text" />
                    </td>
                </tr>
            @endforelse
        </x-admin.table>

        <x-admin.pagination :paginator="$applications" />
    </x-admin.card>

    <x-admin.modal id="bulk-reminder-modal" title="Send bulk reminders">
        <div class="alert alert-info small">
            Selected applications are submitted with this form. Use the checkboxes in the table before opening this dialog.
        </div>
        <x-admin.field label="Subject" name="subject" :value="old('subject')" placeholder="Application reminder" required />
        <x-admin.field label="Message" name="message" type="textarea" :rows="8" :value="old('message')" required />
        <x-admin.button type="submit" icon="bi-envelope">Send reminders</x-admin.button>
    </x-admin.modal>

    <x-admin.modal id="bulk-interview-modal" title="Schedule bulk interviews">
        <div class="alert alert-info small">
            Selected applications are submitted with this form. Use the checkboxes in the table before opening this dialog.
        </div>
            <div class="row g-3">
                <div class="col-md-4">
                    <x-admin.field label="Date" name="interview_date" type="date" :value="old('interview_date', date('Y-m-d'))" required />
                </div>
                <div class="col-md-4">
                    <x-admin.field label="Time" name="interview_time" type="time" :value="old('interview_time', '09:00')" required />
                </div>
                <div class="col-md-4">
                    <x-admin.field label="Duration (minutes)" name="duration_minutes" type="number" min="5" max="600" :value="old('duration_minutes', 30)" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Interview type" name="type" type="select" :options="$interviewTypes" :value="old('type')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Registered interviewer" name="interviewer_user_id" type="select" searchable :options="$interviewers->pluck('name', 'id')->all()" :value="old('interviewer_user_id')" placeholder="Select interviewer" />
                </div>
                <div class="col-md-12">
                    <x-admin.field label="Additional interviewers" name="interviewer_ids[]" type="select" multiple searchable :options="$interviewers->pluck('email', 'id')->all()" :value="old('interviewer_ids', [])" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Interviewer name" name="interviewer_name" :value="old('interviewer_name')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Interviewer email" name="interviewer_email" type="email" :value="old('interviewer_email')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Meeting link" name="meeting_link" type="url" :value="old('meeting_link')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Location" name="location" :value="old('location')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Notes" name="notes" type="textarea" :rows="3" :value="old('notes')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Instructions" name="instructions" type="textarea" :rows="3" :value="old('instructions')" />
                </div>
                <div class="col-12">
                    <input type="hidden" name="notify" value="0">
                    <x-admin.field label="Notify candidates" name="notify" type="checkbox" :value="old('notify', true)" placeholder="Send interview notifications" />
                </div>
            </div>
        <x-admin.button type="submit" formaction="{{ route('admin.applications.bulk-interviews') }}" icon="bi-calendar-plus">Schedule interviews</x-admin.button>
    </x-admin.modal>
    </form>
@endsection
