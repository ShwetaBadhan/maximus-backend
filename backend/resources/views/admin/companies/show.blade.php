@extends('admin.layouts.master')

@section('title', $company->name)
@section('heading', $company->name)
@section('subheading', $company->company_id.' · Company profile')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div class="d-flex align-items-center gap-3">
            @if ($company->logoUrl())
                <img alt="{{ $company->name }} logo" class="rounded border bg-white object-fit-contain p-1" height="64" src="{{ $company->logoUrl() }}" width="64">
            @else
                <span class="badge text-bg-light border fs-5">{{ mb_substr($company->name, 0, 2) }}</span>
            @endif
            <div>
                <div class="fs-5 fw-semibold">{{ $company->name }}</div>
                <div class="small text-secondary">{{ $company->company_id }} · Added {{ $company->created_at?->format('M j, Y') }}</div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <x-admin.button :href="route('admin.companies.index')" variant="outline-secondary">Back to companies</x-admin.button>
            @if (auth()->user()?->can('companies.edit'))
                <x-admin.button :href="route('admin.companies.edit', $company)" icon="bi-pencil">Edit company</x-admin.button>
            @endif
            @if (auth()->user()?->can('companies.delete'))
                <form method="POST" action="{{ route('admin.companies.destroy', $company) }}">
                    @csrf
                    @method('DELETE')
                    <x-admin.button type="submit" variant="outline-danger" :confirm="'Delete '.$company->name.'? Companies with jobs cannot be deleted.'">Delete</x-admin.button>
                </form>
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <x-admin.card title="Short introduction">
                @if ($company->short_introduction)
                    <p class="mb-0" style="white-space: pre-wrap">{{ $company->short_introduction }}</p>
                @else
                    <x-admin.empty message="No short introduction has been added." icon="bi-card-text" />
                @endif
            </x-admin.card>

            <x-admin.card title="Jobs" :subtitle="number_format($company->jobs_count).' total jobs for this company'">
                <x-admin.table :headers="['Job', 'Category', 'Type', 'Status', 'Created']">
                    @forelse ($jobs as $job)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $job->title }}</div>
                                <div class="small text-secondary">{{ $job->job_id }} @if ($job->location) · {{ $job->location }} @endif</div>
                            </td>
                            <td class="small">{{ $job->category?->name ?: '—' }}</td>
                            <td class="small">{{ $job->employmentType?->name ?: '—' }}</td>
                            <td><x-admin.badge :status="$job->status?->value" :value="$job->status?->label()" /></td>
                            <td class="small text-secondary">{{ $job->created_at?->format('M j, Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5"><x-admin.empty message="No jobs are assigned to this company." icon="bi-briefcase" /></td>
                        </tr>
                    @endforelse
                </x-admin.table>
                @if ($jobs->hasPages())
                    <div class="border-top pt-3">
                        <x-admin.pagination :paginator="$jobs" />
                    </div>
                @endif
            </x-admin.card>
        </div>

        <div class="col-xl-4">
            <x-admin.card title="Company details">
                <dl class="row small mb-0">
                    <dt class="col-5 text-secondary fw-medium">Status</dt>
                    <dd class="col-7"><x-admin.badge :status="$company->status?->value" :value="$company->status?->label()" /></dd>
                    <dt class="col-5 text-secondary fw-medium">Industries</dt>
                    <dd class="col-7">
                        @forelse ($company->industries as $industry)
                            <div class="mb-1"><x-admin.badge :value="$industry->name" tone="light" /></div>
                        @empty
                            <span class="text-secondary">Not set</span>
                        @endforelse
                    </dd>
                    <dt class="col-5 text-secondary fw-medium">Email</dt>
                    <dd class="col-7">{{ $company->email ?: 'Not set' }}</dd>
                    <dt class="col-5 text-secondary fw-medium">Phone</dt>
                    <dd class="col-7">{{ $company->contact_number ?: 'Not set' }}</dd>
                    <dt class="col-5 text-secondary fw-medium">Website</dt>
                    <dd class="col-7">
                        @if ($company->website && preg_match('#^https?://#i', $company->website))
                            <a href="{{ $company->website }}" rel="noopener noreferrer" target="_blank">{{ $company->website }}</a>
                        @else
                            {{ $company->website ?: 'Not set' }}
                        @endif
                    </dd>
                    <dt class="col-5 text-secondary fw-medium">Address</dt>
                    <dd class="col-7">{{ $company->address ?: 'Not set' }}</dd>
                    <dt class="col-5 text-secondary fw-medium">Created</dt>
                    <dd class="col-7">{{ $company->created_at?->format('M j, Y') }}</dd>
                </dl>
            </x-admin.card>
        </div>
    </div>
@endsection
