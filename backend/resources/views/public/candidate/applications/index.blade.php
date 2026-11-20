@extends('layouts.public')

@section('title', 'My applications | '.config('app.name'))

@section('content')
    @php
        $tabs = [
            ['value' => '', 'label' => 'All'],
            ['value' => 'applied', 'label' => 'Applied'],
            ['value' => 'under_review', 'label' => 'Under review'],
            ['value' => 'shortlisted', 'label' => 'Shortlisted'],
            ['value' => 'interview', 'label' => 'Interview'],
            ['value' => 'selected', 'label' => 'Selected'],
            ['value' => 'rejected', 'label' => 'Not selected'],
            ['value' => 'withdrawn', 'label' => 'Withdrawn'],
        ];
        $hasFilters = request()->filled('search') || request()->filled('status');
    @endphp

    <div class="bg-brand-soft py-5 min-vh-100">
        <div class="container py-3">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
                <div>
                    <p class="text-primary-brand fw-semibold small text-uppercase mb-1">Job tracker</p>
                    <h1 class="h3 fw-bold mb-1">My applications</h1>
                    <p class="text-secondary mb-0">Track every job you have applied for and follow each step of the hiring process.</p>
                </div>
                <a class="btn btn-primary" href="{{ route('jobs.index') }}">Find more jobs</a>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-6 col-xl-3">
                    <div class="app-stat-card tone-primary">
                        <div class="app-stat-label">Total applications</div>
                        <div class="app-stat-value">{{ $summary['total'] }}</div>
                        <div class="app-stat-hint">All time</div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="app-stat-card tone-info">
                        <div class="app-stat-label">In progress</div>
                        <div class="app-stat-value">{{ $summary['active'] }}</div>
                        <div class="app-stat-hint">Awaiting decision</div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="app-stat-card tone-warning">
                        <div class="app-stat-label">Interviews</div>
                        <div class="app-stat-value">{{ $summary['upcoming_interviews'] }}</div>
                        <div class="app-stat-hint">Upcoming</div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="app-stat-card tone-success">
                        <div class="app-stat-label">Offers</div>
                        <div class="app-stat-value">{{ $summary['offers'] }}</div>
                        <div class="app-stat-hint">Selected</div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-3 p-md-4">
                    <div class="application-tabs mb-3">
                        @foreach ($tabs as $tab)
                            @php
                                $count = $tab['value'] === '' ? $summary['total'] : ($summary['by_status'][$tab['value']] ?? 0);
                                $tabUrl = route('applications.index', array_filter([
                                    'status' => $tab['value'],
                                    'search' => request('search'),
                                    'sort' => request('sort'),
                                ]));
                            @endphp
                            <a class="application-tab {{ (string) request('status', '') === $tab['value'] ? 'is-active' : '' }}" href="{{ $tabUrl }}">
                                {{ $tab['label'] }}
                                <span class="application-tab-count">{{ $count }}</span>
                            </a>
                        @endforeach
                    </div>

                    <form class="row g-2" method="GET" action="{{ route('applications.index') }}">
                        @if (request()->filled('status'))
                            <input type="hidden" name="status" value="{{ request('status') }}">
                        @endif
                        <div class="col-12 col-md-6 col-lg-5">
                            <label class="visually-hidden" for="application-search">Search applications</label>
                            <input class="form-control" id="application-search" name="search" type="search" value="{{ request('search') }}" placeholder="Search by job title or location">
                        </div>
                        <div class="col-12 col-md-4 col-lg-3">
                            <label class="visually-hidden" for="application-sort">Sort applications</label>
                            <select class="form-select" id="application-sort" name="sort">
                                <option value="latest" @selected(request('sort', 'latest') === 'latest')>Newest first</option>
                                <option value="oldest" @selected(request('sort') === 'oldest')>Oldest first</option>
                                <option value="status" @selected(request('sort') === 'status')>By status</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-2 col-lg-2 d-grid">
                            <button class="btn btn-outline-primary" type="submit">Filter</button>
                        </div>
                    </form>
                </div>
            </div>

            @if ($applications->isEmpty())
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-5 text-center">
                        <div class="app-empty-mark mx-auto mb-3">M</div>
                        <h2 class="h5 fw-bold mb-2">
                            {{ $hasFilters ? 'No applications match these filters' : 'You have not applied to any jobs yet' }}
                        </h2>
                        <p class="text-secondary mb-4">
                            {{ $hasFilters
                                ? 'Try a different status or clear your search to see more applications.'
                                : 'When you apply for a job, you can track its progress here, just like a delivery tracker.' }}
                        </p>
                        @if ($hasFilters)
                            <a class="btn btn-outline-secondary" href="{{ route('applications.index') }}">Clear filters</a>
                        @else
                            <a class="btn btn-primary" href="{{ route('jobs.index') }}">Browse jobs</a>
                        @endif
                    </div>
                </div>
            @else
                <div class="d-grid gap-3">
                    @foreach ($applications as $application)
                        @php
                            $job = $application->job;
                            $meta = \App\Support\ApplicationView::meta($application->status->value);
                            $interview = $application->latestInterview;
                        @endphp
                        <article class="card border-0 shadow-sm application-card">
                            <div class="card-body p-4">
                                <div class="d-flex flex-column flex-sm-row justify-content-between gap-2">
                                    <div>
                                        <h2 class="h5 fw-semibold mb-1">
                                            @if ($job)
                                                <a class="text-decoration-none text-reset" href="{{ route('jobs.show', $job->slug) }}">{{ $job->title }}</a>
                                            @else
                                                Job no longer available
                                            @endif
                                        </h2>
                                        <div class="small text-secondary d-flex flex-wrap align-items-center gap-2">
                                            <span>{{ $job?->location ?: 'Location not specified' }}</span>
                                            @if ($job?->employmentType)
                                                <span aria-hidden="true">&middot;</span>
                                                <span>{{ $job->employmentType->name }}</span>
                                            @endif
                                            @if ($job?->category)
                                                <span aria-hidden="true">&middot;</span>
                                                <span>{{ $job->category->name }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-sm-end">
                                        <span class="badge {{ $meta['badge'] }}">{{ $meta['label'] }}</span>
                                        <div class="small text-secondary mt-1">Applied {{ \App\Support\JobView::date($application->created_at) }}</div>
                                    </div>
                                </div>

                                <p class="small text-secondary mt-3 mb-2">{{ $meta['description'] }}</p>
                                @include('public.partials.application-progress', ['status' => $application->status->value, 'compact' => true])

                                @if ($interview?->status?->value === 'scheduled')
                                    <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2 py-2 px-3 mt-3 mb-0">
                                        <strong class="small">Interview scheduled</strong>
                                        <span class="small">
                                            {{ \App\Support\JobView::date($interview->interview_date) }}
                                            @if ($interview->interview_time) at {{ $interview->interview_time }} @endif
                                            @if ($interview->type) &middot; {{ $interview->type->label() }} @endif
                                        </span>
                                    </div>
                                @endif

                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                                    <span class="small text-secondary">{{ \App\Support\JobView::ago($application->created_at) }}</span>
                                    <div class="d-flex flex-wrap gap-2">
                                        @if ($job)
                                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('jobs.show', $job->slug) }}">View job</a>
                                        @endif
                                        <a class="btn btn-sm btn-primary" href="{{ route('applications.show', $application) }}">View details</a>
                                        @if ($application->status->canTransitionTo(\App\Enums\ApplicationStatus::Withdrawn))
                                            <form method="POST" action="{{ route('applications.withdraw', $application) }}" onsubmit="return confirm('Withdraw your application for &quot;{{ e($job?->title ?? 'this job') }}&quot;?');">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Withdraw</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-4">
                    {{ $applications->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
