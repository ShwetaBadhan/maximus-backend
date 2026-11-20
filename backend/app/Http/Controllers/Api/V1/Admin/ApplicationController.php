<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AdminApplicationResource;
use App\Models\Application;
use App\Services\ApplicationService;
use App\Services\AuditService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ApplicationController extends Controller
{
    public function __construct(
        private readonly ApplicationService $applicationService,
        private readonly AuditService $auditService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'application_id' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', Rule::enum(ApplicationStatus::class)],
            'job_id' => ['nullable', 'integer'],
            'candidate_id' => ['nullable', 'integer'],
            'company_id' => ['nullable', 'integer'],
            'job_category_id' => ['nullable', 'integer'],
            'location' => ['nullable', 'string', 'max:150'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'trashed' => ['nullable', 'in:only'],
            'sort' => ['nullable', 'in:latest,status,candidate,application'],
            'direction' => ['nullable', 'in:asc,desc'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $applications = $this->applicationService->paginate($filters, (int) ($filters['per_page'] ?? 15));

        return ApiResponse::paginated(
            $applications,
            AdminApplicationResource::collection($applications->items())
        );
    }

    public function export(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::enum(ApplicationStatus::class)],
            'job_id' => ['nullable', 'integer'],
            'candidate_id' => ['nullable', 'integer'],
            'company_id' => ['nullable', 'integer'],
            'job_category_id' => ['nullable', 'integer'],
            'location' => ['nullable', 'string', 'max:150'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer'],
        ]);

        $csv = $this->applicationService->export($filters, $filters['ids'] ?? []);

        $this->auditService->log('application.exported', null, 'Application CSV export completed', [
            'filters' => $filters,
        ]);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="applications-export.csv"',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'candidate_id' => ['required', 'integer', 'exists:candidates,id'],
            'job_id' => ['required', 'integer', 'exists:jobs,id'],
            'cover_letter' => ['nullable', 'string', 'max:10000'],
            'additional_information' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', Rule::enum(ApplicationStatus::class)],
        ]);

        $application = $this->applicationService->create($data);

        return ApiResponse::success(
            new AdminApplicationResource($application),
            'Application created.',
            201
        );
    }

    public function show(Application $application): JsonResponse
    {
        return ApiResponse::success(
            new AdminApplicationResource($this->applicationService->find($application))
        );
    }

    public function update(Request $request, Application $application): JsonResponse
    {
        $data = $request->validate([
            'cover_letter' => ['nullable', 'string', 'max:10000'],
            'additional_information' => ['nullable', 'string', 'max:5000'],
        ]);

        return ApiResponse::success(
            new AdminApplicationResource($this->applicationService->update($application, $data)),
            'Application updated.'
        );
    }

    public function updateStatus(Request $request, Application $application): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ApplicationStatus::class)],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $target = ApplicationStatus::from($data['status']);
        $requiredPermission = match ($target) {
            ApplicationStatus::Shortlisted,
            ApplicationStatus::Interview,
            ApplicationStatus::Selected => 'applications.shortlist',
            ApplicationStatus::Rejected => 'applications.reject',
            default => null,
        };

        if (
            $requiredPermission !== null
            && ! $request->user()->hasAnyPermission([$requiredPermission, 'applications.manage'])
        ) {
            abort(403, 'You do not have permission to move an application to this status.');
        }

        $application = $this->applicationService->updateStatus(
            $application,
            $target,
            $data['note'] ?? null
        );

        return ApiResponse::success(
            new AdminApplicationResource($application),
            'Application status updated.'
        );
    }

    public function storeNote(Request $request, Application $application): JsonResponse
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:5000'],
        ]);

        return ApiResponse::success(
            new AdminApplicationResource($this->applicationService->addNote($application, $data['note'])),
            'Note added.'
        );
    }

    public function destroy(Application $application): JsonResponse
    {
        $this->applicationService->delete($application);

        return ApiResponse::success(null, 'Application deleted.');
    }

    public function restore(int $application): JsonResponse
    {
        return ApiResponse::success(
            new AdminApplicationResource($this->applicationService->restore($application)),
            'Application restored.'
        );
    }

    public function downloadCv(Application $application)
    {
        $disk = Storage::disk(config('maximus.cv.disk'));

        if (blank($application->cv_snapshot_path) || ! $disk->exists($application->cv_snapshot_path)) {
            abort(404, 'The application CV snapshot could not be found.');
        }

        $this->auditService->log('application.cv_downloaded', $application, 'Application CV downloaded');

        return $disk->download(
            $application->cv_snapshot_path,
            $application->cv_original_name ?: 'application-cv.pdf'
        );
    }
}
