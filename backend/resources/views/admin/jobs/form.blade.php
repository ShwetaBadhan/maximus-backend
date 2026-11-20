@extends('admin.layouts.master')

@section('title', $mode === 'create' ? 'New Job' : 'Edit Job')
@section('heading', $mode === 'create' ? 'New Job' : 'Edit Job')
@section('subheading', $mode === 'create' ? 'Create a vacancy as a draft before publishing' : $job->job_id.' · '.$job->slug)

@section('content')
    @if ($errors->any())
        <x-admin.alert type="danger" :dismissible="false" class="mb-4">
            <div class="fw-semibold mb-1">Please correct the highlighted fields.</div>
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-admin.alert>
    @endif

    <form method="POST" action="{{ $mode === 'create' ? route('admin.jobs.store') : route('admin.jobs.update', $job) }}">
        @csrf
        @if ($mode === 'edit')
            @method('PUT')
        @endif

        <div class="row g-3">
            <div class="col-xl-8">
                <x-admin.card title="Basics" subtitle="The core details candidates see first">
                    <div class="row g-3">
                        <div class="col-12">
                            <x-admin.field label="Job title" name="title" :value="$job->title" required placeholder="e.g. Senior Laravel Developer" />
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold required" for="company_id">Hiring company</label>
                            <input class="form-control form-control-sm mb-2" id="companySearch" type="search" placeholder="Type a Company ID or company name to filter the list" autocomplete="off">
                            <select class="form-select @error('company_id') is-invalid @enderror" id="company_id" name="company_id" size="6" data-searchable data-placeholder="Select hiring company" required>
                                <option value="">Select an active company</option>
                                @foreach ($options['companies'] as $company)
                                    <option value="{{ $company->id }}" @selected((int) old('company_id', $job->company_id) === $company->id)>{{ $company->company_id }} | {{ $company->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Companies are listed as Company ID first, followed by Company Name.</div>
                            <div class="small text-danger d-none mt-1" id="companyNoMatch">No companies match your search.</div>
                            @error('company_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold required" for="job_category_id">Category</label>
                            <select class="form-select @error('job_category_id') is-invalid @enderror" id="job_category_id" name="job_category_id" data-searchable required>
                                <option value="">Select category</option>
                                @foreach ($options['categories'] as $category)
                                    <option value="{{ $category->id }}" @selected((int) old('job_category_id', $job->job_category_id) === $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('job_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="industry_id">Industry</label>
                            <select class="form-select @error('industry_id') is-invalid @enderror" id="industry_id" name="industry_id" data-searchable>
                                <option value="">No industry</option>
                                @foreach ($options['industries'] as $industry)
                                    <option value="{{ $industry->id }}" @selected((int) old('industry_id', $job->industry_id) === $industry->id)>{{ $industry->name }}</option>
                                @endforeach
                            </select>
                            @error('industry_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold required" for="employment_type_id">Employment type</label>
                            <select class="form-select @error('employment_type_id') is-invalid @enderror" id="employment_type_id" name="employment_type_id" data-searchable required>
                                <option value="">Select employment type</option>
                                @foreach ($options['employmentTypes'] as $type)
                                    <option value="{{ $type->id }}" @selected((int) old('employment_type_id', $job->employment_type_id) === $type->id)>{{ $type->name }}</option>
                                @endforeach
                            </select>
                            @error('employment_type_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="experience_level_id">Experience level</label>
                            <select class="form-select @error('experience_level_id') is-invalid @enderror" id="experience_level_id" name="experience_level_id" data-searchable>
                                <option value="">Any level</option>
                                @foreach ($options['experienceLevels'] as $level)
                                    <option value="{{ $level->id }}" @selected((int) old('experience_level_id', $job->experience_level_id) === $level->id)>{{ $level->name }}</option>
                                @endforeach
                            </select>
                            @error('experience_level_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </x-admin.card>

                <x-admin.card title="Location" subtitle="Where the role is based and how it is performed">
                    <div class="row g-3">
                        <div class="col-12">
                            <x-admin.field label="Display location" name="location" :value="$job->location" required placeholder="e.g. Dubai, UAE" />
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="City" name="city" :value="$job->city" />
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Country" name="country" :value="$job->country" />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="work_mode">Work mode</label>
                            <select class="form-select @error('work_mode') is-invalid @enderror" id="work_mode" name="work_mode">
                                <option value="onsite" @selected(old('work_mode', $job->work_mode?->value ?? 'onsite') === 'onsite')>On-site</option>
                                <option value="remote" @selected(old('work_mode', $job->work_mode?->value ?? 'onsite') === 'remote')>Remote</option>
                                <option value="hybrid" @selected(old('work_mode', $job->work_mode?->value ?? 'onsite') === 'hybrid')>Hybrid</option>
                            </select>
                            @error('work_mode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </x-admin.card>

                <x-admin.card title="Job content" subtitle="Describe the role, expectations and benefits">
                    @foreach ([
                        'description' => 'Description',
                        'responsibilities' => 'Responsibilities',
                        'requirements' => 'Requirements',
                        'benefits' => 'Benefits',
                    ] as $field => $label)
                        <div class="{{ $loop->last ? '' : 'mb-3' }}">
                            <label class="form-label fw-semibold {{ in_array($field, ['description', 'responsibilities', 'requirements'], true) ? 'required' : '' }}" for="{{ $field }}">{{ $label }}</label>
                            <textarea class="form-control @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}" rows="6">{{ old($field, $job->{$field}) }}</textarea>
                            <div class="form-text">Basic HTML is allowed and is sanitized before display.</div>
                            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                    <div class="mt-3">
                        <x-admin.field label="Required skills" name="required_skills" :value="$job->required_skills" placeholder="PHP, Laravel, MySQL" help="Separate skills with commas." />
                    </div>
                </x-admin.card>

                @if ($mode === 'edit' && $job->statusHistories->isNotEmpty())
                    <x-admin.card title="Status activity" subtitle="Publication and lifecycle history">
                        <ul class="list-unstyled mb-0">
                            @foreach ($job->statusHistories as $history)
                                <li class="d-flex gap-3 {{ $loop->last ? '' : 'pb-3 border-bottom mb-3' }}">
                                    <x-admin.badge :status="$history->to_status?->value" :value="$history->to_status?->label()" />
                                    <div>
                                        <div class="small fw-semibold">{{ $history->note ?: 'Status changed.' }}</div>
                                        <div class="small text-secondary">{{ $history->created_at?->format('M j, Y g:i A') }} · {{ $history->changedBy?->name ?: 'System' }}</div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </x-admin.card>
                @endif
            </div>

            <div class="col-xl-4">
                <x-admin.card title="Compensation" subtitle="Optional salary details for candidates">
                    <div class="row g-3">
                        <div class="col-6">
                            <x-admin.field label="Minimum" name="salary_min" type="number" step="0.01" min="0" :value="$job->salary_min" />
                        </div>
                        <div class="col-6">
                            <x-admin.field label="Maximum" name="salary_max" type="number" step="0.01" min="0" :value="$job->salary_max" />
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold" for="salary_currency">Currency</label>
                            <select class="form-select @error('salary_currency') is-invalid @enderror" id="salary_currency" name="salary_currency">
                                @foreach (['USD', 'EUR', 'GBP', 'AED', 'SAR'] as $currency)
                                    <option value="{{ $currency }}" @selected(old('salary_currency', $job->salary_currency ?? 'USD') === $currency)>{{ $currency }}</option>
                                @endforeach
                            </select>
                            @error('salary_currency')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold" for="salary_period">Period</label>
                            <select class="form-select @error('salary_period') is-invalid @enderror" id="salary_period" name="salary_period">
                                <option value="year" @selected(old('salary_period', $job->salary_period?->value ?? 'year') === 'year')>Per year</option>
                                <option value="month" @selected(old('salary_period', $job->salary_period?->value ?? 'year') === 'month')>Per month</option>
                                <option value="hour" @selected(old('salary_period', $job->salary_period?->value ?? 'year') === 'hour')>Per hour</option>
                            </select>
                            @error('salary_period')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="form-check mt-3">
                        <input name="salary_negotiable" type="hidden" value="0">
                        <input class="form-check-input" id="salary_negotiable" name="salary_negotiable" type="checkbox" value="1" @checked(old('salary_negotiable', $job->salary_negotiable))>
                        <label class="form-check-label" for="salary_negotiable">Salary is negotiable</label>
                    </div>
                </x-admin.card>

                <x-admin.card title="Publication details" subtitle="Deadline, vacancies and featured placement">
                    <div class="mb-3">
                        <x-admin.field label="Vacancies" name="vacancies_count" type="number" min="1" :value="$job->vacancies_count ?? 1" />
                    </div>
                    <div class="mb-3">
                        <x-admin.field label="Application deadline" name="application_deadline" type="date" :value="$job->application_deadline?->toDateString()" />
                    </div>
                    <div class="form-check mb-3">
                        <input name="is_featured" type="hidden" value="0">
                        <input class="form-check-input" id="is_featured" name="is_featured" type="checkbox" value="1" @checked(old('is_featured', $job->is_featured))>
                        <label class="form-check-label" for="is_featured">Feature this job</label>
                    </div>
                    <div id="featuredUntilField">
                        <x-admin.field label="Featured until (optional)" name="featured_until" type="date" :value="$job->featured_until?->toDateString()" />
                    </div>
                </x-admin.card>

                <x-admin.card title="Search metadata" subtitle="How this job appears in search results">
                    <x-admin.field label="Meta title" name="meta_title" :value="$job->meta_title" maxlength="255" />
                    <x-admin.field label="Meta description" name="meta_description" type="textarea" :rows="3" :value="$job->meta_description" maxlength="500" />
                </x-admin.card>

                <x-admin.card title="Save job">
                    @if ($mode === 'edit')
                        <div class="d-flex justify-content-between align-items-center small mb-3">
                            <span class="text-secondary">Current status</span>
                            <x-admin.badge :status="$job->status?->value" :value="$job->status?->label()" />
                        </div>
                        <div class="alert alert-light border small mb-3">Unique Job ID: <strong>{{ $job->job_id }}</strong></div>
                    @endif
                    <div class="d-grid gap-2">
                        <x-admin.button type="submit" icon="bi-check-lg">{{ $mode === 'create' ? 'Create draft' : 'Save changes' }}</x-admin.button>
                        <x-admin.button :href="route('admin.jobs.index')" variant="outline-secondary">Cancel</x-admin.button>
                    </div>
                </x-admin.card>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (() => {
            const featured = document.getElementById('is_featured');
            const featuredField = document.getElementById('featuredUntilField');
            if (featured && featuredField) {
                const toggle = () => { featuredField.style.display = featured.checked ? '' : 'none'; };
                featured.addEventListener('change', toggle);
                toggle();
            }

            const search = document.getElementById('companySearch');
            const companySelect = document.getElementById('company_id');
            const noMatch = document.getElementById('companyNoMatch');
            if (!search || !companySelect) return;

            const options = Array.from(companySelect.options).filter((option) => option.value !== '');
            search.addEventListener('input', () => {
                const term = search.value.trim().toLowerCase();
                let matches = 0;
                options.forEach((option) => {
                    const visible = option.textContent.toLowerCase().includes(term);
                    option.hidden = !visible;
                    option.style.display = visible ? '' : 'none';
                    if (visible) matches++;
                });
                if (noMatch) noMatch.classList.toggle('d-none', matches > 0);
            });
        })();
    </script>
@endpush
