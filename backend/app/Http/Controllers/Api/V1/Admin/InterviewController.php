<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\InterviewStatus;
use App\Enums\InterviewType;
use App\Http\Controllers\Controller;
use App\Http\Resources\AdminInterviewResource;
use App\Models\Interview;
use App\Services\InterviewService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InterviewController extends Controller
{
    public function __construct(private readonly InterviewService $interviewService)
    {
    }

    public function index(Request $request): JsonResponse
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
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $interviews = $this->interviewService->paginate($filters, (int) ($filters['per_page'] ?? 15));

        return ApiResponse::paginated(
            $interviews,
            AdminInterviewResource::collection($interviews->items())
        );
    }

    public function calendar(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date'],
        ]);

        return ApiResponse::success($this->interviewService->calendar($filters));
    }

    public function store(Request $request): JsonResponse
    {
        $interview = $this->interviewService->create($this->validateInterview($request));

        return ApiResponse::success(new AdminInterviewResource($interview), 'Interview scheduled.', 201);
    }

    public function bulk(Request $request): JsonResponse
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

        return ApiResponse::success($result, 'Bulk interviews processed.', 201);
    }

    public function show(Interview $interview): JsonResponse
    {
        $interview->load(['application.candidate.user', 'application.job.company', 'interviewer', 'creator']);

        return ApiResponse::success(new AdminInterviewResource($interview));
    }

    public function update(Request $request, Interview $interview): JsonResponse
    {
        $data = $this->validateInterview($request, $interview);
        $interview = $this->interviewService->update($interview, $data);

        return ApiResponse::success(new AdminInterviewResource($interview), 'Interview updated.');
    }

    public function updateStatus(Request $request, Interview $interview): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(InterviewStatus::class)],
        ]);

        $interview = $this->interviewService->updateStatus(
            $interview,
            InterviewStatus::from($data['status'])
        );

        return ApiResponse::success(new AdminInterviewResource($interview), 'Interview status updated.');
    }

    public function destroy(Interview $interview): JsonResponse
    {
        $this->interviewService->delete($interview);

        return ApiResponse::success(null, 'Interview deleted.');
    }

    public function resendInvitation(Interview $interview): JsonResponse
    {
        $result = $this->interviewService->sendInvitation($interview);

        return ApiResponse::success($result, match ($result['status']) {
            'sent' => 'Interview invitation queued.',
            'failed' => 'Interview invitation could not be sent.',
            default => 'Interview invitation skipped.',
        });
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
