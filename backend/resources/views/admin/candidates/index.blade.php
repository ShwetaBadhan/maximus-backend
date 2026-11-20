@extends('admin.layouts.master')

@section('title', 'Candidates')
@section('heading', 'Candidate Management')
@section('subheading', 'Review candidate profiles, applications and CVs')

@section('content')
    <x-admin.alert type="info" :dismissible="false">
        Search the talent pool, import candidates in bulk, or export the selected rows as CSV.
    </x-admin.alert>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <x-admin.stat label="Total candidates" :value="number_format($candidates->total())" icon="bi-people" tone="primary" />
        </div>
        <div class="col-6 col-xl-3">
            <x-admin.stat label="On this page" :value="$candidates->count()" icon="bi-list-check" tone="info" />
        </div>
        <div class="col-6 col-xl-3">
            <x-admin.stat label="With CV" :value="number_format(\App\Models\Candidate::query()->whereNotNull('cv_path')->count())" icon="bi-file-earmark-text" tone="success" />
        </div>
        <div class="col-6 col-xl-3">
            <x-admin.stat label="Archived" :value="number_format(\App\Models\Candidate::query()->whereNotNull('archived_at')->count())" icon="bi-archive" tone="warning" />
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <x-admin.filter :action="route('admin.candidates.index')" class="flex-grow-1">
            <div class="col-12 col-md-6 col-xl-3">
                <label class="form-label small" for="filter-search">Search</label>
                <input class="form-control form-control-sm" id="filter-search" name="search" placeholder="Name, email or phone" value="{{ $filters['search'] ?? '' }}">
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-category">Category</label>
                <select class="form-select form-select-sm" id="filter-category" name="category_id" data-searchable>
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) ($filters['category_id'] ?? 0) === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-location">Location</label>
                <input class="form-control form-control-sm" id="filter-location" name="location" placeholder="City or country" value="{{ $filters['location'] ?? '' }}">
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-availability">Availability</label>
                <select class="form-select form-select-sm" id="filter-availability" name="availability">
                    <option value="">Any availability</option>
                    @foreach ($options['availability'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['availability'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-profile">Profile</label>
                <select class="form-select form-select-sm" id="filter-profile" name="profile_status">
                    <option value="">All profiles</option>
                    <option value="complete" @selected(($filters['profile_status'] ?? '') === 'complete')>Complete</option>
                    <option value="incomplete" @selected(($filters['profile_status'] ?? '') === 'incomplete')>Incomplete</option>
                    <option value="cv" @selected(($filters['profile_status'] ?? '') === 'cv')>With CV</option>
                    <option value="no_cv" @selected(($filters['profile_status'] ?? '') === 'no_cv')>Without CV</option>
                </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-archived">Records</label>
                <select class="form-select form-select-sm" id="filter-archived" name="archived">
                    <option value="active" @selected(($filters['archived'] ?? 'active') === 'active')>Active</option>
                    <option value="archived" @selected(($filters['archived'] ?? '') === 'archived')>Archived</option>
                    <option value="all" @selected(($filters['archived'] ?? '') === 'all')>All</option>
                </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-sort">Sort by</label>
                <select class="form-select form-select-sm" id="filter-sort" name="sort">
                    <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Newest</option>
                    <option value="name" @selected(($filters['sort'] ?? '') === 'name')>Name</option>
                    <option value="completion" @selected(($filters['sort'] ?? '') === 'completion')>Completion</option>
                    <option value="experience" @selected(($filters['sort'] ?? '') === 'experience')>Experience</option>
                </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2">
                <label class="form-label small" for="filter-direction">Direction</label>
                <select class="form-select form-select-sm" id="filter-direction" name="direction">
                    <option value="desc" @selected(($filters['direction'] ?? 'desc') === 'desc')>Descending</option>
                    <option value="asc" @selected(($filters['direction'] ?? '') === 'asc')>Ascending</option>
                </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2 d-flex align-items-end gap-2">
                <x-admin.button type="submit" size="sm" icon="bi-search">Filter</x-admin.button>
                <x-admin.button :href="route('admin.candidates.index')" variant="outline-secondary" size="sm">Reset</x-admin.button>
            </div>
        </x-admin.filter>

        <div class="d-flex flex-wrap gap-2 align-items-start">
            <x-admin.button :href="route('admin.candidates.create')" icon="bi-person-plus">Create candidate</x-admin.button>
            <x-admin.button :href="route('admin.candidates.import')" variant="outline-primary" icon="bi-file-earmark-arrow-up">Import CSV</x-admin.button>
            <x-admin.button :href="route('admin.candidates.export')" variant="outline-secondary" icon="bi-download">Export all</x-admin.button>
        </div>
    </div>

    <x-admin.card title="Candidate directory" subtitle="Business IDs, profile completion and application totals">
        <form id="candidate-export-form" method="GET" action="{{ route('admin.candidates.export') }}">
            <x-admin.table :headers="['', 'Candidate', 'Category', 'Location', 'Completion', 'CV', 'Applications', 'Status', 'Actions']">
                @forelse ($candidates as $candidate)
                    <tr>
                        <td>
                            <input class="form-check-input" type="checkbox" name="ids[]" value="{{ $candidate->id }}" id="candidate-{{ $candidate->id }}" form="candidate-export-form" aria-label="Select candidate">
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if ($candidate->avatarUrl())
                                    <img alt="" class="rounded-circle border object-fit-cover" height="40" src="{{ $candidate->avatarUrl() }}" width="40">
                                @else
                                    <span class="badge text-bg-light border rounded-circle p-2">{{ mb_substr($candidate->user?->name ?? '?', 0, 2) }}</span>
                                @endif
                                <div>
                                    <a class="fw-semibold text-decoration-none" href="{{ route('admin.candidates.show', $candidate) }}">{{ $candidate->user?->name ?? 'Unknown candidate' }}</a>
                                    <div class="small text-secondary">{{ $candidate->user?->email }}</div>
                                    <div class="small text-secondary">{{ $candidate->candidate_id }}</div>
                                </div>
                            </div>
                        </td>
                        <td>{{ $candidate->professionalCategory?->name ?: 'Not set' }}</td>
                        <td class="small">{{ $candidate->location ?: 'Not set' }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="min-width: 70px; height: 6px;">
                                    <div class="progress-bar" style="width: {{ (float) $candidate->profile_completion }}%"></div>
                                </div>
                                <span class="small text-secondary">{{ number_format((float) $candidate->profile_completion, 0) }}%</span>
                            </div>
                        </td>
                        <td>
                            @if ($candidate->hasCv())
                                <x-admin.badge value="Uploaded" tone="success" />
                            @else
                                <x-admin.badge value="None" tone="secondary" />
                            @endif
                        </td>
                        <td><x-admin.badge :value="$candidate->applications_count" tone="light" /></td>
                        <td>
                            @if ($candidate->archived_at)
                                <x-admin.badge status="archived" />
                            @elseif ($candidate->user?->isSuspended())
                                <x-admin.badge value="Suspended" tone="danger" />
                            @else
                                <x-admin.badge status="active" />
                            @endif
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                <x-admin.button :href="route('admin.candidates.show', $candidate)" variant="outline-secondary" size="sm">View</x-admin.button>
                                @can('candidates.edit')
                                    <x-admin.button :href="route('admin.candidates.edit', $candidate)" variant="outline-primary" size="sm">Edit</x-admin.button>
                                @endcan
                                @if ($candidate->hasCv())
                                    <x-admin.button :href="route('admin.candidates.cv', $candidate)" variant="outline-secondary" size="sm" icon="bi-download">CV</x-admin.button>
                                @endif
                                @canany(['candidates.edit', 'candidates.manage'])
                                    @if ($candidate->archived_at)
                                        <x-admin.button type="submit" form="candidate-restore-{{ $candidate->id }}" variant="outline-success" size="sm">Restore</x-admin.button>
                                    @else
                                        <x-admin.button type="submit" form="candidate-archive-{{ $candidate->id }}" variant="outline-warning" size="sm">Archive</x-admin.button>
                                    @endif
                                @endcanany
                                @canany(['candidates.delete', 'candidates.manage'])
                                    <x-admin.button type="submit" form="candidate-delete-{{ $candidate->id }}" variant="outline-danger" size="sm" confirm="Delete this candidate permanently?">Delete</x-admin.button>
                                @endcanany
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <x-admin.empty message="No candidates matched the selected filters." icon="bi-people" />
                        </td>
                    </tr>
                @endforelse
            </x-admin.table>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                <x-admin.button type="submit" variant="outline-primary" size="sm" icon="bi-download">Export selected</x-admin.button>
                <span class="small text-secondary">Select rows using the checkboxes above to export a subset.</span>
            </div>
        </form>

        @canany(['candidates.edit', 'candidates.manage'])
            @foreach ($candidates as $candidate)
                <form class="d-none" id="candidate-archive-{{ $candidate->id }}" method="POST" action="{{ route('admin.candidates.archive', $candidate) }}">
                    @csrf
                </form>
                <form class="d-none" id="candidate-restore-{{ $candidate->id }}" method="POST" action="{{ route('admin.candidates.restore', $candidate) }}">
                    @csrf
                </form>
            @endforeach
        @endcanany
        @canany(['candidates.delete', 'candidates.manage'])
            @foreach ($candidates as $candidate)
                <form class="d-none" id="candidate-delete-{{ $candidate->id }}" method="POST" action="{{ route('admin.candidates.destroy', $candidate) }}">
                    @csrf
                    @method('DELETE')
                </form>
            @endforeach
        @endcanany
    </x-admin.card>

    <x-admin.pagination :paginator="$candidates" />
@endsection
