@extends('admin.layouts.master')

@section('title', 'Companies')
@section('heading', 'Company Management')
@section('subheading', 'Create and maintain the companies hiring through the portal')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="small text-secondary">{{ number_format($companies->total()) }} {{ \Illuminate\Support\Str::plural('company', $companies->total()) }} in this view</div>
        @if (auth()->user()?->can('companies.create'))
            <x-admin.button :href="route('admin.companies.create')" icon="bi-plus-lg">New company</x-admin.button>
        @endif
    </div>

    <x-admin.card title="Find companies" subtitle="Filter by name, company ID, status or industry" class="mb-4">
        <x-admin.filter :action="route('admin.companies.index')">
            <div class="col-md-4">
                <label class="form-label small fw-semibold" for="filter-search">Search</label>
                <input class="form-control form-control-sm" id="filter-search" name="search" placeholder="Name, email or company ID" value="{{ $filters['search'] ?? '' }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold" for="filter-status">Status</label>
                <select class="form-select form-select-sm" id="filter-status" name="status">
                    <option value="">All statuses</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold" for="filter-industry">Industry</label>
                <select class="form-select form-select-sm" id="filter-industry" name="industry_id" data-searchable>
                    <option value="">All industries</option>
                    @foreach ($industries as $industry)
                        <option value="{{ $industry->id }}" @selected((int) ($filters['industry_id'] ?? 0) === $industry->id)>{{ $industry->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold" for="filter-sort">Sort by</label>
                <div class="d-flex gap-1">
                    <select class="form-select form-select-sm" id="filter-sort" name="sort">
                        <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Newest</option>
                        <option value="name" @selected(($filters['sort'] ?? '') === 'name')>Name</option>
                        <option value="jobs" @selected(($filters['sort'] ?? '') === 'jobs')>Jobs</option>
                    </select>
                    <select class="form-select form-select-sm" name="direction" aria-label="Sort direction">
                        <option value="desc" @selected(($filters['direction'] ?? 'desc') === 'desc')>Desc</option>
                        <option value="asc" @selected(($filters['direction'] ?? '') === 'asc')>Asc</option>
                    </select>
                </div>
            </div>
            <div class="col-12 d-flex gap-2">
                <x-admin.button type="submit" size="sm" icon="bi-search">Apply filters</x-admin.button>
                <x-admin.button :href="route('admin.companies.index')" variant="outline-secondary" size="sm">Reset</x-admin.button>
            </div>
        </x-admin.filter>
    </x-admin.card>

    <div class="card">
        <x-admin.table :headers="['Company', 'Industries', 'Contact', 'Jobs', 'Status', 'Created', 'Actions']">
            @forelse ($companies as $company)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            @if ($company->logoUrl())
                                <img alt="{{ $company->name }} logo" class="rounded border bg-white object-fit-contain" height="40" src="{{ $company->logoUrl() }}" width="40">
                            @else
                                <span class="badge text-bg-light border">{{ mb_substr($company->name, 0, 2) }}</span>
                            @endif
                            <div>
                                <a class="fw-semibold text-decoration-none" href="{{ route('admin.companies.show', $company) }}">{{ $company->name }}</a>
                                <div class="small text-secondary">{{ $company->company_id }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        @forelse ($company->industries as $industry)
                            <x-admin.badge :value="$industry->name" tone="light" />
                        @empty
                            <span class="small text-secondary">Not set</span>
                        @endforelse
                    </td>
                    <td>
                        <div class="small">{{ $company->email ?: 'No email' }}</div>
                        <div class="small text-secondary">{{ $company->contact_number ?: 'No phone' }}</div>
                    </td>
                    <td><x-admin.badge :value="(string) $company->jobs_count" tone="light" /></td>
                    <td><x-admin.badge :status="$company->status?->value" :value="$company->status?->label()" /></td>
                    <td class="small text-secondary">{{ $company->created_at?->format('M j, Y') }}</td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            <x-admin.button :href="route('admin.companies.show', $company)" variant="outline-secondary" size="sm">View</x-admin.button>
                            @if (auth()->user()?->can('companies.edit'))
                                <x-admin.button :href="route('admin.companies.edit', $company)" variant="outline-primary" size="sm">Edit</x-admin.button>
                            @endif
                            @if (auth()->user()?->can('companies.delete'))
                                <form method="POST" action="{{ route('admin.companies.destroy', $company) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-admin.button type="submit" variant="outline-danger" size="sm" :confirm="'Delete '.$company->name.'? Companies with jobs cannot be deleted.'">Delete</x-admin.button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <x-admin.empty message="No companies match the current filters." icon="bi-building" />
                    </td>
                </tr>
            @endforelse
        </x-admin.table>
    </div>

    <x-admin.pagination :paginator="$companies" />
@endsection
