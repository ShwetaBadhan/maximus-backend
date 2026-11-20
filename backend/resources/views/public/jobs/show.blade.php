@extends('layouts.public')

@section('title', ($job->meta_title ?: $job->title).' | '.config('app.name'))
@section('meta_description', $job->meta_description ?: 'View this opportunity on '.config('app.name').'.')

@section('content')
    @php
        $company = $job->company;
        $industries = $company?->relationLoaded('industries') ? $company->industries : collect();
        $sections = [
            ['title' => 'About the role', 'html' => $job->description],
            ['title' => 'Responsibilities', 'html' => $job->responsibilities],
            ['title' => 'Requirements', 'html' => $job->requirements],
            ['title' => 'Benefits', 'html' => $job->benefits],
        ];
    @endphp

    <div class="bg-brand-soft py-4 border-bottom">
        <div class="container">
            <a class="small text-decoration-none" href="{{ route('jobs.index') }}">&larr; Back to jobs</a>
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mt-3">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        @if ($job->is_featured)
                            <span class="badge text-bg-warning">Featured</span>
                        @endif
                        <span class="badge {{ $job->isOpen() ? 'text-bg-success' : 'text-bg-secondary' }}">
                            {{ $job->isOpen() ? 'Open' : 'Closed' }}
                        </span>
                        @if ($job->category)
                            <span class="badge rounded-pill bg-white text-primary-brand border">{{ $job->category->name }}</span>
                        @endif
                        @foreach ($industries as $industry)
                            <span class="badge rounded-pill bg-white text-primary-brand border">{{ $industry->name }}</span>
                        @endforeach
                    </div>

                    <h1 class="h2 fw-bold mb-2">{{ $job->title }}</h1>

                    @if ($company)
                        <div class="d-flex align-items-center gap-2 mb-2">
                            @if ($company->logoUrl())
                                <img src="{{ $company->logoUrl() }}" alt="" width="36" height="36" class="rounded border object-fit-contain bg-white">
                            @else
                                <span class="brand-mark" style="width: 36px; height: 36px; font-size: 13px;">{{ mb_substr($company->name, 0, 2) }}</span>
                            @endif
                            <div class="small">
                                <div class="fw-semibold text-dark">{{ $company->name }}</div>
                                <div class="text-secondary">{{ $company->company_id }}</div>
                            </div>
                        </div>
                    @endif

                    <div class="text-secondary">
                        {{ $job->location }}
                        @if ($job->employmentType) &middot; {{ $job->employmentType->name }} @endif
                        @if ($job->experienceLevel) &middot; {{ $job->experienceLevel->name }} @endif
                    </div>
                </div>

                <div class="text-lg-end">
                    <div class="h5 fw-semibold mb-1">{{ \App\Support\JobView::salary($job) }}</div>
                    <div class="small text-secondary">
                        {{ $job->application_deadline ? 'Apply by '.\App\Support\JobView::date($job->application_deadline) : 'Open until filled' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        @foreach ($sections as $section)
                            @if (filled($section['html']))
                                <section class="{{ $loop->last ? 'mb-0' : 'mb-4' }}">
                                    <h2 class="h5 fw-semibold mb-3">{{ $section['title'] }}</h2>
                                    <div class="job-content">{!! $section['html'] !!}</div>
                                </section>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h2 class="h6 text-uppercase text-secondary fw-semibold mb-3">Job overview</h2>
                        <dl class="row small mb-4">
                            <dt class="col-5 text-secondary fw-normal">Location</dt>
                            <dd class="col-7 text-end">{{ $job->location }}</dd>

                            <dt class="col-5 text-secondary fw-normal">Category</dt>
                            <dd class="col-7 text-end">{{ $job->category?->name ?? '—' }}</dd>

                            <dt class="col-5 text-secondary fw-normal">Industries</dt>
                            <dd class="col-7 text-end">{{ $industries->isNotEmpty() ? $industries->pluck('name')->join(', ') : '—' }}</dd>

                            <dt class="col-5 text-secondary fw-normal">Company</dt>
                            <dd class="col-7 text-end">{{ $company?->name ?? '—' }}</dd>

                            <dt class="col-5 text-secondary fw-normal">Employment</dt>
                            <dd class="col-7 text-end">{{ $job->employmentType?->name ?? '—' }}</dd>

                            <dt class="col-5 text-secondary fw-normal">Experience</dt>
                            <dd class="col-7 text-end">{{ $job->experienceLevel?->name ?? '—' }}</dd>

                            <dt class="col-5 text-secondary fw-normal">Vacancies</dt>
                            <dd class="col-7 text-end">{{ $job->vacancies_count }}</dd>

                            <dt class="col-5 text-secondary fw-normal">Posted</dt>
                            <dd class="col-7 text-end">{{ \App\Support\JobView::date($job->published_at) ?? '—' }}</dd>
                        </dl>

                        @if ($company?->short_introduction)
                            <div class="border-top pt-3 mb-4">
                                <h3 class="h6 text-uppercase text-secondary fw-semibold mb-2">About {{ $company->name }}</h3>
                                <p class="small text-secondary mb-0" style="white-space: pre-wrap;">{{ $company->short_introduction }}</p>
                            </div>
                        @endif

                        @if (! $job->isOpen())
                            <button class="btn btn-secondary w-100" type="button" disabled>Applications closed</button>
                        @elseif (! auth()->check())
                            <a class="btn btn-primary w-100" href="{{ route('login') }}">Sign in to apply</a>
                        @elseif (auth()->user()?->isAdmin())
                            <div class="alert alert-info small mb-0">Sign in with a candidate account to apply for this role.</div>
                        @elseif ($applyState['reason'] === 'already_applied')
                            <button class="btn btn-success w-100" type="button" disabled>Already applied</button>
                            <a class="btn btn-outline-secondary btn-sm w-100 mt-2" href="{{ route('applications.index') }}">Track application status</a>
                        @elseif ($applyState['reason'] === 'cv_required')
                            <a class="btn btn-primary w-100" href="{{ route('profile.edit') }}">Add a CV to apply</a>
                        @else
                            <form method="POST" action="{{ route('jobs.apply', $job->slug) }}">
                                @csrf
                                <button class="btn btn-primary w-100" type="submit">Apply now</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if ($similarJobs->isNotEmpty())
            <section class="mt-5">
                <h2 class="h4 fw-bold mb-4">Similar jobs</h2>
                <div class="row g-4">
                    @foreach ($similarJobs as $similarJob)
                        <div class="col-md-6 col-xl-3">
                            @include('public.partials.job-card', ['job' => $similarJob])
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
