<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\InterviewStatus;
use App\Enums\JobStatus;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\EmailLog;
use App\Models\Interview;
use App\Models\Job;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function overview(array $filters = []): array
    {
        [$start, $end] = $this->period($filters);
        $days = max(1, $start->diffInDays($end) + 1);
        $previousStart = $start->copy()->subDays($days);
        $previousEnd = $start->copy()->subDay();

        $current = $this->periodCounts($start, $end);
        $previous = $this->periodCounts($previousStart, $previousEnd);

        $conversion = $current['applications'] > 0
            ? round(($current['selected'] / $current['applications']) * 100, 1)
            : 0.0;

        return [
            'range' => [
                'from' => $start->toDateString(),
                'to' => $end->toDateString(),
                'days' => $days,
            ],
            'summary' => [
                'new_candidates' => $current['candidates'],
                'applications' => $current['applications'],
                'jobs_posted' => $current['jobs'],
                'interviews' => $current['interviews'],
                'selected' => $current['selected'],
                'rejected' => $current['rejected'],
                'conversion_rate' => $conversion,
                'trends' => [
                    'candidates' => $this->change($current['candidates'], $previous['candidates']),
                    'applications' => $this->change($current['applications'], $previous['applications']),
                    'jobs' => $this->change($current['jobs'], $previous['jobs']),
                    'interviews' => $this->change($current['interviews'], $previous['interviews']),
                    'selected' => $this->change($current['selected'], $previous['selected']),
                ],
            ],
            'applications_by_status' => $this->applicationsByStatus($start, $end),
            'applications_trend' => $this->applicationsTrend($start, $end),
            'jobs_by_status' => $this->jobsByStatus($start, $end),
            'interviews_by_status' => $this->interviewsByStatus($start, $end),
            'funnel' => $this->funnel($start, $end),
            'top_jobs' => $this->topJobs($start, $end),
            'categories' => $this->categories($start, $end),
            'candidate_growth' => $this->candidateGrowth($start, $end),
            'top_skills' => $this->topSkills(),
        ];
    }

    /**
     * @return array{0: array<int, string>, 1: iterable<int, array<int, mixed>>}
     */
    public function export(string $type, array $filters = []): array
    {
        [$start, $end] = $this->period($filters);

        return match ($type) {
            'applications' => $this->exportApplications($start, $end),
            'candidates' => $this->exportCandidates($start, $end),
            'jobs' => $this->exportJobs($start, $end),
            'interviews' => $this->exportInterviews($start, $end),
            'email_logs' => $this->exportEmailLogs($start, $end),
            default => [[], []],
        };
    }

    public function period(array $filters): array
    {
        $end = filled($filters['date_to'] ?? null)
            ? Carbon::parse($filters['date_to'])->endOfDay()
            : now()->endOfDay();

        $start = filled($filters['date_from'] ?? null)
            ? Carbon::parse($filters['date_from'])->startOfDay()
            : $end->copy()->subDays(29)->startOfDay();

        return [$start, $end];
    }

    private function periodCounts(Carbon $start, Carbon $end): array
    {
        $statusCounts = Application::query()
            ->whereBetween('created_at', [$start, $end])
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'candidates' => Candidate::query()->whereBetween('created_at', [$start, $end])->count(),
            'applications' => Application::query()->whereBetween('created_at', [$start, $end])->count(),
            'jobs' => Job::query()->whereBetween('created_at', [$start, $end])->count(),
            'interviews' => Interview::query()->whereBetween('created_at', [$start, $end])->count(),
            'selected' => (int) ($statusCounts[ApplicationStatus::Selected->value] ?? 0),
            'rejected' => (int) ($statusCounts[ApplicationStatus::Rejected->value] ?? 0),
        ];
    }

    private function applicationsByStatus(Carbon $start, Carbon $end): array
    {
        $counts = Application::query()
            ->whereBetween('created_at', [$start, $end])
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(ApplicationStatus::cases())
            ->map(fn (ApplicationStatus $status) => [
                'status' => $status->value,
                'label' => $status->label(),
                'total' => (int) ($counts[$status->value] ?? 0),
            ])
            ->all();
    }

    private function applicationsTrend(Carbon $start, Carbon $end): array
    {
        $days = max(1, $start->diffInDays($end) + 1);
        $weekly = $days > 45;

        $rows = Application::query()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        if ($weekly) {
            $points = [];
            $cursor = $start->copy();

            while ($cursor->lte($end)) {
                $weekEnd = $cursor->copy()->addDays(6)->endOfDay();
                $total = (int) $rows
                    ->filter(fn ($value, $day) => Carbon::parse($day)->betweenIncluded($cursor, $weekEnd))
                    ->sum();

                $points[] = ['label' => $cursor->format('M j'), 'total' => $total];
                $cursor->addWeek();
            }

            return $points;
        }

        $points = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $start->copy()->addDays($i);
            $points[] = [
                'label' => $date->format('M j'),
                'total' => (int) ($rows[$date->toDateString()] ?? 0),
            ];
        }

        return $points;
    }

    private function jobsByStatus(Carbon $start, Carbon $end): array
    {
        $counts = Job::query()
            ->whereBetween('created_at', [$start, $end])
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(JobStatus::cases())
            ->map(fn (JobStatus $status) => [
                'status' => $status->value,
                'label' => $status->label(),
                'total' => (int) ($counts[$status->value] ?? 0),
            ])
            ->all();
    }

    private function interviewsByStatus(Carbon $start, Carbon $end): array
    {
        $counts = Interview::query()
            ->whereBetween('created_at', [$start, $end])
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(InterviewStatus::cases())
            ->map(fn (InterviewStatus $status) => [
                'status' => $status->value,
                'label' => $status->label(),
                'total' => (int) ($counts[$status->value] ?? 0),
            ])
            ->all();
    }

    private function funnel(Carbon $start, Carbon $end): array
    {
        $statuses = [
            ApplicationStatus::Applied,
            ApplicationStatus::UnderReview,
            ApplicationStatus::Shortlisted,
            ApplicationStatus::Interview,
            ApplicationStatus::Selected,
        ];

        $counts = Application::query()
            ->whereBetween('created_at', [$start, $end])
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect($statuses)
            ->map(fn (ApplicationStatus $status) => [
                'status' => $status->value,
                'label' => $status->label(),
                'total' => (int) ($counts[$status->value] ?? 0),
            ])
            ->all();
    }

    private function topJobs(Carbon $start, Carbon $end, int $limit = 10): array
    {
        return Job::query()
            ->withCount(['applications' => fn ($query) => $query->whereBetween('created_at', [$start, $end])])
            ->having('applications_count', '>', 0)
            ->orderByDesc('applications_count')
            ->limit($limit)
            ->get()
            ->map(fn (Job $job) => [
                'id' => $job->id,
                'title' => $job->title,
                'status' => $job->status->value,
                'applications_count' => $job->applications_count,
            ])
            ->all();
    }

    private function categories(Carbon $start, Carbon $end): array
    {
        return Candidate::query()
            ->join('job_categories', 'job_categories.id', '=', 'candidates.professional_category_id')
            ->whereBetween('candidates.created_at', [$start, $end])
            ->select('job_categories.name', DB::raw('COUNT(*) as total'))
            ->groupBy('job_categories.name')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($row) => ['label' => $row->name, 'total' => (int) $row->total])
            ->all();
    }

    private function candidateGrowth(Carbon $start, Carbon $end): array
    {
        $rows = Candidate::query()
            ->whereBetween('created_at', [$start, $end])
            ->pluck('created_at')
            ->map(fn ($date) => Carbon::parse($date)->format('Y-m'))
            ->countBy();

        $points = [];
        $cursor = $start->copy()->startOfMonth();

        while ($cursor->lte($end)) {
            $key = $cursor->format('Y-m');
            $points[] = [
                'label' => $cursor->format('M Y'),
                'total' => (int) ($rows[$key] ?? 0),
            ];
            $cursor->addMonth();
        }

        return $points;
    }

    private function topSkills(int $limit = 10): array
    {
        return DB::table('candidate_skills')
            ->join('skills', 'skills.id', '=', 'candidate_skills.skill_id')
            ->select('skills.name', DB::raw('COUNT(*) as total'))
            ->groupBy('skills.name')
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => ['label' => $row->name, 'total' => (int) $row->total])
            ->all();
    }

    private function exportApplications(Carbon $start, Carbon $end): array
    {
        $rows = Application::query()
            ->with(['candidate.user', 'job'])
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at')
            ->get()
            ->map(fn (Application $application) => [
                $application->id,
                $application->candidate?->user?->name,
                $application->candidate?->user?->email,
                $application->job?->title,
                $application->status->label(),
                $application->created_at?->toDateTimeString(),
            ]);

        return [
            ['ID', 'Candidate', 'Email', 'Job', 'Status', 'Applied At'],
            $rows,
        ];
    }

    private function exportCandidates(Carbon $start, Carbon $end): array
    {
        $rows = Candidate::query()
            ->with(['user', 'professionalCategory'])
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at')
            ->get()
            ->map(fn (Candidate $candidate) => [
                $candidate->id,
                $candidate->user?->name,
                $candidate->user?->email,
                $candidate->user?->phone,
                $candidate->professionalCategory?->name,
                $candidate->location,
                (float) $candidate->profile_completion,
                $candidate->archived_at ? 'Archived' : 'Active',
                $candidate->created_at?->toDateTimeString(),
            ]);

        return [
            ['ID', 'Name', 'Email', 'Phone', 'Category', 'Location', 'Profile Completion', 'Status', 'Registered At'],
            $rows,
        ];
    }

    private function exportJobs(Carbon $start, Carbon $end): array
    {
        $rows = Job::query()
            ->withCount('applications')
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at')
            ->get()
            ->map(fn (Job $job) => [
                $job->id,
                $job->title,
                $job->location,
                $job->status->label(),
                $job->applications_count,
                $job->application_deadline?->toDateString(),
                $job->created_at?->toDateTimeString(),
            ]);

        return [
            ['ID', 'Title', 'Location', 'Status', 'Applications', 'Deadline', 'Created At'],
            $rows,
        ];
    }

    private function exportInterviews(Carbon $start, Carbon $end): array
    {
        $rows = Interview::query()
            ->with(['application.candidate.user', 'application.job'])
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('interview_date')
            ->get()
            ->map(fn (Interview $interview) => [
                $interview->id,
                $interview->application?->candidate?->user?->name,
                $interview->application?->job?->title,
                $interview->interview_date?->toDateString(),
                $interview->interview_time,
                $interview->type->label(),
                $interview->status->label(),
                $interview->interviewer_name,
            ]);

        return [
            ['ID', 'Candidate', 'Job', 'Date', 'Time', 'Type', 'Status', 'Interviewer'],
            $rows,
        ];
    }

    private function exportEmailLogs(Carbon $start, Carbon $end): array
    {
        $rows = EmailLog::query()
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at')
            ->get()
            ->map(fn (EmailLog $log) => [
                $log->id,
                $log->to_email,
                $log->subject,
                $log->template_key,
                $log->status,
                $log->created_at?->toDateTimeString(),
            ]);

        return [
            ['ID', 'Recipient', 'Subject', 'Template', 'Status', 'Sent At'],
            $rows,
        ];
    }

    private function change(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return $current === 0 ? 0.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
