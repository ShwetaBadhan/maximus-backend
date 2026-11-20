@extends('layouts.public')

@section('title', 'Find jobs | '.config('app.name'))

@section('content')
    @php
        $hasFilters = collect(['keyword', 'location', 'job_category_id', 'employment_type_id', 'experience_level_id', 'salary_min', 'sort'])
            ->contains(fn ($key) => request()->filled($key));
    @endphp

    <div class="bg-brand-soft py-5 min-vh-100">
        <div class="container py-3">
            <div class="mb-4">
                <h1 class="h2 fw-bold mb-1">Find your next role</h1>
                <p class="text-secondary mb-0">
                    {{ $jobs->total() }} open {{ $jobs->total() === 1 ? 'position' : 'positions' }}
                </p>
            </div>

            <div class="row g-4">
                <aside class="col-lg-4 col-xl-3">
                    <form class="card border-0 shadow-sm" method="GET" action="{{ route('jobs.index') }}">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="h6 text-uppercase text-secondary fw-semibold mb-0">Filters</h2>
                                @if ($hasFilters)
                                    <a class="btn btn-link btn-sm p-0" href="{{ route('jobs.index') }}">Clear</a>
                                @endif
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-medium" for="keyword">Keyword</label>
                                <input class="form-control" id="keyword" name="keyword" type="search" value="{{ request('keyword') }}" placeholder="Job title or skill">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-medium" for="location">Location</label>
                                <input class="form-control" id="location" name="location" type="text" value="{{ request('location') }}" placeholder="City or country">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-medium" for="job_category_id">Category</label>
                                <select class="form-select" id="job_category_id" name="job_category_id">
                                    <option value="">All categories</option>
                                    @foreach ($facets['job_categories'] as $category)
                                        <option value="{{ $category['id'] }}" @selected((string) request('job_category_id') === (string) $category['id'])>
                                            {{ $category['name'] }} ({{ $category['count'] }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-medium" for="employment_type_id">Employment type</label>
                                <select class="form-select" id="employment_type_id" name="employment_type_id">
                                    <option value="">Any type</option>
                                    @foreach ($facets['employment_types'] as $type)
                                        <option value="{{ $type['id'] }}" @selected((string) request('employment_type_id') === (string) $type['id'])>
                                            {{ $type['name'] }} ({{ $type['count'] }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-medium" for="experience_level_id">Experience level</label>
                                <select class="form-select" id="experience_level_id" name="experience_level_id">
                                    <option value="">Any level</option>
                                    @foreach ($facets['experience_levels'] as $level)
                                        <option value="{{ $level['id'] }}" @selected((string) request('experience_level_id') === (string) $level['id'])>
                                            {{ $level['name'] }} ({{ $level['count'] }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-medium" for="salary_min">Minimum salary</label>
                                <input class="form-control" id="salary_min" name="salary_min" type="number" min="0" value="{{ request('salary_min') }}" placeholder="e.g. 5000">
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-medium" for="sort">Sort by</label>
                                <select class="form-select" id="sort" name="sort">
                                    <option value="latest" @selected(request('sort', 'latest') === 'latest')>Latest</option>
                                    <option value="salary_high" @selected(request('sort') === 'salary_high')>Highest salary</option>
                                    <option value="salary_low" @selected(request('sort') === 'salary_low')>Lowest salary</option>
                                    <option value="deadline" @selected(request('sort') === 'deadline')>Closing soon</option>
                                </select>
                            </div>

                            <button class="btn btn-primary w-100" type="submit">Apply filters</button>
                        </div>
                    </form>
                </aside>

                <div class="col-lg-8 col-xl-9">
                    @if ($jobs->isEmpty())
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-5 text-center">
                                <h2 class="h4 fw-semibold">No jobs match your filters</h2>
                                <p class="text-secondary mb-4">Try a different keyword or widen your search to see more opportunities.</p>
                                <a class="btn btn-outline-primary" href="{{ route('jobs.index') }}">Clear filters</a>
                            </div>
                        </div>
                    @else
                        <div class="row g-4">
                            @foreach ($jobs as $job)
                                <div class="col-md-6">
                                    @include('public.partials.job-card', ['job' => $job])
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-4">
                            {{ $jobs->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
