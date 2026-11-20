@extends('admin.layouts.master')

@section('title', 'Reports')
@section('heading', 'Reports')
@section('subheading', 'Recruitment performance, conversion and sourcing insights')

@section('content')
    @php
        $query = array_filter($filters, fn ($value) => filled($value));
        $formatTrend = function ($value) {
            if ($value === null) return 'No prior-period data';
            return ($value >= 0 ? '+' : '').number_format((float) $value, 1).'% vs previous period';
        };
        $maxApplications = max(1, (int) (collect($report['applications_trend'])->max('total') ?? 0));
        $maxFunnel = max(1, (int) (collect($report['funnel'])->max('total') ?? 0));
        $maxGrowth = max(1, (int) (collect($report['candidate_growth'])->max('total') ?? 0));
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
            <div class="text-secondary">@yield('subheading')</div>
        </div>
        <div class="small text-secondary">
            Period: {{ $report['range']['from'] }} to {{ $report['range']['to'] }} &middot; {{ $report['range']['days'] }} days
        </div>
    </div>

    <x-admin.filter action="{{ route('admin.reports.index') }}" class="mb-4">
        <div class="col-md-3">
            <label class="form-label small fw-semibold" for="filter-from">From</label>
            <input class="form-control form-control-sm" id="filter-from" name="date_from" type="date" value="{{ $filters['date_from'] ?? $report['range']['from'] }}">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold" for="filter-to">To</label>
            <input class="form-control form-control-sm" id="filter-to" name="date_to" type="date" value="{{ $filters['date_to'] ?? $report['range']['to'] }}">
        </div>
        <div class="col-md-2">
            <x-admin.button type="submit" size="sm" icon="bi-calendar-range">Apply range</x-admin.button>
        </div>
        @if (auth()->user()?->can('reports.export'))
            <div class="col-md-4">
                <div class="small fw-semibold mb-1">Export CSV</div>
                <div class="d-flex flex-wrap gap-1">
                    @foreach ($exportTypes as $type)
                        <x-admin.button
                            href="{{ route('admin.reports.export', array_merge(['type' => $type], $query)) }}"
                            size="sm"
                            variant="outline-secondary"
                        >{{ str_replace('_', ' ', $type) }}</x-admin.button>
                    @endforeach
                </div>
            </div>
        @endif
    </x-admin.filter>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-4 col-xl-2">
            <x-admin.stat label="New candidates" :value="number_format($report['summary']['new_candidates'])" icon="bi-person-plus" tone="primary" :trend="$formatTrend($report['summary']['trends']['candidates'] ?? null)" />
        </div>
        <div class="col-6 col-lg-4 col-xl-2">
            <x-admin.stat label="Applications" :value="number_format($report['summary']['applications'])" icon="bi-file-earmark-text" tone="info" :trend="$formatTrend($report['summary']['trends']['applications'] ?? null)" />
        </div>
        <div class="col-6 col-lg-4 col-xl-2">
            <x-admin.stat label="Jobs posted" :value="number_format($report['summary']['jobs_posted'])" icon="bi-briefcase" tone="secondary" :trend="$formatTrend($report['summary']['trends']['jobs'] ?? null)" />
        </div>
        <div class="col-6 col-lg-4 col-xl-2">
            <x-admin.stat label="Interviews" :value="number_format($report['summary']['interviews'])" icon="bi-calendar-event" tone="warning" :trend="$formatTrend($report['summary']['trends']['interviews'] ?? null)" />
        </div>
        <div class="col-6 col-lg-4 col-xl-2">
            <x-admin.stat label="Selected" :value="number_format($report['summary']['selected'])" icon="bi-trophy" tone="success" :trend="$formatTrend($report['summary']['trends']['selected'] ?? null)" />
        </div>
        <div class="col-6 col-lg-4 col-xl-2">
            <x-admin.stat label="Conversion" :value="number_format((float) $report['summary']['conversion_rate'], 1).'%'" icon="bi-graph-up" tone="primary" :trend="'From '.number_format($report['summary']['applications']).' applications'" />
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <x-admin.card title="Application trend" subtitle="Applications received per day or week in the selected period">
                @forelse ($report['applications_trend'] as $point)
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="small text-secondary" style="width: 68px">{{ $point['label'] }}</span>
                        <div class="progress flex-grow-1" style="height: 18px">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $maxApplications > 0 ? round(($point['total'] / $maxApplications) * 100) : 0 }}%" aria-valuenow="{{ $point['total'] }}" aria-valuemin="0" aria-valuemax="{{ $maxApplications }}">
                                {{ $point['total'] }}
                            </div>
                        </div>
                    </div>
                @empty
                    <x-admin.empty message="No application activity in this period." icon="bi-bar-chart" />
                @endforelse
            </x-admin.card>
        </div>
        <div class="col-xl-4">
            <x-admin.card title="Applications by status" subtitle="Current pipeline distribution">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            @foreach ($report['applications_by_status'] as $item)
                                <tr>
                                    <td><x-admin.badge :status="$item['status']" :value="$item['label']" /></td>
                                    <td class="text-end fw-semibold">{{ $item['total'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-admin.card>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <x-admin.card title="Recruitment funnel" subtitle="Candidate movement through the selection process">
                @foreach ($report['funnel'] as $stage)
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="small text-secondary" style="width: 110px">{{ $stage['label'] }}</span>
                        <div class="progress flex-grow-1" style="height: 18px">
                            <div class="progress-bar bg-info" role="progressbar" style="width: {{ $maxFunnel > 0 ? round(($stage['total'] / $maxFunnel) * 100) : 0 }}%" aria-valuenow="{{ $stage['total'] }}" aria-valuemin="0" aria-valuemax="{{ $maxFunnel }}">
                                {{ $stage['total'] }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </x-admin.card>
        </div>
        <div class="col-lg-6">
            <x-admin.card title="Candidate growth" subtitle="Registrations by month">
                @forelse ($report['candidate_growth'] as $point)
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="small text-secondary" style="width: 80px">{{ $point['label'] }}</span>
                        <div class="progress flex-grow-1" style="height: 18px">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $maxGrowth > 0 ? round(($point['total'] / $maxGrowth) * 100) : 0 }}%" aria-valuenow="{{ $point['total'] }}" aria-valuemin="0" aria-valuemax="{{ $maxGrowth }}">
                                {{ $point['total'] }}
                            </div>
                        </div>
                    </div>
                @empty
                    <x-admin.empty message="No candidate registrations in this period." icon="bi-people" />
                @endforelse
            </x-admin.card>
        </div>
    </div>

    <x-admin.card title="Status distributions" subtitle="Applications, jobs and interviews created in the selected period">
        <div class="row g-4">
            @foreach ([
                'Applications' => $report['applications_by_status'],
                'Jobs' => $report['jobs_by_status'],
                'Interviews' => $report['interviews_by_status'],
            ] as $label => $items)
                <div class="col-md-4">
                    <div class="fw-semibold mb-2">{{ $label }}</div>
                    <div class="d-flex flex-wrap gap-1">
                        @forelse ($items as $item)
                            <span class="badge text-bg-light border">
                                {{ $item['label'] }} <span class="badge text-bg-primary rounded-pill">{{ $item['total'] }}</span>
                            </span>
                        @empty
                            <span class="small text-secondary">No data.</span>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </x-admin.card>

    <div class="row g-4">
        <div class="col-lg-4">
            <x-admin.card title="Top jobs" subtitle="Most applications in this period">
                @forelse ($report['top_jobs'] as $job)
                    <div class="d-flex justify-content-between gap-2 border-bottom py-2">
                        <span class="small">{{ $job['title'] }}</span>
                        <span class="badge text-bg-light border flex-shrink-0">{{ $job['applications_count'] }}</span>
                    </div>
                @empty
                    <x-admin.empty message="No application activity in this period." icon="bi-briefcase" />
                @endforelse
            </x-admin.card>
        </div>
        <div class="col-lg-4">
            <x-admin.card title="Top candidate categories" subtitle="Candidate registrations by professional category">
                @forelse ($report['categories'] as $category)
                    <div class="d-flex justify-content-between gap-2 border-bottom py-2">
                        <span class="small">{{ $category['label'] }}</span>
                        <span class="badge text-bg-light border flex-shrink-0">{{ $category['total'] }}</span>
                    </div>
                @empty
                    <x-admin.empty message="No candidates in this period." icon="bi-people" />
                @endforelse
            </x-admin.card>
        </div>
        <div class="col-lg-4">
            <x-admin.card title="Most common skills" subtitle="Skills recorded on candidate profiles">
                @forelse ($report['top_skills'] as $skill)
                    <div class="d-flex justify-content-between gap-2 border-bottom py-2">
                        <span class="small">{{ $skill['label'] }}</span>
                        <span class="badge text-bg-light border flex-shrink-0">{{ $skill['total'] }}</span>
                    </div>
                @empty
                    <x-admin.empty message="No skills recorded yet." icon="bi-puzzle" />
                @endforelse
            </x-admin.card>
        </div>
    </div>
@endsection
