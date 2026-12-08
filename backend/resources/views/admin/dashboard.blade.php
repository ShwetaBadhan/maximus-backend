@extends('admin.layouts.master')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('subheading', 'A live view of companies, jobs, candidates and hiring activity')

@section('content')
    @php
        use Illuminate\Support\Carbon;
        use Illuminate\Support\Facades\Route;
        use Illuminate\Support\Str;

        $link = fn(string $name): ?string => Route::has($name) ? route($name) : null;
        $n = fn($value): string => number_format((float) ($value ?? 0));

        /* ---- Trend chip: [direction, icon, text, suffix] ---- */
        $trendChip = function ($value): array {
            if ($value === null) {
                return ['flat', 'bi-stars', 'New activity', ''];
            }

            $dir = $value > 0 ? 'up' : ($value < 0 ? 'down' : 'flat');
            $icon = $dir === 'up' ? 'bi-arrow-up-right' : ($dir === 'down' ? 'bi-arrow-down-right' : 'bi-dash');

            return [$dir, $icon, ($value > 0 ? '+' : '') . number_format($value, 1) . '%', 'vs previous 30 days'];
        };

        /* ---- Headline KPIs ---- */
        $heroCards = [
            ['label' => 'Active jobs', 'value' => $n($kpis['active_jobs'] ?? 0), 'icon' => 'bi-briefcase', 'tone' => 'lime', 'href' => $link('admin.jobs.index'), 'sub' => $n($kpis['draft_jobs'] ?? 0) . ' drafts'],
            ['label' => 'Applications', 'value' => $n($kpis['total_applications'] ?? 0), 'icon' => 'bi-file-earmark-text', 'tone' => 'primary', 'href' => $link('admin.applications.index'), 'trend' => $kpis['trends']['applications'] ?? null],
            ['label' => 'New candidates', 'value' => $n($kpis['new_candidates'] ?? 0), 'icon' => 'bi-person-plus', 'tone' => 'primary', 'href' => $link('admin.candidates.index'), 'trend' => $kpis['trends']['new_candidates'] ?? null],
            ['label' => 'Interviews scheduled', 'value' => $n($kpis['scheduled_interviews'] ?? 0), 'icon' => 'bi-calendar2-check', 'tone' => 'lime', 'href' => $link('admin.interviews.index'), 'sub' => 'Upcoming and confirmed'],
        ];

        /* ---- Application pipeline (an ordered sequence) ---- */
        $pipeline = [
            ['label' => 'Pending', 'raw' => (int) ($kpis['pending_applications'] ?? 0), 'sub' => 'Awaiting first review', 'icon' => 'bi-hourglass-split'],
            ['label' => 'Under review', 'raw' => (int) ($kpis['under_review'] ?? 0), 'sub' => 'With recruitment team', 'icon' => 'bi-eye'],
            ['label' => 'Shortlisted', 'raw' => (int) ($kpis['shortlisted_candidates'] ?? 0), 'sub' => null, 'trend' => $kpis['trends']['shortlisted'] ?? null, 'icon' => 'bi-person-check'],
            ['label' => 'Selected', 'raw' => (int) ($kpis['selected_candidates'] ?? 0), 'sub' => 'Offers in progress', 'icon' => 'bi-trophy'],
        ];
        $pipelineMax = max(1, collect($pipeline)->max('raw'));

        /* ---- Operations ---- */
        $operations = [
            ['label' => 'Companies', 'value' => $n($kpis['total_companies'] ?? 0), 'sub' => $n($kpis['active_companies'] ?? 0) . ' active', 'icon' => 'bi-building', 'href' => $link('admin.companies.index')],
            ['label' => 'Closed jobs', 'value' => $n($kpis['closed_jobs'] ?? 0), 'sub' => 'No longer accepting applicants', 'icon' => 'bi-archive', 'href' => $link('admin.jobs.index')],
            ['label' => 'Reminders sent', 'value' => $n($kpis['reminders_sent'] ?? 0), 'sub' => 'Reminder emails logged', 'icon' => 'bi-bell', 'href' => $link('admin.email-logs.index')],
            ['label' => 'Bulk interview batches', 'value' => $n($kpis['bulk_interview_batches'] ?? 0), 'sub' => 'Scheduled in batches', 'icon' => 'bi-collection', 'href' => $link('admin.interviews.index')],
        ];

        /* ---- Trend chart (shared scale so both lines are comparable) ---- */
        $applicationSeries = array_values($charts['application_trend'] ?? []);
        $candidateSeries = array_values($charts['candidate_trend'] ?? []);
        $rangeDays = (int) ($charts['range_days'] ?? 30);

        $chartMax = max(1, (int) collect([...$applicationSeries, ...$candidateSeries])->max('total'));
        $rawStep = max(1, $chartMax / 4);
        $mag = 10 ** (int) floor(log10($rawStep));
        $norm = $rawStep / $mag;
        $step = (int) (($norm <= 1 ? 1 : ($norm <= 2 ? 2 : ($norm <= 5 ? 5 : 10))) * $mag);
        $axisMax = $step * 4;

        $W = 720;
        $H = 260;
        $padL = 40;
        $padR = 16;
        $padT = 16;
        $padB = 28;
        $innerW = $W - $padL - $padR;
        $innerH = $H - $padT - $padB;
        $baseY = $padT + $innerH;

        $plot = function (array $series) use ($padL, $padT, $innerW, $innerH, $axisMax): array {
            $count = count($series);

            return collect($series)->map(fn(array $p, int $i) => [
                'label' => $p['label'],
                'total' => (int) $p['total'],
                'x' => $count > 1 ? $padL + $i * ($innerW / ($count - 1)) : $padL + $innerW / 2,
                'y' => $padT + $innerH - ((int) $p['total'] / $axisMax) * $innerH,
            ])->all();
        };
        $path = fn(array $pts): string => collect($pts)->map(fn($p, $i) => ($i ? 'L' : 'M') . round($p['x'], 1) . ' ' . round($p['y'], 1))->implode(' ');
        $area = fn(array $pts): string => $pts ? $path($pts) . ' L' . round(end($pts)['x'], 1) . ' ' . $baseY . ' L' . round($pts[0]['x'], 1) . ' ' . $baseY . ' Z' : '';

        $applicationPoints = $plot($applicationSeries);
        $candidatePoints = $plot($candidateSeries);
        $labelEvery = max(1, (int) ceil(count($applicationPoints) / 6));

        $chartData = [
            'x' => array_map(fn($p) => round($p['x'], 1), $applicationPoints),
            'labels' => array_column($applicationPoints, 'label'),
            'apps' => array_column($applicationPoints, 'total'),
            'appsY' => array_map(fn($p) => round($p['y'], 1), $applicationPoints),
            'cands' => array_map(fn($i) => $candidatePoints[$i]['total'] ?? 0, array_keys($applicationPoints)),
            'candsY' => array_map(fn($i) => round($candidatePoints[$i]['y'] ?? $baseY, 1), array_keys($applicationPoints)),
            'w' => $W,
        ];

        /* ---- Status distribution ---- */
        $statusDistribution = array_values($charts['status_distribution'] ?? []);
        $statusTotal = max(1, (int) collect($statusDistribution)->sum('total'));
        $statusTone = fn(string $s): string => match ($s) {
            'rejected' => 'danger',
            'shortlisted', 'interview' => 'warning',
            'selected', 'hired', 'offered' => 'success',
            'pending' => 'neutral',
            default => 'primary',
        };

        $topJobs = array_values($charts['job_applications'] ?? []);
        $topJobsMax = max(1, (int) collect($topJobs)->max('total'));

        $initials = fn(?string $name): string => $name
            ? Str::of($name)->squish()->explode(' ')->take(2)->map(fn($w) => Str::upper(Str::substr($w, 0, 1)))->implode('')
            : '?';
    @endphp

    <style>
        .dash {
            --d-blue: #1d4ed8;
            --d-blue-dark: #1e3a8a;
            --d-lime: #84cc16;
            --d-ink: #0f172a;
            --d-text: #334155;
            --d-muted: #64748b;
            --d-line: #e5e9f0;
            --d-soft: #f6f8fb;
            --d-danger: #dc2626;
            --d-warning: #f59e0b;
            --d-success: #65a30d;
            --d-neutral: #94a3b8;
            --d-primary: #1d4ed8;
            color: var(--d-text);
            font-variant-numeric: tabular-nums;
        }

        .dash a { text-decoration: none; }

        /* ---------- Panels ---------- */
        .dash .panel {
            height: 100%;
            background: #fff;
            border: 1px solid var(--d-line);
            border-radius: .9rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
            display: flex;
            flex-direction: column;
        }

        .dash .panel-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            padding: 1.1rem 1.25rem .9rem;
        }

        .dash .panel-title { margin: 0; font-size: 1rem; font-weight: 700; color: var(--d-ink); letter-spacing: -.01em; }
        .dash .panel-sub { margin: .15rem 0 0; font-size: .82rem; color: var(--d-muted); }

        .dash .panel-link {
            flex: none;
            padding: .3rem .7rem;
            border: 1px solid var(--d-line);
            border-radius: 999px;
            font-size: .78rem;
            font-weight: 600;
            color: var(--d-blue);
            background: #fff;
            transition: background-color .15s, border-color .15s;
        }

        .dash .panel-link:hover { background: #eff4ff; border-color: #c7d6fb; }

        .dash .panel-body { padding: 0 1.25rem 1.25rem; flex: 1; }
        .dash .panel-body.flush { padding: 0 0 .5rem; }

        /* ---------- Hero KPIs ---------- */
        .dash .kpi {
            display: block;
            height: 100%;
            padding: 1.15rem 1.25rem;
            color: inherit;
            background: #fff;
            border: 1px solid var(--d-line);
            border-radius: .9rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
            transition: border-color .15s, box-shadow .15s;
        }

        .dash a.kpi:hover { border-color: #bcd0fb; box-shadow: 0 8px 20px -12px rgba(29, 78, 216, .35); }
        .dash a.kpi:focus-visible,
        .dash .panel-link:focus-visible,
        .dash .op-row:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; }

        .dash .kpi-top { display: flex; align-items: center; justify-content: space-between; gap: .75rem; }
        .dash .kpi-label { font-size: .86rem; font-weight: 600; color: var(--d-muted); }

        .dash .chip-icon {
            flex: none;
            width: 2.1rem;
            height: 2.1rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: .6rem;
            font-size: 1rem;
        }

        .dash .chip-icon.primary { background: #e3ebff; color: var(--d-blue); }
        .dash .chip-icon.lime { background: #ecfccb; color: #4d7c0f; }

        .dash .kpi-value {
            margin: .65rem 0 .55rem;
            font-size: 2rem;
            line-height: 1;
            font-weight: 800;
            letter-spacing: -.035em;
            color: var(--d-ink);
        }

        .dash .kpi-foot { display: flex; flex-wrap: wrap; align-items: center; gap: .15rem .5rem; min-height: 1.4rem; font-size: .78rem; color: var(--d-muted); }

        .dash .trend {
            display: inline-flex;
            align-items: center;
            gap: .25rem;
            padding: .12rem .5rem;
            border-radius: 999px;
            font-size: .76rem;
            font-weight: 700;
        }

        .dash .trend.up { background: #ecfccb; color: #3f6212; }
        .dash .trend.down { background: #fee2e2; color: #b91c1c; }
        .dash .trend.flat { background: #eef2f7; color: #475569; }

        /* ---------- Chart ---------- */
        .dash .legend { display: flex; flex-wrap: wrap; gap: 1.25rem; padding: 0 1.25rem; margin-bottom: .5rem; font-size: .84rem; }
        .dash .legend b { color: var(--d-ink); font-weight: 700; }
        .dash .dot { display: inline-block; width: .6rem; height: .6rem; border-radius: 50%; margin-right: .4rem; }

        .dash .chart-wrap { position: relative; padding: 0 .75rem .9rem; }
        .dash .chart-wrap svg { display: block; width: 100%; height: auto; overflow: visible; }
        .dash .chart-wrap text { font-size: 11px; fill: #8a97ab; font-family: inherit; }

        .dash .chart-tip {
            position: absolute;
            top: 6px;
            z-index: 2;
            min-width: 9.5rem;
            padding: .55rem .7rem;
            border-radius: .6rem;
            background: var(--d-ink);
            color: #fff;
            font-size: .78rem;
            line-height: 1.5;
            pointer-events: none;
            opacity: 0;
            transition: opacity .12s;
            box-shadow: 0 10px 24px -10px rgba(15, 23, 42, .6);
        }

        .dash .chart-tip.on { opacity: 1; }
        .dash .chart-tip .t-label { font-weight: 700; margin-bottom: .1rem; }
        .dash .chart-tip .t-row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; color: #cbd5e1; }
        .dash .chart-tip .t-row b { color: #fff; }

        /* ---------- Status distribution ---------- */
        .dash .seg-bar { display: flex; height: .6rem; gap: 2px; border-radius: 999px; overflow: hidden; background: var(--d-soft); margin-bottom: 1.1rem; }
        .dash .seg-bar span { display: block; min-width: 3px; }

        .dash .tone-danger { background: var(--d-danger); }
        .dash .tone-warning { background: var(--d-warning); }
        .dash .tone-success { background: var(--d-success); }
        .dash .tone-neutral { background: var(--d-neutral); }
        .dash .tone-primary { background: var(--d-primary); }

        .dash .status-row { display: flex; align-items: center; gap: .6rem; padding: .5rem 0; font-size: .88rem; border-bottom: 1px solid #eef1f6; }
        .dash .status-row:last-child { border-bottom: 0; }
        .dash .status-row .name { flex: 1; font-weight: 600; color: var(--d-ink); }
        .dash .status-row .count { font-weight: 700; color: var(--d-ink); }
        .dash .status-row .pct { width: 2.9rem; text-align: right; color: var(--d-muted); font-size: .8rem; }

        /* ---------- Pipeline ---------- */
        .dash .pipe { position: relative; padding: .25rem 0; }

        .dash .pipe-step {
            position: relative;
            height: 100%;
            padding: 1rem 1.05rem;
            border: 1px solid var(--d-line);
            border-radius: .75rem;
            background: var(--d-soft);
        }

        .dash .pipe-step .name { display: flex; align-items: center; gap: .45rem; font-size: .84rem; font-weight: 600; color: var(--d-muted); }
        .dash .pipe-step .num { margin: .4rem 0 .25rem; font-size: 1.65rem; line-height: 1.1; font-weight: 800; letter-spacing: -.03em; color: var(--d-ink); }
        .dash .pipe-step .note { min-height: 1.35rem; font-size: .76rem; color: var(--d-muted); }
        .dash .pipe-meter { height: 4px; margin-top: .75rem; border-radius: 999px; background: #e3e8f0; overflow: hidden; }
        .dash .pipe-meter span { display: block; height: 100%; border-radius: 999px; background: var(--d-blue); }
        .dash .pipe-step:last-child .pipe-meter span { background: var(--d-success); }

        @media (min-width: 768px) {
            .dash .pipe-step:not(:last-child)::after {
                content: "\F285"; /* bi-chevron-right */
                font-family: "bootstrap-icons";
                position: absolute;
                right: -.85rem;
                top: 50%;
                z-index: 1;
                width: 1.2rem;
                height: 1.2rem;
                display: grid;
                place-items: center;
                transform: translateY(-50%);
                border-radius: 50%;
                background: #fff;
                border: 1px solid var(--d-line);
                color: var(--d-muted);
                font-size: .62rem;
            }
        }

        /* ---------- Operations list ---------- */
        .dash .op-row {
            display: flex;
            align-items: center;
            gap: .85rem;
            padding: .8rem 1.25rem;
            color: inherit;
            border-top: 1px solid #eef1f6;
            transition: background-color .15s;
        }

        .dash .op-row:first-child { border-top: 0; }
        .dash a.op-row:hover { background: var(--d-soft); }
        .dash .op-row .body { flex: 1; min-width: 0; }
        .dash .op-row .label { font-size: .88rem; font-weight: 600; color: var(--d-ink); }
        .dash .op-row .sub { font-size: .76rem; color: var(--d-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .dash .op-row .val { font-size: 1.15rem; font-weight: 800; letter-spacing: -.02em; color: var(--d-ink); }
        .dash .chip-icon.plain { background: var(--d-soft); color: #475569; }

        /* ---------- Tables & lists ---------- */
        .dash .dtable { width: 100%; margin: 0; border-collapse: collapse; }
        .dash .dtable th { padding: .55rem 1.25rem; font-size: .76rem; font-weight: 600; color: var(--d-muted); background: var(--d-soft); border-top: 1px solid var(--d-line); border-bottom: 1px solid var(--d-line); white-space: nowrap; }
        .dash .dtable td { padding: .8rem 1.25rem; font-size: .86rem; vertical-align: middle; border-bottom: 1px solid #eef1f6; }
        .dash .dtable tr:last-child td { border-bottom: 0; }
        .dash .dtable .strong { font-weight: 600; color: var(--d-ink); }
        .dash .dtable .small-muted { font-size: .76rem; color: var(--d-muted); }

        .dash .list-item { display: flex; align-items: center; gap: .85rem; padding: .85rem 1.25rem; border-top: 1px solid #eef1f6; }
        .dash .list-item:first-child { border-top: 0; }
        .dash .list-item .body { flex: 1; min-width: 0; }
        .dash .list-item .title { font-size: .88rem; font-weight: 600; color: var(--d-ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .dash .list-item .meta { font-size: .76rem; color: var(--d-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .dash .list-item .end { text-align: right; flex: none; }
        .dash .list-item .end .big { font-size: 1rem; font-weight: 800; color: var(--d-ink); line-height: 1.1; }
        .dash .list-item .end .meta { margin-top: .15rem; }

        .dash .date-block { flex: none; width: 2.9rem; padding: .3rem 0; text-align: center; border: 1px solid var(--d-line); border-radius: .6rem; background: var(--d-soft); line-height: 1.1; }
        .dash .date-block .m { font-size: .68rem; font-weight: 600; color: var(--d-muted); }
        .dash .date-block .d { font-size: 1.1rem; font-weight: 800; color: var(--d-ink); }

        .dash .avatar { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: 50%; background: #e3ebff; color: var(--d-blue-dark); font-size: .78rem; font-weight: 700; }

        .dash .mini-meter { width: 4.2rem; height: 5px; margin: .3rem 0 0 auto; border-radius: 999px; background: #e3e8f0; overflow: hidden; }
        .dash .mini-meter span { display: block; height: 100%; background: var(--d-blue); border-radius: 999px; }

        .dash .rank-bar { height: 4px; margin-top: .4rem; border-radius: 999px; background: #e9eef5; overflow: hidden; }
        .dash .rank-bar span { display: block; height: 100%; border-radius: 999px; background: var(--d-lime); }

        .dash .empty-pad { padding: 1rem 1.25rem 1.25rem; }

        @media (prefers-reduced-motion: reduce) {
            .dash * { transition: none !important; }
        }
    </style>

    <div class="dash">
        {{-- ============ Headline KPIs ============ --}}
        <div class="row g-3 mb-3">
            @foreach ($heroCards as $card)
                @php
                    $tag = $card['href'] ? 'a' : 'div';
                    $chip = array_key_exists('trend', $card) ? $trendChip($card['trend']) : null;
                @endphp
                <div class="col-sm-6 col-xl-3">
                    <{{ $tag }} class="kpi" @if ($card['href']) href="{{ $card['href'] }}" @endif>
                        <div class="kpi-top">
                            <span class="kpi-label">{{ $card['label'] }}</span>
                            <span class="chip-icon {{ $card['tone'] }}"><i class="bi {{ $card['icon'] }}"></i></span>
                        </div>
                        <div class="kpi-value">{{ $card['value'] }}</div>
                        <div class="kpi-foot">
                            @if ($chip)
                                <span class="trend {{ $chip[0] }}"><i class="bi {{ $chip[1] }}"></i>{{ $chip[2] }}</span>
                                @if ($chip[3]) <span>{{ $chip[3] }}</span> @endif
                            @else
                                <span>{{ $card['sub'] }}</span>
                            @endif
                        </div>
                    </{{ $tag }}>
                </div>
            @endforeach
        </div>

        {{-- ============ Trend + status ============ --}}
        <div class="row g-3 mb-3">
            <div class="col-xl-8">
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Hiring activity</h2>
                            <p class="panel-sub">Applications and candidates added in the last {{ $rangeDays }} days</p>
                        </div>
                    </header>

                    <div class="legend">
                        <span><i class="dot" style="background:#1d4ed8"></i>Applications <b>{{ $n(collect($applicationPoints)->sum('total')) }}</b></span>
                        <span><i class="dot" style="background:#84cc16"></i>Candidates <b>{{ $n(collect($candidatePoints)->sum('total')) }}</b></span>
                    </div>

                    @if (count($applicationPoints))
                        <div class="chart-wrap" id="trendChart" data-chart='@json($chartData)'>
                            <div class="chart-tip" role="status"></div>
                            <svg viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="Daily applications and candidates for the last {{ $rangeDays }} days">
                                <defs>
                                    <linearGradient id="gradApps" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0" stop-color="#1d4ed8" stop-opacity=".18"></stop>
                                        <stop offset="1" stop-color="#1d4ed8" stop-opacity="0"></stop>
                                    </linearGradient>
                                    <linearGradient id="gradCands" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0" stop-color="#84cc16" stop-opacity=".22"></stop>
                                        <stop offset="1" stop-color="#84cc16" stop-opacity="0"></stop>
                                    </linearGradient>
                                </defs>

                                @for ($i = 0; $i <= 4; $i++)
                                    @php $gy = $padT + $innerH - ($i / 4) * $innerH; @endphp
                                    <line x1="{{ $padL }}" y1="{{ round($gy, 1) }}" x2="{{ $W - $padR }}" y2="{{ round($gy, 1) }}" stroke="{{ $i === 0 ? '#cfd8e5' : '#edf1f6' }}" stroke-width="1"></line>
                                    <text x="{{ $padL - 8 }}" y="{{ round($gy, 1) + 3.5 }}" text-anchor="end">{{ $i * $step }}</text>
                                @endfor

                                <path d="{{ $area($candidatePoints) }}" fill="url(#gradCands)"></path>
                                <path d="{{ $area($applicationPoints) }}" fill="url(#gradApps)"></path>
                                <path d="{{ $path($candidatePoints) }}" fill="none" stroke="#84cc16" stroke-width="2.25" stroke-linejoin="round" stroke-linecap="round"></path>
                                <path d="{{ $path($applicationPoints) }}" fill="none" stroke="#1d4ed8" stroke-width="2.25" stroke-linejoin="round" stroke-linecap="round"></path>

                                @foreach ($applicationPoints as $i => $point)
                                    @if ($i % $labelEvery === 0)
                                        <text x="{{ round($point['x'], 1) }}" y="{{ $H - 8 }}" text-anchor="middle">{{ $point['label'] }}</text>
                                    @endif
                                @endforeach

                                <line class="guide" y1="{{ $padT }}" y2="{{ $baseY }}" stroke="#94a3b8" stroke-width="1" stroke-dasharray="3 3" style="display:none"></line>
                                <circle class="dot-c" r="4.5" fill="#fff" stroke="#84cc16" stroke-width="2.5" style="display:none"></circle>
                                <circle class="dot-a" r="4.5" fill="#fff" stroke="#1d4ed8" stroke-width="2.5" style="display:none"></circle>
                            </svg>
                        </div>
                    @else
                        <div class="empty-pad"><x-admin.empty message="No hiring activity in this period yet." icon="bi-graph-up" /></div>
                    @endif
                </section>
            </div>

            <div class="col-xl-4">
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Application status</h2>
                            <p class="panel-sub">Where every application currently stands</p>
                        </div>
                    </header>
                    <div class="panel-body">
                        @forelse ($statusDistribution as $status)
                            @if ($loop->first)
                                <div class="seg-bar" aria-hidden="true">
                                    @foreach ($statusDistribution as $seg)
                                        <span class="tone-{{ $statusTone($seg['status']) }}" style="width: {{ round(($seg['total'] / $statusTotal) * 100, 2) }}%"></span>
                                    @endforeach
                                </div>
                            @endif
                            @php $percentage = (int) round(($status['total'] / $statusTotal) * 100); @endphp
                            <div class="status-row">
                                <i class="dot tone-{{ $statusTone($status['status']) }}" style="margin:0"></i>
                                <span class="name">{{ $status['label'] }}</span>
                                <span class="count">{{ $n($status['total']) }}</span>
                                <span class="pct">{{ $percentage }}%</span>
                            </div>
                        @empty
                            <x-admin.empty message="No application statuses to display yet." />
                        @endforelse
                    </div>
                </section>
            </div>
        </div>

        {{-- ============ Pipeline + operations ============ --}}
        <div class="row g-3 mb-3">
            <div class="col-xl-8">
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Hiring pipeline</h2>
                            <p class="panel-sub">Applications moving from first review to offer</p>
                        </div>
                        @if ($href = $link('admin.applications.index'))
                            <a class="panel-link" href="{{ $href }}">View all</a>
                        @endif
                    </header>
                    <div class="panel-body">
                        <div class="row g-3 pipe">
                            @foreach ($pipeline as $stage)
                                @php $chip = array_key_exists('trend', $stage) ? $trendChip($stage['trend']) : null; @endphp
                                <div class="col-6 col-md-3">
                                    <div class="pipe-step">
                                        <div class="name"><i class="bi {{ $stage['icon'] }}"></i>{{ $stage['label'] }}</div>
                                        <div class="num">{{ $n($stage['raw']) }}</div>
                                        <div class="note">
                                            @if ($chip)
                                                <span class="trend {{ $chip[0] }}"><i class="bi {{ $chip[1] }}"></i>{{ $chip[2] }}</span>
                                            @else
                                                {{ $stage['sub'] }}
                                            @endif
                                        </div>
                                        <div class="pipe-meter"><span style="width: {{ round(($stage['raw'] / $pipelineMax) * 100) }}%"></span></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-xl-4">
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Operations</h2>
                            <p class="panel-sub">Platform and communication totals</p>
                        </div>
                    </header>
                    <div class="panel-body flush">
                        @foreach ($operations as $op)
                            @php $opTag = $op['href'] ? 'a' : 'div'; @endphp
                            <{{ $opTag }} class="op-row" @if ($op['href']) href="{{ $op['href'] }}" @endif>
                                <span class="chip-icon plain"><i class="bi {{ $op['icon'] }}"></i></span>
                                <span class="body">
                                    <span class="label d-block">{{ $op['label'] }}</span>
                                    <span class="sub d-block">{{ $op['sub'] }}</span>
                                </span>
                                <span class="val">{{ $op['value'] }}</span>
                            </{{ $opTag }}>
                        @endforeach
                    </div>
                </section>
            </div>
        </div>

        {{-- ============ Recent applications + interviews ============ --}}
        <div class="row g-3 mb-3">
            <div class="col-xl-7">
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Recent applications</h2>
                            <p class="panel-sub">The latest submissions across all jobs</p>
                        </div>
                        @if ($href = $link('admin.applications.index'))
                            <a class="panel-link" href="{{ $href }}">View all</a>
                        @endif
                    </header>
                    <div class="panel-body flush">
                        @if (count($overview['recent_applications']))
                            <div class="table-responsive">
                                <table class="dtable">
                                    <thead>
                                        <tr>
                                            <th>Candidate</th>
                                            <th>Job</th>
                                            <th>Status</th>
                                            <th class="text-end">Submitted</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($overview['recent_applications'] as $application)
                                            <tr>
                                                <td>
                                                    <div class="strong">{{ $application['candidate_name'] ?: 'Unknown candidate' }}</div>
                                                    <div class="small-muted">{{ $application['application_id'] }}</div>
                                                </td>
                                                <td>{{ $application['job_title'] ?: '—' }}</td>
                                                <td><x-admin.badge :status="$application['status']" :value="$application['status_label']" /></td>
                                                <td class="text-end small-muted">{{ $application['created_at'] ? Carbon::parse($application['created_at'])->format('M j, g:i A') : '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="empty-pad"><x-admin.empty message="No applications have been submitted yet." icon="bi-file-earmark-text" /></div>
                        @endif
                    </div>
                </section>
            </div>

            <div class="col-xl-5">
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Upcoming interviews</h2>
                            <p class="panel-sub">Next scheduled conversations</p>
                        </div>
                        @if ($href = $link('admin.interviews.index'))
                            <a class="panel-link" href="{{ $href }}">Calendar</a>
                        @endif
                    </header>
                    <div class="panel-body flush">
                        @forelse ($overview['upcoming_interviews'] as $interview)
                            @php
                                $when = $interview['interview_date']
                                    ? Carbon::parse($interview['interview_date'] . ' ' . ($interview['interview_time'] ?: '00:00:00'))
                                    : null;
                            @endphp
                            <div class="list-item">
                                <div class="date-block">
                                    <div class="m">{{ $when ? $when->format('M') : '—' }}</div>
                                    <div class="d">{{ $when ? $when->format('j') : '' }}</div>
                                </div>
                                <div class="body">
                                    <div class="title">{{ $interview['candidate_name'] ?: 'Unknown candidate' }}</div>
                                    <div class="meta">{{ $interview['job_title'] ?: '—' }}{{ $when ? ' · ' . $when->format('g:i A') : '' }}</div>
                                </div>
                                <div class="end">
                                    <x-admin.badge :status="$interview['status']" :value="$interview['status_label']" />
                                    <div class="meta">{{ $interview['type_label'] }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="empty-pad"><x-admin.empty message="No interviews are scheduled." icon="bi-calendar-event" /></div>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>

        {{-- ============ Roles, jobs, candidates ============ --}}
        <div class="row g-3">
            <div class="col-xl-4">
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Most applied roles</h2>
                            <p class="panel-sub">Jobs ranked by application volume</p>
                        </div>
                    </header>
                    <div class="panel-body flush">
                        @forelse ($topJobs as $job)
                            <div class="list-item">
                                <div class="body">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="title">{{ $job['title'] }}</span>
                                        <x-admin.badge :status="$job['status']" />
                                    </div>
                                    <div class="rank-bar"><span style="width: {{ round(($job['total'] / $topJobsMax) * 100) }}%"></span></div>
                                </div>
                                <div class="end"><div class="big">{{ $n($job['total']) }}</div></div>
                            </div>
                        @empty
                            <div class="empty-pad"><x-admin.empty message="No jobs have received applications yet." /></div>
                        @endforelse
                    </div>
                </section>
            </div>

            <div class="col-xl-4">
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Active jobs</h2>
                            <p class="panel-sub">Currently published listings</p>
                        </div>
                        @if ($href = $link('admin.jobs.index'))
                            <a class="panel-link" href="{{ $href }}">Manage jobs</a>
                        @endif
                    </header>
                    <div class="panel-body flush">
                        @forelse ($overview['active_jobs'] as $job)
                            <div class="list-item">
                                <div class="body">
                                    <div class="title">{{ $job['title'] }}</div>
                                    <div class="meta">{{ $job['company'] ?: '—' }} · {{ $job['location'] ?: 'Location not set' }}</div>
                                    <div class="meta">{{ $job['job_id'] }}</div>
                                </div>
                                <div class="end">
                                    <div class="big">{{ $n($job['applications_count']) }}</div>
                                    <div class="meta">applicants</div>
                                </div>
                            </div>
                        @empty
                            <div class="empty-pad"><x-admin.empty message="No jobs are currently published." icon="bi-briefcase" /></div>
                        @endforelse
                    </div>
                </section>
            </div>

            <div class="col-xl-4">
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Recent candidates</h2>
                            <p class="panel-sub">Newest registrations</p>
                        </div>
                        @if ($href = $link('admin.candidates.index'))
                            <a class="panel-link" href="{{ $href }}">Browse</a>
                        @endif
                    </header>
                    <div class="panel-body flush">
                        @forelse ($overview['recent_candidates'] as $candidate)
                            @php $complete = max(0, min(100, (float) $candidate['profile_completion'])); @endphp
                            <div class="list-item">
                                <span class="avatar" aria-hidden="true">{{ $initials($candidate['name']) }}</span>
                                <div class="body">
                                    <div class="title">{{ $candidate['name'] ?: 'Unknown candidate' }}</div>
                                    <div class="meta">{{ $candidate['email'] ?: '—' }}</div>
                                </div>
                                <div class="end">
                                    <div class="meta">{{ $candidate['category'] ?: '—' }}</div>
                                    <div class="mini-meter" title="{{ number_format($complete, 0) }}% complete"><span style="width: {{ $complete }}%"></span></div>
                                    <div class="meta">{{ number_format($complete, 0) }}% complete</div>
                                </div>
                            </div>
                        @empty
                            <div class="empty-pad"><x-admin.empty message="No candidates have registered yet." icon="bi-people" /></div>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var host = document.getElementById('trendChart');
            if (!host) return;

            var d = JSON.parse(host.getAttribute('data-chart'));
            var svg = host.querySelector('svg');
            var tip = host.querySelector('.chart-tip');
            var guide = svg.querySelector('.guide');
            var dotA = svg.querySelector('.dot-a');
            var dotC = svg.querySelector('.dot-c');

            function row(color, name, value) {
                var r = document.createElement('div');
                r.className = 't-row';
                var l = document.createElement('span');
                var dot = document.createElement('i');
                dot.className = 'dot';
                dot.style.background = color;
                l.appendChild(dot);
                l.appendChild(document.createTextNode(name));
                var b = document.createElement('b');
                b.textContent = value;
                r.appendChild(l);
                r.appendChild(b);
                return r;
            }

            function show(e) {
                var rect = svg.getBoundingClientRect();
                var x = (e.clientX - rect.left) / rect.width * d.w;
                var idx = 0, best = Infinity;
                for (var k = 0; k < d.x.length; k++) {
                    var dist = Math.abs(d.x[k] - x);
                    if (dist < best) { best = dist; idx = k; }
                }

                guide.setAttribute('x1', d.x[idx]);
                guide.setAttribute('x2', d.x[idx]);
                dotA.setAttribute('cx', d.x[idx]);
                dotA.setAttribute('cy', d.appsY[idx]);
                dotC.setAttribute('cx', d.x[idx]);
                dotC.setAttribute('cy', d.candsY[idx]);
                guide.style.display = dotA.style.display = dotC.style.display = '';

                tip.textContent = '';
                var title = document.createElement('div');
                title.className = 't-label';
                title.textContent = d.labels[idx];
                tip.appendChild(title);
                tip.appendChild(row('#60a5fa', 'Applications', d.apps[idx]));
                tip.appendChild(row('#a3e635', 'Candidates', d.cands[idx]));

                var px = d.x[idx] / d.w * rect.width + (rect.left - host.getBoundingClientRect().left);
                var half = tip.offsetWidth / 2;
                px = Math.max(half, Math.min(host.clientWidth - half, px));
                tip.style.left = (px - half) + 'px';
                tip.classList.add('on');
            }

            function hide() {
                tip.classList.remove('on');
                guide.style.display = dotA.style.display = dotC.style.display = 'none';
            }

            svg.addEventListener('pointermove', show);
            svg.addEventListener('pointerdown', show);
            svg.addEventListener('pointerleave', hide);
        })();
    </script>
@endsection