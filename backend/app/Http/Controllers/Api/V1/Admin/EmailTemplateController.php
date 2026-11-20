<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Services\AuditService;
use App\Services\EmailTemplateService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmailTemplateController extends Controller
{
    public function __construct(
        private readonly EmailTemplateService $emailTemplateService,
        private readonly AuditService $auditService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:all,active,inactive'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $templates = $this->emailTemplateService->paginate($filters, (int) ($filters['per_page'] ?? 15));

        return ApiResponse::paginated(
            $templates,
            collect($templates->items())->map(fn (EmailTemplate $template) => $this->emailTemplateService->toPayload($template))->all()
        );
    }

    public function options(): JsonResponse
    {
        return ApiResponse::success($this->emailTemplateService->options());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateTemplate($request);
        $template = $this->emailTemplateService->create($data);

        $this->auditService->log('email_template.created', $template, 'Email template created');

        return ApiResponse::success($this->emailTemplateService->toPayload($template), 'Email template created.', 201);
    }

    public function show(EmailTemplate $emailTemplate): JsonResponse
    {
        return ApiResponse::success($this->emailTemplateService->toPayload($emailTemplate));
    }

    public function update(Request $request, EmailTemplate $emailTemplate): JsonResponse
    {
        $data = $this->validateTemplate($request, $emailTemplate);
        $template = $this->emailTemplateService->update($emailTemplate, $data);

        $this->auditService->log('email_template.updated', $template, 'Email template updated');

        return ApiResponse::success($this->emailTemplateService->toPayload($template), 'Email template updated.');
    }

    public function destroy(EmailTemplate $emailTemplate): JsonResponse
    {
        $this->emailTemplateService->delete($emailTemplate);

        $this->auditService->log('email_template.deleted', $emailTemplate, 'Email template deleted');

        return ApiResponse::success(null, 'Email template deleted.');
    }

    public function duplicate(EmailTemplate $emailTemplate): JsonResponse
    {
        $template = $this->emailTemplateService->duplicate($emailTemplate);

        $this->auditService->log('email_template.duplicated', $template, 'Email template duplicated');

        return ApiResponse::success($this->emailTemplateService->toPayload($template), 'Email template duplicated.', 201);
    }

    private function validateTemplate(Request $request, ?EmailTemplate $template = null): array
    {
        $keyRule = Rule::unique('email_templates', 'template_key');

        if ($template !== null) {
            $keyRule->ignore($template->id);
        }

        return $request->validate([
            'template_key' => [($template ? 'sometimes' : 'required'), 'string', 'max:80', 'regex:/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/', $keyRule],
            'label' => [($template ? 'sometimes' : 'required'), 'string', 'max:150'],
            'subject' => [($template ? 'sometimes' : 'required'), 'string', 'max:255'],
            'body' => [($template ? 'sometimes' : 'required'), 'string', 'max:30000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }
}
