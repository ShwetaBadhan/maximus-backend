<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Services\AuditService;
use App\Services\EmailTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmailTemplateController extends Controller
{
    public function __construct(
        private readonly EmailTemplateService $emailTemplateService,
        private readonly AuditService $auditService,
    ) {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:all,active,inactive'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return view('admin.email-templates.index', [
            'templates' => $this->emailTemplateService->paginate($filters, (int) ($filters['per_page'] ?? 15)),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('admin.email-templates.form', [
            'template' => null,
            'mode' => 'create',
            'tokens' => $this->tokens(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateTemplate($request);
        $template = $this->emailTemplateService->create($data);

        $this->auditService->log('email_template.created', $template, 'Email template created');

        return redirect()->route('admin.email-templates.index')->with('status', 'Email template created.');
    }

    public function show(EmailTemplate $emailTemplate): View
    {
        return view('admin.email-templates.show', [
            'template' => $emailTemplate,
            'tokens' => $this->tokens(),
        ]);
    }

    public function edit(EmailTemplate $emailTemplate): View
    {
        return view('admin.email-templates.form', [
            'template' => $emailTemplate,
            'mode' => 'edit',
            'tokens' => $this->tokens(),
        ]);
    }

    public function update(Request $request, EmailTemplate $emailTemplate): RedirectResponse
    {
        $data = $this->validateTemplate($request, $emailTemplate);
        $template = $this->emailTemplateService->update($emailTemplate, $data);

        $this->auditService->log('email_template.updated', $template, 'Email template updated');

        return redirect()->route('admin.email-templates.index')->with('status', 'Email template updated.');
    }

    public function duplicate(EmailTemplate $emailTemplate): RedirectResponse
    {
        $template = $this->emailTemplateService->duplicate($emailTemplate);

        $this->auditService->log('email_template.duplicated', $template, 'Email template duplicated');

        return redirect()->route('admin.email-templates.index')->with('status', 'Email template duplicated.');
    }

    public function destroy(EmailTemplate $emailTemplate): RedirectResponse
    {
        $this->emailTemplateService->delete($emailTemplate);

        $this->auditService->log('email_template.deleted', $emailTemplate, 'Email template deleted');

        return redirect()->route('admin.email-templates.index')->with('status', 'Email template deleted.');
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

    private function tokens(): array
    {
        return [
            'name',
            'email',
            'message',
            'job_title',
            'job_reference',
            'company_name',
            'sender_name',
            'portal_url',
            'date',
            'current_year',
            'interview_date',
            'interview_time',
            'interview_location',
            'interview_type',
            'interviewer',
            'notes',
        ];
    }
}
