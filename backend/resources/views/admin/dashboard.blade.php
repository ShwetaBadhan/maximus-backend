@extends('admin.layouts.master')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('subheading', 'A live view of companies, jobs, candidates and hiring activity')

@section('content')
    @php
        $formatTrend = function ($value): string {
            if ($value === null) {
                return 'New activity';
            }

            return ($value > 0 ? '+' : '').number_format($value, 1).'% vs previous 30 days';
        };

        $kpiCards = [
            ['Companies', number_format($kpis['total_companies'] ?? 0), 'bi-building', 'primary', number_format($kpis['active_companies'] ?? 0).' active', \Illuminate\Support\Facades\Route::has('admin.companies.index') ? route('admin.companies.index') : null],
            ['Active jobs', number_format($kpis['active_jobs'] ?? 0), 'bi-briefcase', 'lime', number_format($kpis['draft_jobs'] ?? 0).' drafts', \Illuminate\Support\Facades\Route::has('admin.jobs.index') ? route('admin.jobs.index') : null],
            ['New candidates', number_format($kpis['new_candidates'] ?? 0), 'bi-person-plus', 'primary', $formatTrend($kpis['trends']['new_candidates'] ?? null), \Illuminate\Support\Facades\Route::has('admin.candidates.index') ? route('admin.candidates.index') : null],
            ['Applications', number_format($kpis['total_applications'] ?? 0), 'bi-file-earmark-text', 'lime', $formatTrend($kpis['trends']['applications'] ?? null), \Illuminate\Support\Facades\Route::has('admin.applications.index') ? route('admin.applications.index') : null],
            ['Shortlisted', number_format($kpis['shortlisted_candidates'] ?? 0), 'bi-person-check', 'primary', $formatTrend($kpis['trends']['shortlisted'] ?? null), \Illuminate\Support\Facades\Route::has('admin.applications.index') ? route('admin.applications.index') : null],
            ['Interviews scheduled', number_format($kpis['scheduled_interviews'] ?? 0), 'bi-calendar2-check', 'lime', 'Upcoming and confirmed', \Illuminate\Support\Facades\Route::has('admin.interviews.index') ? route('admin.interviews.index') : null],
            ['Selected candidates', number_format($kpis['selected_candidates'] ?? 0), 'bi-trophy', 'primary', 'Offers in progress', \Illuminate\Support\Facades\Route::has('admin.applications.index') ? route('admin.applications.index') : null],
            ['Reminders sent', number_format($kpis['reminders_sent'] ?? 0), 'bi-bell', 'lime', 'Reminder emails logged', \Illuminate\Support\Facades\Route::has('admin.email-logs.index') ? route('admin.email-logs.index') : null],
            ['Bulk interview batches', number_format($kpis['bulk_interview_batches'] ?? 0), 'bi-collection', 'primary', 'Scheduled in batches', \Illuminate\Support\Facades\Route::has('admin.interviews.index') ? route('admin.interviews.index') : null],
            ['Pending applications', number_format($kpis['pending_applications'] ?? 0), 'bi-hourglass-split', 'lime', 'Awaiting first review', \Illuminate\Support\Facades\Route::has('admin.applications.index') ? route('admin.applications.index') : null],
            ['Under review', number_format($kpis['under_review'] ?? 0), 'bi-eye', 'primary', 'With recruitment team', \Illuminate\Support\Facades\Route::has('admin.applications.index') ? route('admin.applications.index') : null],
            ['Closed jobs', number_format($kpis['closed_jobs'] ?? 0), 'bi-archive', 'lime', 'No longer accepting applicants', \Illuminate\Support\Facades\Route::has('admin.jobs.index') ? route('admin.jobs.index') : null],
        ];

        $buildLinePoints = function (array $points): array {
            $count = count($points);
            $maximum = max(1, (int) (collect($points)->max('total') ?? 0));

            return collect($points)->map(fn (array $point, int $index) => [
                'label' => $point['label'],
                'total' => (int) $point['total'],
                'x' => 10 + $index * (580 / max(1, $count - 1)),
                'y' => 145 - ((int) $point['total'] / $maximum) * 120,
            ])->all();
        };

        $applicationPoints = $buildLinePoints($charts['application_trend'] ?? []);
        $candidatePoints = $buildLinePoints($charts['candidate_trend'] ?? []);
        $statusDistribution = $charts['status_distribution'] ?? [];
        $statusTotal = max(1, (int) collect($statusDistribution)->sum('total'));
        $rangeDays = (int) ($charts['range_days'] ?? 30);
    @endphp

    <div class="row g-3 mb-4">
        @foreach ($kpiCards as [$label, $value, $icon, $tone, $trend, $href])
            <div class="col-6 col-xl-3">
                <x-admin.stat :label="$label" :value="$value" :icon="$icon" :tone="$tone" :trend="$trend" :href="$href" />
            </div>
        @endforeach
    </div>

    <x-admin.card title="Hiring activity" :subtitle="'Applications and candidates added in the last '.$rangeDays.' days'">
        <div class="row g-4 align-items-end mb-3">
            <div class="col-auto">
                <span class="badge text-bg-primary">{{ number_format(collect($applicationPoints)->sum('total')) }} applications</span>
            </div>
            <div class="col-auto">
                <span class="badge text-bg-success">{{ number_format(collect($candidatePoints)->sum('total')) }} candidates</span>
            </div>
            <div class="col-auto ms-auto small text-secondary">Daily totals · hover points for detail</div>
        </div>

        <svg class="w-100" viewBox="0 0 600 160" role="img" aria-label="Application and candidate trends">
            @foreach ([25, 65, 105, 145] as $gridY)
                <line x1="10" y1="{{ $gridY }}" x2="590" y2="{{ $gridY }}" stroke="#e2e8f0" stroke-width="1"></line>
            @endforeach
            <polyline points="{{ collect($applicationPoints)->map(fn ($point) => round($point['x'], 1).','.round($point['y'], 1))->implode(' ') }}" fill="none" stroke="#1d4ed8" stroke-width="2.5" stroke-linejoin="round"></polyline>
            <polyline points="{{ collect($candidatePoints)->map(fn ($point) => round($point['x'], 1).','.round($point['y'], 1))->implode(' ') }}" fill="none" stroke="#84cc16" stroke-width="2.5" stroke-linejoin="round"></polyline>
            @foreach ($applicationPoints as $point)
                <circle cx="{{ round($point['x'], 1) }}" cy="{{ round($point['y'], 1) }}" r="2.5" fill="#1d4ed8">
                    <title>{{ $point['label'] }}: {{ $point['total'] }} applications</title>
                </circle>
            @endforeach
            @foreach ($candidatePoints as $point)
                <circle cx="{{ round($point['x'], 1) }}" cy="{{ round($point['y'], 1) }}" r="2.5" fill="#84cc16">
                    <title>{{ $point['label'] }}: {{ $point['total'] }} candidates</title>
                </circle>
            @endforeach
        </svg>

        <div class="d-flex flex-wrap justify-content-between gap-2 small text-secondary mt-2">
            <span>{{ $applicationPoints[0]['label'] ?? '—' }}</span>
            <span>{{ $candidatePoints[count($candidatePoints) - 1]['label'] ?? '—' }}</span>
        </div>
    </x-admin.card>

    <div class="row g-3 mb-4">
        <div class="col-xl-7">
            <x-admin.card title="Application status distribution" subtitle="Where every application currently stands">
                <div class="d-grid gap-3">
                    @forelse ($statusDistribution as $status)
                        @php $percentage = (int) round(($status['total'] / $statusTotal) * 100); @endphp
                        <div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold">{{ $status['label'] }}</span>
                                <span class="text-secondary">{{ number_format($status['total']) }} · {{ $percentage }}%</span>
                            </div>
                            <div class="progress" role="progressbar" aria-label="{{ $status['label'] }}" aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100" style="height: 8px">
                                <div class="progress-bar bg-{{ $status['status'] === 'rejected' ? 'danger' : ($status['status'] === 'shortlisted' || $status['status'] === 'interview' ? 'warning' : 'primary') }}" style="width: {{ $percentage }}%"></div>
                            </div>
                        </div>
                    @empty
                        <x-admin.empty message="No application statuses to display yet." />
                    @endforelse
                </div>
            </x-admin.card>
        </div>

        <div class="col-xl-5">
            <x-admin.card title="Most applied roles" subtitle="Jobs ranked by application volume">
                <x-admin.table :headers="['Job', 'Status', 'Applications']">
                    @forelse ($charts['job_applications'] ?? [] as $job)
                        <tr>
                            <td class="fw-semibold">{{ $job['title'] }}</td>
                            <td><x-admin.badge :status="$job['status']" /></td>
                            <td class="text-end">{{ number_format($job['total']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3"><x-admin.empty message="No jobs have received applications yet." /></td>
                        </tr>
                    @endforelse
                </x-admin.table>
            </x-admin.card>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-6">
            <x-admin.card title="Recent applications">
                @if (\Illuminate\Support\Facades\Route::has('admin.applications.index'))
                    <div class="text-end mb-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.applications.index') }}">View all</a></div>
                @endif
                <x-admin.table :headers="['Candidate', 'Job', 'Status', 'Submitted']">
                    @forelse ($overview['recent_applications'] as $application)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $application['candidate_name'] ?: 'Unknown candidate' }}</div>
                                <div class="small text-secondary">{{ $application['application_id'] }}</div>
                            </td>
                            <td class="small">{{ $application['job_title'] ?: '—' }}</td>
                            <td><x-admin.badge :status="$application['status']" :value="$application['status_label']" /></td>
                            <td class="small text-secondary">{{ $application['created_at'] ? \Illuminate\Support\Carbon::parse($application['created_at'])->format('M j, g:i A') : '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4"><x-admin.empty message="No applications have been submitted yet." icon="bi-file-earmark-text" /></td>
                        </tr>
                    @endforelse
                </x-admin.table>
            </x-admin.card>
        </div>

        <div class="col-xl-6">
            <x-admin.card title="Upcoming interviews">
                @if (\Illuminate\Support\Facades\Route::has('admin.interviews.index'))
                    <div class="text-end mb-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.interviews.index') }}">Calendar</a></div>
                @endif
                <x-admin.table :headers="['Candidate', 'When', 'Type', 'Status']">
                    @forelse ($overview['upcoming_interviews'] as $interview)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $interview['candidate_name'] ?: 'Unknown candidate' }}</div>
                                <div class="small text-secondary">{{ $interview['job_title'] ?: '—' }}</div>
                            </td>
                            <td class="small">
                                @if ($interview['interview_date'])
                                    {{ \Illuminate\Support\Carbon::parse($interview['interview_date'].' '.($interview['interview_time'] ?: '00:00:00'))->format('M j, g:i A') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="small">{{ $interview['type_label'] }}</td>
                            <td><x-admin.badge :status="$interview['status']" :value="$interview['status_label']" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4"><x-admin.empty message="No interviews are scheduled." icon="bi-calendar-event" /></td>
                        </tr>
                    @endforelse
                </x-admin.table>
            </x-admin.card>
        </div>

        <div class="col-xl-6">
            <x-admin.card title="Active jobs">
                @if (\Illuminate\Support\Facades\Route::has('admin.jobs.index'))
                    <div class="text-end mb-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.jobs.index') }}">Manage jobs</a></div>
                @endif
                <x-admin.table :headers="['Job', 'Company', 'Applicants']">
                    @forelse ($overview['active_jobs'] as $job)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $job['title'] }}</div>
                                <div class="small text-secondary">{{ $job['job_id'] }} · {{ $job['location'] ?: 'Location not set' }}</div>
                            </td>
                            <td class="small">{{ $job['company'] ?: '—' }}</td>
                            <td class="text-end">{{ number_format($job['applications_count']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3"><x-admin.empty message="No jobs are currently published." icon="bi-briefcase" /></td>
                        </tr>
                    @endforelse
                </x-admin.table>
            </x-admin.card>
        </div>

        <div class="col-xl-6">
            <x-admin.card title="Recent candidates">
                @if (\Illuminate\Support\Facades\Route::has('admin.candidates.index'))
                    <div class="text-end mb-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.candidates.index') }}">Browse candidates</a></div>
                @endif
                <x-admin.table :headers="['Candidate', 'Category', 'Profile']">
                    @forelse ($overview['recent_candidates'] as $candidate)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $candidate['name'] ?: 'Unknown candidate' }}</div>
                                <div class="small text-secondary">{{ $candidate['email'] ?: '—' }}</div>
                            </td>
                            <td class="small">{{ $candidate['category'] ?: '—' }}</td>
                            <td class="small text-end">{{ number_format($candidate['profile_completion'], 0) }}% complete</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3"><x-admin.empty message="No candidates have registered yet." icon="bi-people" /></td>
                        </tr>
                    @endforelse
                </x-admin.table>
            </x-admin.card>
        </div>
    </div>
@endsection
