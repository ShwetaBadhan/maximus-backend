<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use App\Services\CommunicationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommunicationController extends Controller
{
    public function __construct(private readonly CommunicationService $communicationService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'template_key' => ['nullable', 'string', 'max:60'],
            'email_type' => ['nullable', 'string', 'max:30'],
            'candidate_id' => ['nullable', 'integer'],
            'application_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:queued,sent,failed'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $logs = $this->communicationService->logs($filters, (int) ($filters['per_page'] ?? 15));

        return ApiResponse::paginated(
            $logs,
            collect($logs->items())->map(fn (EmailLog $log) => $this->logPayload($log))->all()
        );
    }

    public function show(EmailLog $emailLog): JsonResponse
    {
        return ApiResponse::success($this->logPayload($this->communicationService->show($emailLog)));
    }

    public function templates(): JsonResponse
    {
        return ApiResponse::success($this->communicationService->templates());
    }

    public function send(Request $request): JsonResponse
    {
        $data = $request->validate([
            'audience' => ['required', 'in:manual,candidate,candidates,all_candidates'],
            'email' => ['nullable', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'candidate_id' => ['nullable', 'integer', 'exists:candidates,id'],
            'candidate_ids' => ['required_if:audience,candidates', 'array'],
            'candidate_ids.*' => ['integer', 'exists:candidates,id'],
            'job_category_id' => ['nullable', 'integer', 'exists:job_categories,id'],
            'location' => ['nullable', 'string', 'max:150'],
            'job_title' => ['nullable', 'string', 'max:200'],
            'job_reference' => ['nullable', 'string', 'max:100'],
            'interview_date' => ['nullable', 'string', 'max:100'],
            'interview_time' => ['nullable', 'string', 'max:100'],
            'interview_location' => ['nullable', 'string', 'max:200'],
            'interview_type' => ['nullable', 'string', 'max:100'],
            'interviewer' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'template_key' => ['required', 'string', 'max:80'],
            'email_type' => ['nullable', 'string', 'max:30'],
            'application_id' => ['nullable', 'integer', 'exists:applications,id'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:20000'],
            'message' => ['nullable', 'string', 'max:20000'],
        ]);

        $result = $this->communicationService->send($data);

        return ApiResponse::success($result, 'Communication processed.');
    }

    public function reminders(Request $request): JsonResponse
    {
        $data = $request->validate([
            'application_ids' => ['required', 'array', 'min:1'],
            'application_ids.*' => ['integer', 'exists:applications,id'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:20000'],
        ]);

        $result = $this->communicationService->sendReminders($data);

        return ApiResponse::success($result, 'Reminders processed.');
    }

    private function logPayload(EmailLog $log): array
    {
        return [
            'id' => $log->id,
            'user_id' => $log->user_id,
            'to_email' => $log->to_email,
            'subject' => $log->subject,
            'template_key' => $log->template_key,
            'email_type' => $log->email_type,
            'message' => $log->message,
            'candidate_id' => $log->candidate_id,
            'candidate' => $log->relationLoaded('candidate') && $log->candidate
                ? [
                    'id' => $log->candidate->id,
                    'candidate_id' => $log->candidate->candidate_id,
                    'name' => $log->candidate->user?->name,
                    'email' => $log->candidate->user?->email,
                ]
                : null,
            'application_id' => $log->application_id,
            'application' => $log->relationLoaded('application') && $log->application
                ? [
                    'id' => $log->application->id,
                    'application_id' => $log->application->application_id,
                ]
                : null,
            'sent_by' => $log->sent_by,
            'sender' => $log->relationLoaded('sender') ? $log->sender?->name : null,
            'status' => $log->status,
            'attempts' => $log->attempts,
            'error_message' => $log->error_message,
            'related_type' => $log->related_type,
            'related_id' => $log->related_id,
            'user' => $log->relationLoaded('user') ? $log->user?->name : null,
            'sent_at' => $log->sent_at?->toIso8601String(),
            'created_at' => $log->created_at?->toIso8601String(),
        ];
    }
}
