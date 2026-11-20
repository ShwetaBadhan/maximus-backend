@extends('layouts.public')

@section('title', 'Application details | '.config('app.name'))

@section('content')
    @php
        $job = $application->job;
        $meta = \App\Support\ApplicationView::meta($application->status->value);
        $interviews = $application->interviews;
        $canWithdraw = $application->status->canTransitionTo(\App\Enums\ApplicationStatus::Withdrawn);
    @endphp

    <div class="bg-brand-soft py-5 min-vh-100">
        <div class="container py-3">
            <a class="small text-decoration-none" href="{{ route('applications.index') }}">&larr; Back to my applications</a>

            <div class="card border-0 shadow-sm mt-3 mb-4">
                <div class="card-body p-4 p-md-5">
                    <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <span class="badge {{ $meta['badge'] }}">{{ $meta['label'] }}</span>
                                <span class="small text-secondary">Applied {{ \App\Support\JobView::date($application->created_at) }}</span>
                            </div>
                            <h1 class="h3 fw-bold mb-1">
                                @if ($job)
                                    <a class="text-decoration-none text-reset" href="{{ route('jobs.show', $job->slug) }}">{{ $job->title }}</a>
                                @else
                                    Job no longer available
                                @endif
                            </h1>
                            <div class="text-secondary">
                                {{ $job?->location ?: 'Location not specified' }}
                                @if ($job?->employmentType) &middot; {{ $job->employmentType->name }} @endif
                                @if ($job?->category) &middot; {{ $job->category->name }} @endif
                            </div>
                        </div>

                        <div class="d-flex flex-column align-items-lg-end gap-2">
                            @if ($job)
                                <a class="btn btn-outline-secondary btn-sm" href="{{ route('jobs.show', $job->slug) }}">View job posting</a>
                            @endif
                            @if ($canWithdraw)
                                <form method="POST" action="{{ route('applications.withdraw', $application) }}" onsubmit="return confirm('Withdraw this application?');">
                                    @csrf
                                    <button class="btn btn-outline-danger btn-sm" type="submit">Withdraw application</button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <p class="text-secondary mt-4 mb-2">{{ $meta['description'] }}</p>
                    @include('public.partials.application-progress', ['status' => $application->status->value])
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <section class="card border-0 shadow-sm mb-4">
                        <div class="card-body p-4 p-md-5">
                            <h2 class="h6 text-uppercase text-secondary fw-semibold mb-3">Application timeline</h2>
                            <ul class="application-timeline mb-0">
                                @forelse ($timeline as $event)
                                    @php($eventMeta = \App\Support\ApplicationView::meta($event->to_status?->value ?? ''))
                                    <li class="application-timeline-item">
                                        <span class="application-timeline-dot {{ $eventMeta['dot'] }}" aria-hidden="true"></span>
                                        <div class="fw-medium">{{ $eventMeta['label'] }}</div>
                                        <div class="small text-secondary">
                                            {{ \App\Support\JobView::dateTime($event->created_at) }}
                                            @if ($event->from_status)
                                                &middot; moved from {{ \App\Support\ApplicationView::meta($event->from_status->value)['label'] }}
                                            @endif
                                        </div>
                                        @if ($event->note)
                                            <p class="small mb-0 mt-1">{{ $event->note }}</p>
                                        @endif
                                    </li>
                                @empty
                                    <li class="application-timeline-item">
                                        <span class="application-timeline-dot bg-primary" aria-hidden="true"></span>
                                        <div class="fw-medium">{{ $meta['label'] }}</div>
                                        <div class="small text-secondary">{{ \App\Support\JobView::dateTime($application->created_at) }}</div>
                                        <p class="small mb-0 mt-1">Application submitted.</p>
                                    </li>
                                @endforelse
                            </ul>
                        </div>
                    </section>

                    <section class="card border-0 shadow-sm mb-4">
                        <div class="card-body p-4 p-md-5">
                            <h2 class="h6 text-uppercase text-secondary fw-semibold mb-3">Interviews</h2>
                            @if ($interviews->isEmpty())
                                <p class="text-secondary small mb-0">No interviews scheduled yet. We will update this section when the recruiter schedules one.</p>
                            @else
                                <div class="d-grid gap-3">
                                    @foreach ($interviews as $interview)
                                        <div class="border rounded-3 p-3">
                                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                                <div>
                                                    <div class="fw-semibold">
                                                        {{ \App\Support\JobView::date($interview->interview_date) }}
                                                        @if ($interview->interview_time) at {{ $interview->interview_time }} @endif
                                                    </div>
                                                    <div class="small text-secondary">
                                                        {{ $interview->type?->label() ?? 'Interview' }}
                                                        @if ($interview->duration_minutes) &middot; {{ $interview->duration_minutes }} minutes @endif
                                                        @if ($interview->interviewer_name) &middot; {{ $interview->interviewer_name }} @endif
                                                    </div>
                                                </div>
                                                <span class="badge rounded-pill {{ \App\Support\ApplicationView::interviewBadge($interview->status?->value ?? '') }}">
                                                    {{ $interview->status?->label() ?? 'Interview' }}
                                                </span>
                                            </div>

                                            @if ($interview->meeting_link || $interview->location)
                                                <div class="d-flex flex-wrap gap-2 mt-3">
                                                    @if ($interview->meeting_link)
                                                        <a class="btn btn-sm btn-primary" href="{{ $interview->meeting_link }}" target="_blank" rel="noreferrer">Join meeting</a>
                                                    @endif
                                                    @if ($interview->location)
                                                        <span class="small text-secondary align-self-center">Location: {{ $interview->location }}</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </section>

                    <section class="card border-0 shadow-sm">
                        <div class="card-body p-4 p-md-5">
                            <h2 class="h6 text-uppercase text-secondary fw-semibold mb-3">Your application</h2>
                            <h3 class="h6 fw-semibold">Cover letter</h3>
                            <p class="text-secondary mb-4" style="white-space: pre-line;">
                                {{ $application->cover_letter ?: 'No cover letter was submitted.' }}
                            </p>

                            @if ($application->additional_information)
                                <h3 class="h6 fw-semibold">Additional information</h3>
                                <p class="text-secondary mb-0" style="white-space: pre-line;">{{ $application->additional_information }}</p>
                            @endif
                        </div>
                    </section>
                </div>

                <div class="col-lg-4">
                    <section class="card border-0 shadow-sm mb-4">
                        <div class="card-body p-4">
                            <h2 class="h6 text-uppercase text-secondary fw-semibold mb-3">Job overview</h2>
                            <dl class="row small mb-0">
                                <dt class="col-5 text-secondary fw-normal">Location</dt>
                                <dd class="col-7 text-end">{{ $job?->location ?: '—' }}</dd>

                                <dt class="col-5 text-secondary fw-normal">Category</dt>
                                <dd class="col-7 text-end">{{ $job?->category?->name ?: '—' }}</dd>

                                <dt class="col-5 text-secondary fw-normal">Employment</dt>
                                <dd class="col-7 text-end">{{ $job?->employmentType?->name ?: '—' }}</dd>

                                <dt class="col-5 text-secondary fw-normal">Experience</dt>
                                <dd class="col-7 text-end">{{ $job?->experienceLevel?->name ?: '—' }}</dd>

                                <dt class="col-5 text-secondary fw-normal">Salary</dt>
                                <dd class="col-7 text-end">{{ $job ? \App\Support\JobView::salary($job) : '—' }}</dd>

                                <dt class="col-5 text-secondary fw-normal">Deadline</dt>
                                <dd class="col-7 text-end">{{ $job?->application_deadline ? \App\Support\JobView::date($job->application_deadline) : 'Open until filled' }}</dd>

                                <dt class="col-5 text-secondary fw-normal">Job status</dt>
                                <dd class="col-7 text-end">{{ $job?->isOpen() ? 'Open' : 'Closed' }}</dd>
                            </dl>
                        </div>
                    </section>

                    <section class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <h2 class="h6 text-uppercase text-secondary fw-semibold mb-3">CV submitted</h2>
                            <div class="small text-secondary mb-3">{{ $application->cv_original_name ?: 'No CV attached' }}</div>
                            <a class="btn btn-outline-secondary btn-sm w-100" href="{{ route('jobs.index') }}">Browse similar jobs</a>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
@endsection
