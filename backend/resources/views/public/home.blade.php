@extends('layouts.public')

@section('title', config('app.name').' | Careers & Recruitment')

@section('content')
    <section class="hero py-5">
        <div class="container py-5">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <span class="badge text-bg-light text-dark mb-3 px-3 py-2 fw-semibold">Careers built around you</span>
                    <h1 class="display-5 fw-bold mb-3">
                        Find work that <span class="text-accent">moves you forward</span>
                    </h1>
                    <p class="lead mb-4">
                        Maximus brings together ambitious candidates and trusted employers. Build your profile,
                        explore hand-picked roles and apply with confidence.
                    </p>

                    <form class="bg-white rounded-3 p-2 shadow-sm mb-4" method="GET" action="{{ route('jobs.index') }}">
                        <div class="row g-2">
                            <div class="col-md-5">
                                <label class="visually-hidden" for="home-keyword">Keyword</label>
                                <input class="form-control border-0" id="home-keyword" name="keyword" type="search" placeholder="Job title or skill">
                            </div>
                            <div class="col-md-4">
                                <label class="visually-hidden" for="home-location">Location</label>
                                <input class="form-control border-0" id="home-location" name="location" type="text" placeholder="City or country">
                            </div>
                            <div class="col-md-3 d-grid">
                                <button class="btn btn-primary" type="submit">Search jobs</button>
                            </div>
                        </div>
                    </form>

                    <div class="d-flex flex-wrap gap-3">
                        <a class="btn btn-accent px-4" href="{{ route('jobs.index') }}">Browse all jobs</a>
                        @auth
                            @if (auth()->user()?->isAdmin())
                                <a class="btn btn-outline-light px-4" href="{{ route('admin.dashboard') }}">Go to dashboard</a>
                            @else
                                <a class="btn btn-outline-light px-4" href="{{ route('dashboard') }}">Go to dashboard</a>
                            @endif
                        @else
                            <a class="btn btn-outline-light px-4" href="{{ route('register') }}">Create account</a>
                        @endauth
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="bg-white text-dark rounded-4 shadow-lg p-4">
                        <h2 class="h5 fw-bold mb-3">Why Maximus?</h2>
                        <ul class="list-unstyled d-grid gap-3 mb-0">
                            <li class="d-flex gap-3">
                                <span class="step-badge">1</span>
                                <span>Verified employers and genuine opportunities.</span>
                            </li>
                            <li class="d-flex gap-3">
                                <span class="step-badge">2</span>
                                <span>One profile, unlimited applications.</span>
                            </li>
                            <li class="d-flex gap-3">
                                <span class="step-badge">3</span>
                                <span>Real-time application updates.</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($latestJobs->isNotEmpty())
        <section class="py-5">
            <div class="container">
                <div class="d-flex justify-content-between align-items-end mb-4">
                    <div>
                        <h2 class="fw-bold mb-1">Latest opportunities</h2>
                        <p class="text-secondary mb-0">Fresh roles added by our recruitment team.</p>
                    </div>
                    <a class="btn btn-outline-primary" href="{{ route('jobs.index') }}">View all</a>
                </div>
                <div class="row g-4">
                    @foreach ($latestJobs as $job)
                        <div class="col-md-6 col-lg-4">
                            @include('public.partials.job-card', ['job' => $job])
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="py-5 bg-brand-soft">
        <div class="container py-4">
            <div class="text-center mb-5">
                <h2 class="fw-bold">How it works</h2>
                <p class="text-secondary mb-0">Three simple steps from first visit to first interview.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-4">
                            <span class="step-badge mb-3">1</span>
                            <h3 class="h5 fw-semibold">Create your profile</h3>
                            <p class="text-secondary mb-0">Tell us about your experience, skills and the roles you are looking for.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-4">
                            <span class="step-badge mb-3">2</span>
                            <h3 class="h5 fw-semibold">Discover opportunities</h3>
                            <p class="text-secondary mb-0">Browse curated roles from trusted employers and save the ones you like.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-4">
                            <span class="step-badge mb-3">3</span>
                            <h3 class="h5 fw-semibold">Apply with confidence</h3>
                            <p class="text-secondary mb-0">Submit your CV and cover letter in a few clicks, then track every application.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
