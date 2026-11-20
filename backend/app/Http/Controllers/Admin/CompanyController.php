<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CompanyStatus;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Industry;
use App\Rules\MaxWords;
use App\Services\AuditService;
use App\Services\CompanyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function __construct(
        private readonly CompanyService $companyService,
        private readonly AuditService $auditService,
    ) {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:all,active,inactive'],
            'industry_id' => ['nullable', 'integer', 'exists:industries,id'],
            'industry' => ['nullable', 'string', 'max:150'],
            'sort' => ['nullable', 'in:latest,name,jobs'],
            'direction' => ['nullable', 'in:asc,desc'],
        ]);

        return view('admin.companies.index', [
            'companies' => $this->companyService->paginate($filters, 15),
            'filters' => $filters,
            'industries' => $this->industryOptions(),
        ]);
    }

    public function create(): View
    {
        return view('admin.companies.form', [
            'company' => new Company(['status' => CompanyStatus::Active]),
            'industries' => $this->industryOptions(),
            'selectedIndustries' => [],
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $company = $this->companyService->create(
            $request->validate($this->rules()),
            $request->file('logo')
        );

        $this->auditService->log('company.created', $company, 'Company created');

        return redirect()->route('admin.companies.index')->with('status', 'Company created.');
    }

    public function show(Company $company): View
    {
        $company->load('industries')->loadCount('jobs');

        return view('admin.companies.show', [
            'company' => $company,
            'jobs' => $company->jobs()
                ->with(['category', 'employmentType'])
                ->latest()
                ->paginate(15, ['*'], 'jobs_page'),
        ]);
    }

    public function edit(Company $company): View
    {
        $company->load('industries');

        return view('admin.companies.form', [
            'company' => $company,
            'industries' => $this->industryOptions(),
            'selectedIndustries' => $company->industries->pluck('id')->all(),
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $company = $this->companyService->update(
            $company,
            $request->validate($this->rules()),
            $request->file('logo')
        );

        $this->auditService->log('company.updated', $company, 'Company updated');

        return redirect()->route('admin.companies.show', $company)->with('status', 'Company updated.');
    }

    public function destroy(Company $company): RedirectResponse
    {
        $this->companyService->delete($company);

        return redirect()->route('admin.companies.index')->with('status', 'Company deleted.');
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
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
            'status' => ['required', Rule::enum(CompanyStatus::class)],
        ];
    }

    private function industryOptions()
    {
        return Industry::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
    }
}
