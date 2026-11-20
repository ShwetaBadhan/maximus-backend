<?php

namespace App\Http\Requests\Admin;

use App\Enums\SalaryPeriod;
use App\Enums\WorkMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('salary_currency')) {
            $this->merge(['salary_currency' => mb_strtoupper((string) $this->input('salary_currency'))]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'industry_id' => ['nullable', 'integer', 'exists:industries,id'],
            'job_category_id' => ['required', 'integer', 'exists:job_categories,id'],
            'experience_level_id' => ['nullable', 'integer', 'exists:experience_levels,id'],
            'employment_type_id' => ['required', 'integer', 'exists:employment_types,id'],
            'location' => ['required', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:50000'],
            'responsibilities' => ['required', 'string', 'max:50000'],
            'requirements' => ['required', 'string', 'max:50000'],
            'benefits' => ['nullable', 'string', 'max:50000'],
            'salary_min' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'salary_max' => ['nullable', 'numeric', 'min:0', 'max:9999999999', 'gte:salary_min'],
            'salary_currency' => ['sometimes', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'salary_period' => ['sometimes', Rule::enum(SalaryPeriod::class)],
            'salary_negotiable' => ['sometimes', 'boolean'],
            'vacancies_count' => ['sometimes', 'integer', 'min:1', 'max:999'],
            'application_deadline' => ['nullable', 'date', 'after_or_equal:today'],
            'required_skills' => ['nullable', 'string', 'max:5000'],
            'work_mode' => ['sometimes', Rule::enum(WorkMode::class)],
            'is_featured' => ['sometimes', 'boolean'],
            'featured_until' => ['nullable', 'date', 'after_or_equal:today'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
