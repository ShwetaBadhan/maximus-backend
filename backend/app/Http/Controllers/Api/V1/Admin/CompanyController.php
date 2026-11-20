<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Rules\MaxWords;
use App\Services\AuditService;
use App\Services\CompanyService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    public function __construct(
        private readonly CompanyService $companyService,
        private readonly AuditService $auditService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:all,active,inactive'],
            'industry' => ['nullable', 'string', 'max:150'],
            'industry_id' => ['nullable', 'integer', 'exists:industries,id'],
            'industry_ids' => ['nullable', 'array'],
            'industry_ids.*' => ['integer', 'exists:industries,id'],
            'sort' => ['nullable', 'in:latest,name,jobs'],
            'direction' => ['nullable', 'in:asc,desc'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $companies = $this->companyService->paginate($filters, (int) ($filters['per_page'] ?? 15));

        return ApiResponse::paginated(
            $companies,
            CompanyResource::collection($companies->items())
        );
    }

    public function options(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'active_only' => ['nullable', Rule::in([true, false, 1, 0, '1', '0', 'true', 'false'])],
        ]);

        return ApiResponse::success(
            $this->companyService->options(filter_var($validated['active_only'] ?? true, FILTER_VALIDATE_BOOLEAN))
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateCompany($request);
        $company = $this->companyService->create($data, $request->file('logo'));

        $this->auditService->log('company.created', $company, 'Company created');

        return ApiResponse::success(new CompanyResource($company), 'Company created.', 201);
    }

    public function show(Company $company): JsonResponse
    {
        $company->load([
            'industries',
            'jobs' => fn ($jobs) => $jobs->with(['category', 'employmentType'])->latest(),
        ]);

        return ApiResponse::success(new CompanyResource($company));
    }

    public function update(Request $request, Company $company): JsonResponse
    {
        $data = $this->validateCompany($request, $company);
        $company = $this->companyService->update($company, $data, $request->file('logo'));

        $this->auditService->log('company.updated', $company, 'Company updated');

        return ApiResponse::success(new CompanyResource($company), 'Company updated.');
    }

    public function destroy(Company $company): JsonResponse
    {
        $this->companyService->delete($company);

        return ApiResponse::success(null, 'Company deleted.');
    }

    private function validateCompany(Request $request, ?Company $company = null): array
    {
        return $request->validate([
            'name' => [($company ? 'sometimes' : 'required'), 'string', 'max:200'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'website' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:191'],
            'contact_number' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:2000'],
            'short_introduction' => ['nullable', 'string', 'max:5000', new MaxWords(250)],
            'industry_ids' => ['nullable', 'array'],
            'industry_ids.*' => ['integer', 'exists:industries,id'],
            'industry_ids_present' => ['nullable', 'boolean'],
            'industry_id' => ['nullable', 'integer', 'exists:industries,id'],
            'status' => ['nullable', Rule::enum(\App\Enums\CompanyStatus::class)],
        ]);
    }
}
