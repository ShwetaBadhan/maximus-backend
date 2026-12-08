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

    <style>
        .pf {
            --f-blue: #1d4ed8;
            --f-blue-dark: #1e3a8a;
            --f-green: #65a30d;
            --f-ink: #0f172a;
            --f-text: #334155;
            --f-muted: #64748b;
            --f-line: #e5e9f0;
            --f-soft: #f6f8fb;
            --f-danger: #dc2626;
            --f-warning: #d97706;
            color: var(--f-text);
        }
        .pf a { text-decoration: none; }

        /* Panels */
        .pf .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .pf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .pf .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
        .pf .panel-icon.green { background: #ecfccb; color: #3f6212; }
        .pf .panel-icon.amber { background: #fef3c7; color: #92400e; }
        .pf .panel-icon.purple { background: #f3e8ff; color: #6b21a8; }
        .pf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .pf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .pf .panel-body { padding: 1.35rem; }

        /* Filters */
        .pf .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); display: block; }
        .pf .form-control { width: 100%; min-height: 2.8rem; padding: .5rem .9rem; border-radius: .7rem; border: 1px solid var(--f-line); background-color: var(--f-soft); font-size: .9rem; color: var(--f-ink); transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .pf .form-control:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); outline: none; }

        .pf .filter-row { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1.25rem 2rem; }
        .pf .filter-group { display: flex; flex-wrap: wrap; align-items: flex-end; gap: .85rem; }
        .pf .filter-field { display: flex; flex-direction: column; }
        .pf .date-input { width: 168px; }
        .pf .filter-group .btn-primary-x { height: 2.8rem; }
        .pf .filter-export { display: flex; flex-direction: column; align-items: flex-end; }
        .pf .export-chips { display: flex; flex-wrap: wrap; gap: .5rem; justify-content: flex-end; max-width: 340px; }

        /* Stats */
        .pf .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .pf .stat { display: flex; flex-direction: column; padding: 1.2rem; background: #fff; border: 1px solid var(--f-line); border-radius: .85rem; transition: border-color .15s, box-shadow .15s; }
        .pf .stat:hover { border-color: #cdd7ea; box-shadow: 0 6px 18px -12px rgba(29, 78, 216, .25); }
        .pf .stat-head { display: flex; align-items: center; gap: .6rem; margin-bottom: .6rem; }
        .pf .stat-icon { flex: none; width: 2rem; height: 2rem; display: grid; place-items: center; border-radius: .55rem; font-size: .95rem; }
        .pf .stat-icon.blue { background: #e3ebff; color: var(--f-blue); }
        .pf .stat-icon.green { background: #ecfccb; color: #3f6212; }
        .pf .stat-icon.amber { background: #fef3c7; color: #92400e; }
        .pf .stat-icon.purple { background: #f3e8ff; color: #6b21a8; }
        .pf .stat-icon.gray { background: #f1f5f9; color: #475569; }
        .pf .stat-label { font-size: .76rem; font-weight: 600; color: var(--f-muted); text-transform: uppercase; letter-spacing: .03em; }
        .pf .stat-value { font-size: 1.5rem; font-weight: 800; color: var(--f-ink); letter-spacing: -.02em; line-height: 1.2; margin-bottom: .3rem; }
        .pf .stat-trend { font-size: .76rem; color: var(--f-muted); line-height: 1.4; }
        .pf .stat-trend.positive { color: #3f6212; }
        .pf .stat-trend.negative { color: #991b1b; }

        /* Progress Bars */
        .pf .bar-row { display: flex; align-items: center; gap: .75rem; margin-bottom: .75rem; }
        .pf .bar-row:last-child { margin-bottom: 0; }
        .pf .bar-label { flex: none; width: 110px; font-size: .84rem; color: var(--f-muted); font-weight: 500; }
        .pf .bar-track { flex: 1; height: 1.6rem; background: var(--f-soft); border-radius: .5rem; overflow: hidden; border: 1px solid var(--f-line); }
        .pf .bar-fill { height: 100%; display: flex; align-items: center; justify-content: flex-end; padding: 0 .6rem; font-size: .78rem; font-weight: 700; color: #fff; transition: width .3s ease; }
        .pf .bar-fill.blue { background: linear-gradient(90deg, #3b82f6, #1d4ed8); }
        .pf .bar-fill.green { background: linear-gradient(90deg, #84cc16, #65a30d); }
        .pf .bar-fill.amber { background: linear-gradient(90deg, #f59e0b, #d97706); }
        .pf .bar-fill.purple { background: linear-gradient(90deg, #a855f7, #7c3aed); }

        /* Table */
        .pf table { width: 100%; border-collapse: collapse; }
        .pf td { padding: .75rem 0; border-bottom: 1px solid #f1f4f8; }
        .pf tr:last-child td { border-bottom: 0; }
        .pf .text-end { text-align: right; }
        .pf .fw-semibold { font-weight: 600; color: var(--f-ink); }

        /* Badges */
        .pf .badge-x { display: inline-flex; align-items: center; gap: .3rem; padding: .25rem .6rem; border-radius: .45rem; font-size: .78rem; font-weight: 700; }
        .pf .badge-x.success { background: #ecfccb; color: #3f6212; }
        .pf .badge-x.warning { background: #fef3c7; color: #92400e; }
        .pf .badge-x.danger { background: #fee2e2; color: #991b1b; }
        .pf .badge-x.secondary { background: #f1f5f9; color: #475569; }
        .pf .badge-x.info { background: #e3ebff; color: var(--f-blue-dark); }
        .pf .badge-x.neutral { background: var(--f-soft); color: var(--f-text); border: 1px solid var(--f-line); }
        .pf .badge-count { display: inline-flex; align-items: center; justify-content: center; min-width: 1.5rem; height: 1.5rem; padding: 0 .4rem; border-radius: .75rem; background: var(--f-blue); color: #fff; font-size: .72rem; font-weight: 700; margin-left: .3rem; }

        /* List Items */
        .pf .list-item { display: flex; justify-content: space-between; align-items: center; gap: .75rem; padding: .75rem 0; border-bottom: 1px solid #f1f4f8; }
        .pf .list-item:last-child { border-bottom: 0; }
        .pf .list-item-label { font-size: .88rem; color: var(--f-text); }
        .pf .list-item-value { flex: none; }

        /* Empty State */
        .pf .empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 2.5rem 1rem; text-align: center; }
        .pf .empty-state .bi { font-size: 2.5rem; color: #cbd5e1; margin-bottom: .75rem; }
        .pf .empty-state .empty-title { font-size: .95rem; font-weight: 600; color: var(--f-ink); margin-bottom: .25rem; }

        /* Buttons */
        .pf .btn-primary-x, .pf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.3rem; border-radius: .65rem; font-size: .9rem; font-weight: 700; transition: all .15s; border: 0; cursor: pointer; }
        .pf .btn-primary-x { background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .pf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .pf .btn-ghost-x { border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .pf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }
        .pf .btn-sm { height: 2.2rem; padding: 0 .8rem; font-size: .82rem; }

        /* Actions */
        .pf .actions { display: flex; flex-wrap: wrap; gap: .6rem; padding: 1.1rem 1.35rem; border-top: 1px solid #eef1f6; background: #fcfdfe; border-radius: 0 0 .9rem .9rem; }

        @media (prefers-reduced-motion: reduce) { .pf * { transition: none !important; } }
    </style>

    <div class="pf">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
                <div class="text-secondary">@yield('subheading')</div>
            </div>
            <div class="small text-secondary" style="padding: .5rem .9rem; background: var(--f-soft); border-radius: .6rem; border: 1px solid var(--f-line);">
                <i class="bi bi-calendar3 me-1"></i>
                Period: {{ $report['range']['from'] }} to {{ $report['range']['to'] }} · {{ $report['range']['days'] }} days
            </div>
        </div>

        {{-- =================== Filters =================== --}}
        <form method="GET" action="{{ route('admin.reports.index') }}">
            <section class="panel">
                <header class="panel-head">
                    <span class="panel-icon"><i class="bi bi-calendar-range"></i></span>
                    <div>
                        <h2 class="panel-title">Date range</h2>
                        <p class="panel-sub">Select the reporting period</p>
                    </div>
                </header>

                <div class="panel-body">
                    <div class="filter-row">
                        <div class="filter-group">
                            <div class="filter-field">
                                <label class="form-label" for="filter-from">From</label>
                                <input class="form-control date-input" id="filter-from" name="date_from" type="date" value="{{ $filters['date_from'] ?? $report['range']['from'] }}">
                            </div>
                            <div class="filter-field">
                                <label class="form-label" for="filter-to">To</label>
                                <input class="form-control date-input" id="filter-to" name="date_to" type="date" value="{{ $filters['date_to'] ?? $report['range']['to'] }}">
                            </div>
                            <button class="btn-primary-x" type="submit"><i class="bi bi-calendar-range"></i> Apply range</button>
                        </div>

                        @if (auth()->user()?->can('reports.export'))
                            <div class="filter-export">
                                <label class="form-label">Export CSV</label>
                                <div class="export-chips">
                                    @foreach ($exportTypes as $type)
                                        <a class="btn-ghost-x btn-sm" href="{{ route('admin.reports.export', array_merge(['type' => $type], $query)) }}">
                                            <i class="bi bi-download"></i> {{ str_replace('_', ' ', $type) }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        </form>

        {{-- =================== Stats =================== --}}
        <div class="stats">
            <div class="stat">
                <div class="stat-head">
                    <span class="stat-icon blue"><i class="bi bi-person-plus"></i></span>
                    <span class="stat-label">New candidates</span>
                </div>
                <div class="stat-value">{{ number_format($report['summary']['new_candidates']) }}</div>
                <div class="stat-trend {{ ($report['summary']['trends']['candidates'] ?? 0) >= 0 ? 'positive' : 'negative' }}">
                    {{ $formatTrend($report['summary']['trends']['candidates'] ?? null) }}
                </div>
            </div>

            <div class="stat">
                <div class="stat-head">
                    <span class="stat-icon green"><i class="bi bi-file-earmark-text"></i></span>
                    <span class="stat-label">Applications</span>
                </div>
                <div class="stat-value">{{ number_format($report['summary']['applications']) }}</div>
                <div class="stat-trend {{ ($report['summary']['trends']['applications'] ?? 0) >= 0 ? 'positive' : 'negative' }}">
                    {{ $formatTrend($report['summary']['trends']['applications'] ?? null) }}
                </div>
            </div>

            <div class="stat">
                <div class="stat-head">
                    <span class="stat-icon gray"><i class="bi bi-briefcase"></i></span>
                    <span class="stat-label">Jobs posted</span>
                </div>
                <div class="stat-value">{{ number_format($report['summary']['jobs_posted']) }}</div>
                <div class="stat-trend {{ ($report['summary']['trends']['jobs'] ?? 0) >= 0 ? 'positive' : 'negative' }}">
                    {{ $formatTrend($report['summary']['trends']['jobs'] ?? null) }}
                </div>
            </div>

            <div class="stat">
                <div class="stat-head">
                    <span class="stat-icon amber"><i class="bi bi-calendar-event"></i></span>
                    <span class="stat-label">Interviews</span>
                </div>
                <div class="stat-value">{{ number_format($report['summary']['interviews']) }}</div>
                <div class="stat-trend {{ ($report['summary']['trends']['interviews'] ?? 0) >= 0 ? 'positive' : 'negative' }}">
                    {{ $formatTrend($report['summary']['trends']['interviews'] ?? null) }}
                </div>
            </div>

            <div class="stat">
                <div class="stat-head">
                    <span class="stat-icon green"><i class="bi bi-trophy"></i></span>
                    <span class="stat-label">Selected</span>
                </div>
                <div class="stat-value">{{ number_format($report['summary']['selected']) }}</div>
                <div class="stat-trend {{ ($report['summary']['trends']['selected'] ?? 0) >= 0 ? 'positive' : 'negative' }}">
                    {{ $formatTrend($report['summary']['trends']['selected'] ?? null) }}
                </div>
            </div>

            <div class="stat">
                <div class="stat-head">
                    <span class="stat-icon purple"><i class="bi bi-graph-up"></i></span>
                    <span class="stat-label">Conversion</span>
                </div>
                <div class="stat-value">{{ number_format((float) $report['summary']['conversion_rate'], 1) }}%</div>
                <div class="stat-trend">From {{ number_format($report['summary']['applications']) }} applications</div>
            </div>
        </div>

        {{-- =================== Charts Row 1 =================== --}}
        <div class="row g-3 mb-3">
            <div class="col-xl-8">
                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-bar-chart"></i></span>
                        <div>
                            <h2 class="panel-title">Application trend</h2>
                            <p class="panel-sub">Applications received per day or week in the selected period</p>
                        </div>
                    </header>
                    <div class="panel-body">
                        @forelse ($report['applications_trend'] as $point)
                            <div class="bar-row">
                                <span class="bar-label">{{ $point['label'] }}</span>
                                <div class="bar-track">
                                    <div class="bar-fill blue" style="width: {{ $maxApplications > 0 ? round(($point['total'] / $maxApplications) * 100) : 0 }}%;">
                                        {{ $point['total'] }}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="empty-state">
                                <i class="bi bi-bar-chart"></i>
                                <div class="empty-title">No application activity</div>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            <div class="col-xl-4">
                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon green"><i class="bi bi-pie-chart"></i></span>
                        <div>
                            <h2 class="panel-title">Applications by status</h2>
                            <p class="panel-sub">Current pipeline distribution</p>
                        </div>
                    </header>
                    <div class="panel-body">
                        <table>
                            <tbody>
                                @foreach ($report['applications_by_status'] as $item)
                                    @php
                                        $statusClass = match($item['status']) {
                                            'shortlisted', 'interviewed' => 'success',
                                            'pending', 'under_review' => 'warning',
                                            'rejected' => 'danger',
                                            default => 'secondary'
                                        };
                                    @endphp
                                    <tr>
                                        <td><span class="badge-x {{ $statusClass }}">{{ $item['label'] }}</span></td>
                                        <td class="text-end fw-semibold">{{ $item['total'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>

        {{-- =================== Charts Row 2 =================== --}}
        <div class="row g-3 mb-3">
            <div class="col-lg-6">
                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon amber"><i class="bi bi-funnel"></i></span>
                        <div>
                            <h2 class="panel-title">Recruitment funnel</h2>
                            <p class="panel-sub">Candidate movement through the selection process</p>
                        </div>
                    </header>
                    <div class="panel-body">
                        @foreach ($report['funnel'] as $stage)
                            <div class="bar-row">
                                <span class="bar-label">{{ $stage['label'] }}</span>
                                <div class="bar-track">
                                    <div class="bar-fill amber" style="width: {{ $maxFunnel > 0 ? round(($stage['total'] / $maxFunnel) * 100) : 0 }}%;">
                                        {{ $stage['total'] }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            <div class="col-lg-6">
                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon purple"><i class="bi bi-people"></i></span>
                        <div>
                            <h2 class="panel-title">Candidate growth</h2>
                            <p class="panel-sub">Registrations by month</p>
                        </div>
                    </header>
                    <div class="panel-body">
                        @forelse ($report['candidate_growth'] as $point)
                            <div class="bar-row">
                                <span class="bar-label">{{ $point['label'] }}</span>
                                <div class="bar-track">
                                    <div class="bar-fill purple" style="width: {{ $maxGrowth > 0 ? round(($point['total'] / $maxGrowth) * 100) : 0 }}%;">
                                        {{ $point['total'] }}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="empty-state">
                                <i class="bi bi-people"></i>
                                <div class="empty-title">No candidate registrations</div>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>

        {{-- =================== Status Distributions =================== --}}
        <section class="panel mb-3">
            <header class="panel-head">
                <span class="panel-icon"><i class="bi bi-diagram-3"></i></span>
                <div>
                    <h2 class="panel-title">Status distributions</h2>
                    <p class="panel-sub">Applications, jobs and interviews created in the selected period</p>
                </div>
            </header>
            <div class="panel-body">
                <div class="row g-4">
                    @foreach ([
                        'Applications' => $report['applications_by_status'],
                        'Jobs' => $report['jobs_by_status'],
                        'Interviews' => $report['interviews_by_status'],
                    ] as $label => $items)
                        <div class="col-md-4">
                            <div class="fw-semibold mb-3" style="font-size: .9rem; color: var(--f-ink);">{{ $label }}</div>
                            <div class="d-flex flex-wrap gap-2">
                                @forelse ($items as $item)
                                    <span class="badge-x neutral">
                                        {{ $item['label'] }}
                                        <span class="badge-count">{{ $item['total'] }}</span>
                                    </span>
                                @empty
                                    <span class="text-secondary" style="font-size: .84rem;">No data.</span>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- =================== Top Lists =================== --}}
        <div class="row g-3">
            <div class="col-lg-4">
                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-briefcase"></i></span>
                        <div>
                            <h2 class="panel-title">Top jobs</h2>
                            <p class="panel-sub">Most applications in this period</p>
                        </div>
                    </header>
                    <div class="panel-body">
                        @forelse ($report['top_jobs'] as $job)
                            <div class="list-item">
                                <span class="list-item-label">{{ $job['title'] }}</span>
                                <span class="badge-x neutral list-item-value">{{ $job['applications_count'] }}</span>
                            </div>
                        @empty
                            <div class="empty-state">
                                <i class="bi bi-briefcase"></i>
                                <div class="empty-title">No application activity</div>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            <div class="col-lg-4">
                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon green"><i class="bi bi-people"></i></span>
                        <div>
                            <h2 class="panel-title">Top candidate categories</h2>
                            <p class="panel-sub">Candidate registrations by professional category</p>
                        </div>
                    </header>
                    <div class="panel-body">
                        @forelse ($report['categories'] as $category)
                            <div class="list-item">
                                <span class="list-item-label">{{ $category['label'] }}</span>
                                <span class="badge-x neutral list-item-value">{{ $category['total'] }}</span>
                            </div>
                        @empty
                            <div class="empty-state">
                                <i class="bi bi-people"></i>
                                <div class="empty-title">No candidates in this period</div>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            <div class="col-lg-4">
                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon purple"><i class="bi bi-puzzle"></i></span>
                        <div>
                            <h2 class="panel-title">Most common skills</h2>
                            <p class="panel-sub">Skills recorded on candidate profiles</p>
                        </div>
                    </header>
                    <div class="panel-body">
                        @forelse ($report['top_skills'] as $skill)
                            <div class="list-item">
                                <span class="list-item-label">{{ $skill['label'] }}</span>
                                <span class="badge-x neutral list-item-value">{{ $skill['total'] }}</span>
                            </div>
                        @empty
                            <div class="empty-state">
                                <i class="bi bi-puzzle"></i>
                                <div class="empty-title">No skills recorded yet</div>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection