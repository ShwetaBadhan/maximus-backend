@php
    $company = $job->company;
    $industries = $company?->relationLoaded('industries') ? $company->industries : collect();
@endphp

<article class="card border-0 shadow-sm h-100">
    <div class="card-body p-4 d-flex flex-column">
        @if ($company)
            <div class="d-flex align-items-center gap-2 mb-3">
                @if ($company->logoUrl())
                    <img src="{{ $company->logoUrl() }}" alt="" width="32" height="32" class="rounded border object-fit-contain bg-white">
                @else
                    <span class="brand-mark" style="width: 32px; height: 32px; font-size: 12px;">{{ mb_substr($company->name, 0, 2) }}</span>
                @endif
                <div class="small">
                    <div class="fw-semibold text-dark">{{ $company->name }}</div>
                    <div class="text-secondary">{{ $company->company_id }}</div>
                </div>
            </div>
        @endif

        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <h3 class="h5 fw-semibold mb-0">
                <a class="text-decoration-none text-reset stretched-link" href="{{ route('jobs.show', $job->slug) }}">{{ $job->title }}</a>
            </h3>
            @if ($job->is_featured)
                <span class="badge text-bg-warning flex-shrink-0">Featured</span>
            @endif
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach ($industries as $industry)
                <span class="badge rounded-pill bg-brand-soft text-primary-brand">{{ $industry->name }}</span>
            @endforeach
            @if ($job->category)
                <span class="badge rounded-pill bg-brand-soft text-primary-brand">{{ $job->category->name }}</span>
            @endif
            @if ($job->employmentType)
                <span class="badge rounded-pill text-bg-light text-secondary border">{{ $job->employmentType->name }}</span>
            @endif
            @if ($job->experienceLevel)
                <span class="badge rounded-pill text-bg-light text-secondary border">{{ $job->experienceLevel->name }}</span>
            @endif
        </div>

        <ul class="list-unstyled small text-secondary d-grid gap-2 mb-4">
            <li><span class="fw-medium text-dark">Location:</span> {{ $job->location }}</li>
            <li><span class="fw-medium text-dark">Salary:</span> {{ \App\Support\JobView::salary($job) }}</li>
            <li>
                <span class="fw-medium text-dark">Deadline:</span>
                {{ $job->application_deadline ? \App\Support\JobView::date($job->application_deadline) : 'Open until filled' }}
            </li>
        </ul>

        <div class="mt-auto d-flex justify-content-between align-items-center small text-secondary">
            <span>{{ \App\Support\JobView::ago($job->published_at) }}</span>
            @if ($job->isOpen())
                <span class="text-success fw-medium">Open</span>
            @else
                <span class="text-danger fw-medium">Closed</span>
            @endif
        </div>
    </div>
</article>
