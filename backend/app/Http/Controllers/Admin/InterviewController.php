<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InterviewStatus;
use App\Enums\InterviewType;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\EmailLog;
use App\Models\Interview;
use App\Models\User;
use App\Services\InterviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InterviewController extends Controller
{
    public function __construct(private readonly InterviewService $interviewService)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::enum(InterviewStatus::class)],
            'type' => ['nullable', Rule::enum(InterviewType::class)],
            'interviewer_user_id' => ['nullable', 'integer'],
            'batch_id' => ['nullable', 'string', 'max:40'],
            'application_id' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'upcoming' => ['nullable', 'in:0,1'],
            'direction' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $perPage = (int) ($filters['per_page'] ?? 15);
        $interviews = $this->interviewService->paginate($filters, $perPage);
        $applications = Application::query()
            ->with(['candidate.user', 'job.company'])
            ->latest('id')
            ->limit(200)
            ->get();
        $users = User::query()->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.interviews.index', [
            'interviews' => $interviews,
            'filters' => $filters,
            'statuses' => InterviewStatus::cases(),
            'types' => InterviewType::cases(),
            'users' => $users,
            'applications' => $applications,
            'companies' => Company::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function calendar(Request $request): View
    {
        $filters = $request->validate([
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $month = filled($filters['month'] ?? null)
            ? Carbon::createFromFormat('Y-m', $filters['month'])->startOfMonth()
            : now()->startOfMonth();
        $start = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $events = $this->interviewService->calendar([
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
        ]);
        $grouped = collect($events)->groupBy('date');

        return view('admin.interviews.calendar', [
            'month' => $month,
            'start' => $start,
            'end' => $end,
            'events' => $events,
            'grouped' => $grouped,
            'prevMonth' => $month->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonth()->format('Y-m'),
        ]);
    }

    public function create(): View
    {
        $applications = Application::query()
            ->with(['candidate.user', 'job.company'])
            ->orderByDesc('id')
            ->get();
        $users = User::query()->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.interviews.create', [
            'applications' => $applications,
            'users' => $users,
            'statuses' => InterviewStatus::cases(),
            'types' => InterviewType::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateInterview($request);

        try {
            $interview = $this->interviewService->create($data);

            return redirect()
                ->route('admin.interviews.show', $interview)
                ->with('success', 'Interview scheduled.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'application_ids' => ['required', 'array', 'min:1'],
            'application_ids.*' => ['integer', 'exists:applications,id'],
            'interview_date' => ['required', 'date'],
            'interview_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:600'],
            'type' => ['nullable', Rule::enum(InterviewType::class)],
            'interviewer_ids' => ['nullable', 'array'],
            'interviewer_ids.*' => ['integer', 'exists:users,id'],
            'interviewer_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'interviewer_name' => ['nullable', 'string', 'max:150'],
            'interviewer_email' => ['nullable', 'email', 'max:255'],
            'meeting_link' => ['nullable', 'url', 'max:500'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'notify' => ['nullable', 'boolean'],
        ]);

        $result = $this->interviewService->bulkCreate($data);
        $summary = sprintf(
            'Bulk interviews processed. Batch %s: %d created, %d skipped, %d failed, %d emails sent, %d emails failed.',
            $result['batch_id'],
            $result['created'],
            $result['skipped'],
            $result['failed'],
            $result['emails_sent'],
            $result['emails_failed']
        );

        return back()
            ->with('success', $summary)
            ->with('bulk_result', $result);
    }

    public function show(Interview $interview): View
    {
        $interview->load([
            'application.candidate.user',
            'application.job.company',
            'interviewer',
            'creator',
        ]);
        $emailLogs = EmailLog::query()
            ->whereMorphedTo('related', $interview)
            ->latest('id')
            ->get();
        $auditLogs = AuditLog::query()
            ->with('user')
            ->where('model_type', $interview->getMorphClass())
            ->where('model_id', $interview->getKey())
            ->latest('id')
            ->get();

        return view('admin.interviews.show', [
            'interview' => $interview,
            'emailLogs' => $emailLogs,
            'auditLogs' => $auditLogs,
            'statuses' => InterviewStatus::cases(),
        ]);
    }

    public function edit(Interview $interview): View
    {
        $interview->load(['application.candidate.user', 'application.job.company', 'interviewer', 'creator']);
        $applications = Application::query()
            ->with(['candidate.user', 'job.company'])
            ->orderByDesc('id')
            ->get();
        $users = User::query()->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.interviews.edit', [
            'interview' => $interview,
            'applications' => $applications,
            'users' => $users,
            'statuses' => InterviewStatus::cases(),
            'types' => InterviewType::cases(),
        ]);
    }

    public function update(Request $request, Interview $interview): RedirectResponse
    {
        $data = $this->validateInterview($request, $interview);

        try {
            $this->interviewService->update($interview, $data);

            return redirect()
                ->route('admin.interviews.show', $interview)
                ->with('success', 'Interview updated.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }
    }

    public function status(Request $request, Interview $interview): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(InterviewStatus::class)],
        ]);

        $this->interviewService->updateStatus(
            $interview,
            InterviewStatus::from($data['status'])
        );

        return back()->with('success', 'Interview status updated.');
    }

    public function rescheduleForm(Interview $interview): View
    {
        $interview->load(['application.candidate.user', 'application.job.company', 'interviewer']);
        $users = User::query()->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.interviews.reschedule', [
            'interview' => $interview,
            'users' => $users,
            'statuses' => InterviewStatus::cases(),
            'types' => InterviewType::cases(),
        ]);
    }

    public function reschedule(Request $request, Interview $interview): RedirectResponse
    {
        $data = $this->validateInterview($request, $interview);

        $rescheduleChoice = $request->input('mark_rescheduled', $request->input('status_rescheduled'));
        if ($rescheduleChoice !== null && $rescheduleChoice !== '') {
            $data['status'] = filter_var($rescheduleChoice, FILTER_VALIDATE_BOOLEAN)
                ? InterviewStatus::Rescheduled->value
                : InterviewStatus::Scheduled->value;
        } elseif ($request->input('keep_scheduled') === '1') {
            $data['status'] = InterviewStatus::Scheduled->value;
        }


        try {
            $this->interviewService->update($interview, $data);

            return redirect()
                ->route('admin.interviews.show', $interview)
                ->with('success', 'Interview rescheduled.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }
    }

    public function history(Interview $interview): View
    {
        $interview->load([
            'application.candidate.user',
            'application.job.company',
            'application.histories.changedBy',
            'interviewer',
            'creator',
        ]);
        $emailLogs = EmailLog::query()
            ->whereMorphedTo('related', $interview)
            ->latest('id')
            ->get();
        $auditLogs = AuditLog::query()
            ->with('user')
            ->where('model_type', $interview->getMorphClass())
            ->where('model_id', $interview->getKey())
            ->latest('id')
            ->get();

        return view('admin.interviews.history', [
            'interview' => $interview,
            'emailLogs' => $emailLogs,
            'auditLogs' => $auditLogs,
            'applicationHistories' => $interview->application?->histories()->with('changedBy')->latest('id')->get() ?? collect(),
        ]);
    }

    public function resendInvitation(Interview $interview): RedirectResponse
    {
        $result = $this->interviewService->sendInvitation($interview);
        $message = match ($result['status']) {
            'sent' => 'Interview invitation queued.',
            'failed' => 'Interview invitation could not be sent.',
            default => 'Interview invitation skipped.',
        };
        $key = $result['status'] === 'failed' ? 'error' : 'success';

        return back()->with($key, $message);
    }

    public function destroy(Interview $interview): RedirectResponse
    {
        $this->interviewService->delete($interview);

        return redirect()->route('admin.interviews.index')->with('success', 'Interview deleted.');
    }

    private function validateInterview(Request $request, ?Interview $interview = null): array
    {
        $required = $interview === null ? 'required' : 'sometimes';

        return $request->validate([
            'application_id' => [$interview === null ? 'required' : 'sometimes', 'integer', 'exists:applications,id'],
            'interview_date' => [$required, 'date'],
            'interview_time' => [$required, 'date_format:H:i'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:600'],
            'type' => ['nullable', Rule::enum(InterviewType::class)],
            'interviewer_name' => ['nullable', 'string', 'max:150'],
            'interviewer_email' => ['nullable', 'email', 'max:255'],
            'interviewer_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'interviewer_ids' => ['nullable', 'array'],
            'interviewer_ids.*' => ['integer', 'exists:users,id'],
            'meeting_link' => ['nullable', 'url', 'max:500'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', Rule::enum(InterviewStatus::class)],
            'notify' => ['nullable', 'boolean'],
        ]);
    }
}
