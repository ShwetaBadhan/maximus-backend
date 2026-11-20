<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\InterviewStatus;
use App\Enums\JobStatus;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\EmailLog;
use App\Models\Interview;
use App\Models\Job;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function overview(): array
    {
        return [
            'kpis' => $this->kpis(),
            'recent_applications' => $this->recentApplications(),
            'recent_candidates' => $this->recentCandidates(),
            'active_jobs' => $this->activeJobs(),
            'upcoming_interviews' => $this->upcomingInterviews(),
        ];
    }

    public function kpis(): array
    {
        $currentStart = now()->subDays(30);
        $previousStart = now()->subDays(60);

        $newCandidates = Candidate::query()->where('created_at', '>=', $currentStart)->count();
        $previousCandidates = Candidate::query()
            ->whereBetween('created_at', [$previousStart, $currentStart])
            ->count();

        $newApplications = Application::query()->where('created_at', '>=', $currentStart)->count();
        $previousApplications = Application::query()
            ->whereBetween('created_at', [$previousStart, $currentStart])
            ->count();

        $newShortlisted = Application::query()
            ->where('status', ApplicationStatus::Shortlisted->value)
            ->where('updated_at', '>=', $currentStart)
            ->count();

        $previousShortlisted = Application::query()
            ->where('status', ApplicationStatus::Shortlisted->value)
            ->whereBetween('updated_at', [$previousStart, $currentStart])
            ->count();

        $statusCounts = Application::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'total_companies' => Company::query()->count(),
            'active_companies' => Company::query()->where('status', 'active')->count(),
            'total_candidates' => Candidate::query()->count(),
            'new_candidates' => $newCandidates,
            'active_jobs' => Job::query()->where('status', JobStatus::Published->value)->count(),
            'draft_jobs' => Job::query()->where('status', JobStatus::Draft->value)->count(),
            'closed_jobs' => Job::query()->where('status', JobStatus::Closed->value)->count(),
            'total_applications' => Application::query()->count(),
            'pending_applications' => (int) ($statusCounts[ApplicationStatus::Applied->value] ?? 0),
            'under_review' => (int) ($statusCounts[ApplicationStatus::UnderReview->value] ?? 0),
            'shortlisted_candidates' => (int) ($statusCounts[ApplicationStatus::Shortlisted->value] ?? 0),
            'scheduled_interviews' => Interview::query()
                ->where('status', InterviewStatus::Scheduled->value)
                ->whereDate('interview_date', '>=', today())
                ->count(),
            'selected_candidates' => (int) ($statusCounts[ApplicationStatus::Selected->value] ?? 0),
            'rejected_applications' => (int) ($statusCounts[ApplicationStatus::Rejected->value] ?? 0),
            'reminders_sent' => EmailLog::query()->where('email_type', 'reminder')->count(),
            'bulk_interview_batches' => Interview::query()
                ->whereNotNull('batch_id')
                ->distinct()
                ->count('batch_id'),
            'trends' => [
                'new_candidates' => $this->percentageChange($newCandidates, $previousCandidates),
                'applications' => $this->percentageChange($newApplications, $previousApplications),
                'shortlisted' => $this->percentageChange($newShortlisted, $previousShortlisted),
                'total_candidates' => $this->percentageChange(
                    Candidate::query()->where('created_at', '>=', $currentStart)->count(),
                    $previousCandidates
                ),
            ],
        ];
    }

    public function charts(int $days = 30): array
    {
        $days = in_array($days, [7, 30, 90], true) ? $days : 30;
        $start = now()->subDays($days - 1)->startOfDay();
        $useWeekly = $days > 30;

        return [
            'range_days' => $days,
            'application_trend' => $this->trend(
                Application::query(),
                $start,
                $days,
                $useWeekly
            ),
            'candidate_trend' => $this->trend(
                Candidate::query(),
                $start,
                $days,
                $useWeekly
            ),
            'status_distribution' => $this->statusDistribution(),
            'job_applications' => $this->jobApplications(),
        ];
    }

    public function recentApplications(int $limit = 8): array
    {
        return Application::query()
            ->with(['candidate.user', 'job'])
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (Application $application) => [
                'id' => $application->id,
                'application_id' => $application->application_id,
                'candidate_id' => $application->candidate_id,
                'candidate_name' => $application->candidate?->user?->name,
                'candidate_email' => $application->candidate?->user?->email,
                'job_title' => $application->job?->title,
                'job_id' => $application->job_id,
                'status' => $application->status->value,
                'status_label' => $application->status->label(),
                'created_at' => $application->created_at?->toIso8601String(),
            ])
            ->all();
    }

    public function recentCandidates(int $limit = 8): array
    {
        return Candidate::query()
            ->with(['user', 'professionalCategory'])
            ->withCount('skills')
            ->latest('candidates.created_at')
            ->limit($limit)
            ->get()
            ->map(fn (Candidate $candidate) => [
                'id' => $candidate->id,
                'name' => $candidate->user?->name,
                'email' => $candidate->user?->email,
                'phone' => $candidate->user?->phone,
                'category' => $candidate->professionalCategory?->name,
                'profile_completion' => (float) $candidate->profile_completion,
                'created_at' => $candidate->created_at?->toIso8601String(),
            ])
            ->all();
    }

    public function activeJobs(int $limit = 8): array
    {
        return Job::query()
            ->with(['company'])
            ->withCount('applications')
            ->where('status', JobStatus::Published->value)
            ->latest('published_at')
            ->limit($limit)
            ->get()
            ->map(fn (Job $job) => [
                'id' => $job->id,
                'job_id' => $job->job_id,
                'title' => $job->title,
                'company' => $job->company?->name,
                'location' => $job->location,
                'employment_type' => $job->employmentType?->name,
                'applications_count' => $job->applications_count,
                'status' => $job->status->value,
                'published_at' => $job->published_at?->toIso8601String(),
            ])
            ->all();
    }

    public function upcomingInterviews(int $limit = 8): array
    {
        return Interview::query()
            ->with(['application.candidate.user', 'application.job'])
            ->upcoming()
            ->limit($limit)
            ->get()
            ->map(fn (Interview $interview) => [
                'id' => $interview->id,
                'application_id' => $interview->application_id,
                'candidate_name' => $interview->application?->candidate?->user?->name,
                'job_title' => $interview->application?->job?->title,
                'interview_date' => $interview->interview_date?->toDateString(),
                'interview_time' => $interview->interview_time,
                'type' => $interview->type->value,
                'type_label' => $interview->type->label(),
                'status' => $interview->status->value,
                'status_label' => $interview->status->label(),
            ])
            ->all();
    }

    private function statusDistribution(): array
    {
        $counts = Application::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(ApplicationStatus::cases())
            ->map(fn (ApplicationStatus $status) => [
                'status' => $status->value,
                'label' => $status->label(),
                'total' => (int) ($counts[$status->value] ?? 0),
            ])
            ->values()
            ->all();
    }

    private function jobApplications(int $limit = 10): array
    {
        return Job::query()
            ->select(['id', 'title', 'status'])
            ->withCount('applications')
            ->orderByDesc('applications_count')
            ->limit($limit)
            ->get()
            ->map(fn (Job $job) => [
                'id' => $job->id,
                'title' => $job->title,
                'status' => $job->status->value,
                'total' => $job->applications_count,
            ])
            ->all();
    }

    private function trend($query, Carbon $start, int $days, bool $weekly): array
    {
        $rows = $query
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day');

        $points = [];

        if ($weekly) {
            $cursor = $start->copy();

            while ($cursor->lte(now())) {
                $end = $cursor->copy()->addDays(6)->endOfDay();
                $total = (int) $rows
                    ->filter(fn ($value, $day) => Carbon::parse($day)->betweenIncluded($cursor, $end))
                    ->sum();

                $points[] = [
                    'label' => $cursor->format('M j'),
                    'date' => $cursor->toDateString(),
                    'total' => $total,
                ];

                $cursor->addWeek();
            }

            return $points;
        }

        for ($i = 0; $i < $days; $i++) {
            $date = $start->copy()->addDays($i);
            $key = $date->toDateString();

            $points[] = [
                'label' => $date->format('M j'),
                'date' => $key,
                'total' => (int) ($rows[$key] ?? 0),
            ];
        }

        return $points;
    }

    private function percentageChange(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return $current === 0 ? 0.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
