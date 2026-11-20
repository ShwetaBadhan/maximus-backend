@php
    $isEdit = ($mode ?? 'create') === 'edit';
    $toDate = fn ($value) => $value instanceof \Carbon\CarbonInterface ? $value->toDateString() : $value;
    $toArray = fn ($value, array $fallback = []) => is_array($value) && $value !== [] ? $value : $fallback;

    $educations = old('educations', []);
    if ($educations === [] && $isEdit) {
        $educations = $candidate->educations->map(fn ($item) => [
            'institution' => $item->institution,
            'qualification' => $item->qualification,
            'field_of_study' => $item->field_of_study,
            'start_date' => $toDate($item->start_date),
            'end_date' => $toDate($item->end_date),
            'is_current' => $item->is_current,
            'grade' => $item->grade,
            'description' => $item->description,
        ])->all();
    }
    $educations = $toArray($educations, [0 => []]);

    $experiences = old('experiences', []);
    if ($experiences === [] && $isEdit) {
        $experiences = $candidate->experiences->map(fn ($item) => [
            'company_name' => $item->company_name,
            'job_title' => $item->job_title,
            'employment_type_id' => $item->employment_type_id,
            'location' => $item->location,
            'start_date' => $toDate($item->start_date),
            'end_date' => $toDate($item->end_date),
            'is_current' => $item->is_current,
            'description' => $item->description,
        ])->all();
    }
    $experiences = $toArray($experiences, [0 => []]);

    $skills = old('skills', []);
    if ($skills === [] && $isEdit) {
        $skills = $candidate->skills->map(fn ($item) => [
            'id' => $item->id,
            'name' => $item->name,
            'proficiency' => $item->pivot?->proficiency,
            'years_experience' => $item->pivot?->years_experience,
        ])->all();
    }
    $skills = $toArray($skills, [0 => []]);

    $certifications = old('certifications', []);
    if ($certifications === [] && $isEdit) {
        $certifications = $candidate->certifications->map(fn ($item) => [
            'name' => $item->name,
            'issuing_organization' => $item->issuing_organization,
            'issue_date' => $toDate($item->issue_date),
            'expiry_date' => $toDate($item->expiry_date),
            'credential_id' => $item->credential_id,
            'credential_url' => $item->credential_url,
        ])->all();
    }
    $certifications = $toArray($certifications, [0 => []]);

    $languages = old('languages', []);
    if ($languages === [] && $isEdit) {
        $languages = $candidate->languages->map(fn ($item) => [
            'language' => $item->language,
            'proficiency' => $item->proficiency?->value ?? $item->proficiency,
        ])->all();
    }
    $languages = $toArray($languages, [0 => []]);

    $preferenceModel = $isEdit ? $candidate->jobPreferences : null;
    $preferences = old('preferences', []);
    if ($preferences === [] && $preferenceModel) {
        $preferences = [
            'job_category_id' => $preferenceModel->job_category_id,
            'employment_type_id' => $preferenceModel->employment_type_id,
            'preferred_location' => $preferenceModel->preferred_location,
            'preferred_locations' => $preferenceModel->preferred_locations ?? [],
            'preferred_job_category_ids' => $preferenceModel->preferred_job_category_ids ?? [],
            'preferred_employment_type_ids' => $preferenceModel->preferred_employment_type_ids ?? [],
            'minimum_salary' => $preferenceModel->minimum_salary,
            'salary_currency' => $preferenceModel->salary_currency,
            'salary_period' => $preferenceModel->salary_period?->value ?? 'year',
            'is_open_to_relocate' => $preferenceModel->is_open_to_relocate,
            'availability' => $preferenceModel->availability?->value,
        ];
    }

    $notificationModel = $isEdit ? $candidate->notificationSetting : null;
    $notifications = old('notifications', []);
    if ($notifications === [] && $notificationModel) {
        $notifications = [
            'application_updates' => $notificationModel->application_updates,
            'interview_updates' => $notificationModel->interview_updates,
            'job_alerts' => $notificationModel->job_alerts,
            'marketing' => $notificationModel->marketing,
        ];
    }

    $categoryOptions = $options['categories']->pluck('name', 'id')->all();
    $skillOptions = $options['skills']->pluck('name', 'id')->all();
    $employmentOptions = $options['employmentTypes']->pluck('name', 'id')->all();
    $locationOptions = array_combine($options['locations'], $options['locations']) ?: [];
@endphp

<form method="POST" action="{{ $isEdit ? route('admin.candidates.update', $candidate) : route('admin.candidates.store') }}" enctype="multipart/form-data">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-xl-8">
            <x-admin.card title="Account" subtitle="Login details for this candidate">
                <div class="row g-3">
                    <div class="col-md-6">
                        <x-admin.field label="Full name" name="name" :value="old('name', $candidate->user?->name)" required />
                    </div>
                    <div class="col-md-6">
                        <x-admin.field label="Email" name="email" type="email" :value="old('email', $candidate->user?->email)" required />
                    </div>
                    <div class="col-md-6">
                        <x-admin.field label="Phone" name="phone" :value="old('phone', $candidate->user?->phone)" />
                    </div>
                    <div class="col-md-6">
                        <x-admin.field label="Password" name="password" type="password" :help="$isEdit ? 'Leave blank to keep the current password.' : 'Optional; a random password is generated when blank.'" />
                    </div>
                    <div class="col-md-6">
                        <x-admin.field label="Account status" name="account_status" type="select" :options="$options['accountStatuses']" :value="old('account_status', $candidate->user?->account_status ?? 'active')" />
                    </div>
                    @if ($isEdit)
                        <div class="col-md-6">
                            <div class="small text-secondary pt-4">Business ID: <span class="fw-semibold">{{ $candidate->candidate_id }}</span></div>
                        </div>
                    @endif
                </div>
            </x-admin.card>

            <x-admin.card title="Personal details" subtitle="Identity and contact information">
                <div class="row g-3">
                    <div class="col-md-4">
                        <x-admin.field label="Date of birth" name="date_of_birth" type="date" :value="old('date_of_birth', $toDate($candidate->date_of_birth))" />
                    </div>
                    <div class="col-md-4">
                        <x-admin.field label="Gender" name="gender" type="select" :options="$options['genders']" :value="old('gender', $candidate->gender)" />
                    </div>
                    <div class="col-md-4">
                        <x-admin.field label="Location" name="location" placeholder="Dubai, UAE" :value="old('location', $candidate->location)" />
                    </div>
                    <div class="col-12">
                        <x-admin.field label="Address" name="address_line" :value="old('address_line', $candidate->address_line)" />
                    </div>
                    <div class="col-md-4">
                        <x-admin.field label="City" name="city" :value="old('city', $candidate->city)" />
                    </div>
                    <div class="col-md-4">
                        <x-admin.field label="Region / state" name="region" :value="old('region', $candidate->region)" />
                    </div>
                    <div class="col-md-4">
                        <x-admin.field label="Country" name="country" :value="old('country', $candidate->country)" />
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card title="Professional profile" subtitle="Headline, summary and compensation expectations">
                <div class="row g-3">
                    <div class="col-md-6">
                        <x-admin.field label="Professional category" name="professional_category_id" type="select" searchable :options="$categoryOptions" :value="old('professional_category_id', $candidate->professional_category_id)" />
                    </div>
                    <div class="col-md-6">
                        <x-admin.field label="Availability" name="availability" type="select" :options="$options['availability']" :value="old('availability', $candidate->availability?->value ?? $candidate->availability)" />
                    </div>
                    <div class="col-12">
                        <x-admin.field label="Headline" name="headline" :value="old('headline', $candidate->headline)" />
                    </div>
                    <div class="col-12">
                        <x-admin.field label="Professional summary" name="summary" type="textarea" :rows="5" :value="old('summary', $candidate->summary)" />
                    </div>
                    <div class="col-md-4">
                        <x-admin.field label="Expected salary" name="expected_salary" type="number" step="0.01" min="0" :value="old('expected_salary', $candidate->expected_salary)" />
                    </div>
                    <div class="col-md-4">
                        <x-admin.field label="Currency" name="salary_currency" type="select" :options="$options['currencies']" :value="old('salary_currency', $candidate->salary_currency ?: 'USD')" />
                    </div>
                    <div class="col-md-4">
                        <x-admin.field label="Salary period" name="salary_period" type="select" :options="$options['salaryPeriods']" :value="old('salary_period', $candidate->salary_period?->value ?? $candidate->salary_period ?? 'year')" />
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card title="Skills" subtitle="Add a known skill or type a new one">
                <div class="repeater" data-repeater="skills">
                    <div class="repeater-rows">
                        @foreach ($skills as $index => $skill)
                            <div class="row g-2 border rounded p-3 mb-2 repeater-row" data-index="{{ $index }}">
                                <div class="col-md-4">
                                    <label class="form-label small">Skill</label>
                                    <select class="form-select form-select-sm" name="skills[{{ $index }}][id]" data-searchable data-placeholder="Select skill">
                                        <option value="">New skill</option>
                                        @foreach ($skillOptions as $id => $name)
                                            <option value="{{ $id }}" @selected((int) ($skill['id'] ?? 0) === (int) $id)>{{ $name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small">Name (for new skill)</label>
                                    <input class="form-control form-control-sm" name="skills[{{ $index }}][name]" value="{{ old('skills.'.$index.'.name', $skill['name'] ?? '') }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small">Proficiency</label>
                                    <select class="form-select form-select-sm" name="skills[{{ $index }}][proficiency]">
                                        @foreach ($options['skillProficiency'] as $value => $label)
                                            <option value="{{ $value }}" @selected(($skill['proficiency'] ?? 'intermediate') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label small">Years</label>
                                    <input class="form-control form-control-sm" name="skills[{{ $index }}][years_experience]" type="number" min="0" max="60" value="{{ old('skills.'.$index.'.years_experience', $skill['years_experience'] ?? '') }}">
                                </div>
                                <div class="col-md-1 d-flex align-items-end">
                                    <button class="btn btn-sm btn-outline-danger w-100" type="button" data-repeater-remove aria-label="Remove skill">&times;</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <x-admin.button type="button" size="sm" variant="outline-primary" icon="bi-plus-lg" data-repeater-add>Add skill</x-admin.button>
                    <template data-repeater-template>
                        <div class="row g-2 border rounded p-3 mb-2 repeater-row">
                            <div class="col-md-4">
                                <label class="form-label small">Skill</label>
                                <select class="form-select form-select-sm" name="skills[__INDEX__][id]" data-searchable data-placeholder="Select skill">
                                    <option value="">New skill</option>
                                    @foreach ($skillOptions as $id => $name)
                                        <option value="{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small">Name (for new skill)</label>
                                <input class="form-control form-control-sm" name="skills[__INDEX__][name]">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small">Proficiency</label>
                                <select class="form-select form-select-sm" name="skills[__INDEX__][proficiency]">
                                    @foreach ($options['skillProficiency'] as $value => $label)
                                        <option value="{{ $value }}" @selected($value === 'intermediate')>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-1">
                                <label class="form-label small">Years</label>
                                <input class="form-control form-control-sm" name="skills[__INDEX__][years_experience]" type="number" min="0" max="60">
                            </div>
                            <div class="col-md-1 d-flex align-items-end">
                                <button class="btn btn-sm btn-outline-danger w-100" type="button" data-repeater-remove aria-label="Remove skill">&times;</button>
                            </div>
                        </div>
                    </template>
                </div>
            </x-admin.card>

            <x-admin.card title="Work experience" subtitle="Employment history">
                <div class="repeater" data-repeater="experiences">
                    <div class="repeater-rows">
                        @foreach ($experiences as $index => $experience)
                            <div class="row g-2 border rounded p-3 mb-2 repeater-row" data-index="{{ $index }}">
                                <div class="col-md-6">
                                    <label class="form-label small">Company</label>
                                    <input class="form-control form-control-sm" name="experiences[{{ $index }}][company_name]" value="{{ old('experiences.'.$index.'.company_name', $experience['company_name'] ?? '') }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small">Job title</label>
                                    <input class="form-control form-control-sm" name="experiences[{{ $index }}][job_title]" value="{{ old('experiences.'.$index.'.job_title', $experience['job_title'] ?? '') }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small">Employment type</label>
                                    <select class="form-select form-select-sm" name="experiences[{{ $index }}][employment_type_id]">
                                        <option value="">Not specified</option>
                                        @foreach ($employmentOptions as $id => $name)
                                            <option value="{{ $id }}" @selected((int) ($experience['employment_type_id'] ?? 0) === (int) $id)>{{ $name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small">Location</label>
                                    <input class="form-control form-control-sm" name="experiences[{{ $index }}][location]" value="{{ old('experiences.'.$index.'.location', $experience['location'] ?? '') }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">Start date</label>
                                    <input class="form-control form-control-sm" name="experiences[{{ $index }}][start_date]" type="date" value="{{ old('experiences.'.$index.'.start_date', $toDate($experience['start_date'] ?? null)) }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">End date</label>
                                    <input class="form-control form-control-sm" name="experiences[{{ $index }}][end_date]" type="date" value="{{ old('experiences.'.$index.'.end_date', $toDate($experience['end_date'] ?? null)) }}">
                                </div>
                                <div class="col-md-11">
                                    <label class="form-label small">Description</label>
                                    <textarea class="form-control form-control-sm" name="experiences[{{ $index }}][description]" rows="2">{{ old('experiences.'.$index.'.description', $experience['description'] ?? '') }}</textarea>
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label small">Current</label>
                                    <input type="hidden" name="experiences[{{ $index }}][is_current]" value="0">
                                    <input class="form-check-input mt-2" type="checkbox" name="experiences[{{ $index }}][is_current]" value="1" @checked(! empty($experience['is_current']))>
                                </div>
                                <div class="col-12 text-end">
                                    <button class="btn btn-sm btn-outline-danger" type="button" data-repeater-remove>Remove experience</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <x-admin.button type="button" size="sm" variant="outline-primary" icon="bi-plus-lg" data-repeater-add>Add experience</x-admin.button>
                    <template data-repeater-template>
                        <div class="row g-2 border rounded p-3 mb-2 repeater-row">
                            <div class="col-md-6"><label class="form-label small">Company</label><input class="form-control form-control-sm" name="experiences[__INDEX__][company_name]"></div>
                            <div class="col-md-6"><label class="form-label small">Job title</label><input class="form-control form-control-sm" name="experiences[__INDEX__][job_title]"></div>
                            <div class="col-md-4">
                                <label class="form-label small">Employment type</label>
                                <select class="form-select form-select-sm" name="experiences[__INDEX__][employment_type_id]">
                                    <option value="">Not specified</option>
                                    @foreach ($employmentOptions as $id => $name)
                                        <option value="{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4"><label class="form-label small">Location</label><input class="form-control form-control-sm" name="experiences[__INDEX__][location]"></div>
                            <div class="col-md-2"><label class="form-label small">Start date</label><input class="form-control form-control-sm" name="experiences[__INDEX__][start_date]" type="date"></div>
                            <div class="col-md-2"><label class="form-label small">End date</label><input class="form-control form-control-sm" name="experiences[__INDEX__][end_date]" type="date"></div>
                            <div class="col-md-11"><label class="form-label small">Description</label><textarea class="form-control form-control-sm" name="experiences[__INDEX__][description]" rows="2"></textarea></div>
                            <div class="col-md-1">
                                <label class="form-label small">Current</label>
                                <input type="hidden" name="experiences[__INDEX__][is_current]" value="0">
                                <input class="form-check-input mt-2" type="checkbox" name="experiences[__INDEX__][is_current]" value="1">
                            </div>
                            <div class="col-12 text-end"><button class="btn btn-sm btn-outline-danger" type="button" data-repeater-remove>Remove experience</button></div>
                        </div>
                    </template>
                </div>
            </x-admin.card>

            <x-admin.card title="Education" subtitle="Academic qualifications">
                <div class="repeater" data-repeater="educations">
                    <div class="repeater-rows">
                        @foreach ($educations as $index => $education)
                            <div class="row g-2 border rounded p-3 mb-2 repeater-row" data-index="{{ $index }}">
                                <div class="col-md-6"><label class="form-label small">Institution</label><input class="form-control form-control-sm" name="educations[{{ $index }}][institution]" value="{{ old('educations.'.$index.'.institution', $education['institution'] ?? '') }}"></div>
                                <div class="col-md-6"><label class="form-label small">Qualification</label><input class="form-control form-control-sm" name="educations[{{ $index }}][qualification]" value="{{ old('educations.'.$index.'.qualification', $education['qualification'] ?? '') }}"></div>
                                <div class="col-md-4"><label class="form-label small">Field of study</label><input class="form-control form-control-sm" name="educations[{{ $index }}][field_of_study]" value="{{ old('educations.'.$index.'.field_of_study', $education['field_of_study'] ?? '') }}"></div>
                                <div class="col-md-2"><label class="form-label small">Start date</label><input class="form-control form-control-sm" name="educations[{{ $index }}][start_date]" type="date" value="{{ old('educations.'.$index.'.start_date', $toDate($education['start_date'] ?? null)) }}"></div>
                                <div class="col-md-2"><label class="form-label small">End date</label><input class="form-control form-control-sm" name="educations[{{ $index }}][end_date]" type="date" value="{{ old('educations.'.$index.'.end_date', $toDate($education['end_date'] ?? null)) }}"></div>
                                <div class="col-md-2"><label class="form-label small">Grade</label><input class="form-control form-control-sm" name="educations[{{ $index }}][grade]" value="{{ old('educations.'.$index.'.grade', $education['grade'] ?? '') }}"></div>
                                <div class="col-md-10"><label class="form-label small">Description</label><textarea class="form-control form-control-sm" name="educations[{{ $index }}][description]" rows="2">{{ old('educations.'.$index.'.description', $education['description'] ?? '') }}</textarea></div>
                                <div class="col-md-1">
                                    <label class="form-label small">Current</label>
                                    <input type="hidden" name="educations[{{ $index }}][is_current]" value="0">
                                    <input class="form-check-input mt-2" type="checkbox" name="educations[{{ $index }}][is_current]" value="1" @checked(! empty($education['is_current']))>
                                </div>
                                <div class="col-md-1 d-flex align-items-end"><button class="btn btn-sm btn-outline-danger w-100" type="button" data-repeater-remove>&times;</button></div>
                            </div>
                        @endforeach
                    </div>
                    <x-admin.button type="button" size="sm" variant="outline-primary" icon="bi-plus-lg" data-repeater-add>Add education</x-admin.button>
                    <template data-repeater-template>
                        <div class="row g-2 border rounded p-3 mb-2 repeater-row">
                            <div class="col-md-6"><label class="form-label small">Institution</label><input class="form-control form-control-sm" name="educations[__INDEX__][institution]"></div>
                            <div class="col-md-6"><label class="form-label small">Qualification</label><input class="form-control form-control-sm" name="educations[__INDEX__][qualification]"></div>
                            <div class="col-md-4"><label class="form-label small">Field of study</label><input class="form-control form-control-sm" name="educations[__INDEX__][field_of_study]"></div>
                            <div class="col-md-2"><label class="form-label small">Start date</label><input class="form-control form-control-sm" name="educations[__INDEX__][start_date]" type="date"></div>
                            <div class="col-md-2"><label class="form-label small">End date</label><input class="form-control form-control-sm" name="educations[__INDEX__][end_date]" type="date"></div>
                            <div class="col-md-2"><label class="form-label small">Grade</label><input class="form-control form-control-sm" name="educations[__INDEX__][grade]"></div>
                            <div class="col-md-10"><label class="form-label small">Description</label><textarea class="form-control form-control-sm" name="educations[__INDEX__][description]" rows="2"></textarea></div>
                            <div class="col-md-1">
                                <label class="form-label small">Current</label>
                                <input type="hidden" name="educations[__INDEX__][is_current]" value="0">
                                <input class="form-check-input mt-2" type="checkbox" name="educations[__INDEX__][is_current]" value="1">
                            </div>
                            <div class="col-md-1 d-flex align-items-end"><button class="btn btn-sm btn-outline-danger w-100" type="button" data-repeater-remove>&times;</button></div>
                        </div>
                    </template>
                </div>
            </x-admin.card>

            <x-admin.card title="Certifications" subtitle="Licences and professional certifications">
                <div class="repeater" data-repeater="certifications">
                    <div class="repeater-rows">
                        @foreach ($certifications as $index => $certification)
                            <div class="row g-2 border rounded p-3 mb-2 repeater-row" data-index="{{ $index }}">
                                <div class="col-md-4"><label class="form-label small">Name</label><input class="form-control form-control-sm" name="certifications[{{ $index }}][name]" value="{{ old('certifications.'.$index.'.name', $certification['name'] ?? '') }}"></div>
                                <div class="col-md-4"><label class="form-label small">Issuing organisation</label><input class="form-control form-control-sm" name="certifications[{{ $index }}][issuing_organization]" value="{{ old('certifications.'.$index.'.issuing_organization', $certification['issuing_organization'] ?? '') }}"></div>
                                <div class="col-md-4"><label class="form-label small">Credential ID</label><input class="form-control form-control-sm" name="certifications[{{ $index }}][credential_id]" value="{{ old('certifications.'.$index.'.credential_id', $certification['credential_id'] ?? '') }}"></div>
                                <div class="col-md-3"><label class="form-label small">Issue date</label><input class="form-control form-control-sm" name="certifications[{{ $index }}][issue_date]" type="date" value="{{ old('certifications.'.$index.'.issue_date', $toDate($certification['issue_date'] ?? null)) }}"></div>
                                <div class="col-md-3"><label class="form-label small">Expiry date</label><input class="form-control form-control-sm" name="certifications[{{ $index }}][expiry_date]" type="date" value="{{ old('certifications.'.$index.'.expiry_date', $toDate($certification['expiry_date'] ?? null)) }}"></div>
                                <div class="col-md-5"><label class="form-label small">Credential URL</label><input class="form-control form-control-sm" name="certifications[{{ $index }}][credential_url]" value="{{ old('certifications.'.$index.'.credential_url', $certification['credential_url'] ?? '') }}"></div>
                                <div class="col-md-1 d-flex align-items-end"><button class="btn btn-sm btn-outline-danger w-100" type="button" data-repeater-remove>&times;</button></div>
                            </div>
                        @endforeach
                    </div>
                    <x-admin.button type="button" size="sm" variant="outline-primary" icon="bi-plus-lg" data-repeater-add>Add certification</x-admin.button>
                    <template data-repeater-template>
                        <div class="row g-2 border rounded p-3 mb-2 repeater-row">
                            <div class="col-md-4"><label class="form-label small">Name</label><input class="form-control form-control-sm" name="certifications[__INDEX__][name]"></div>
                            <div class="col-md-4"><label class="form-label small">Issuing organisation</label><input class="form-control form-control-sm" name="certifications[__INDEX__][issuing_organization]"></div>
                            <div class="col-md-4"><label class="form-label small">Credential ID</label><input class="form-control form-control-sm" name="certifications[__INDEX__][credential_id]"></div>
                            <div class="col-md-3"><label class="form-label small">Issue date</label><input class="form-control form-control-sm" name="certifications[__INDEX__][issue_date]" type="date"></div>
                            <div class="col-md-3"><label class="form-label small">Expiry date</label><input class="form-control form-control-sm" name="certifications[__INDEX__][expiry_date]" type="date"></div>
                            <div class="col-md-5"><label class="form-label small">Credential URL</label><input class="form-control form-control-sm" name="certifications[__INDEX__][credential_url]"></div>
                            <div class="col-md-1 d-flex align-items-end"><button class="btn btn-sm btn-outline-danger w-100" type="button" data-repeater-remove>&times;</button></div>
                        </div>
                    </template>
                </div>
            </x-admin.card>

            <x-admin.card title="Languages" subtitle="Spoken and written languages">
                <div class="repeater" data-repeater="languages">
                    <div class="repeater-rows">
                        @foreach ($languages as $index => $language)
                            <div class="row g-2 border rounded p-2 mb-2 repeater-row" data-index="{{ $index }}">
                                <div class="col-md-5"><input class="form-control form-control-sm" name="languages[{{ $index }}][language]" placeholder="Language" value="{{ old('languages.'.$index.'.language', $language['language'] ?? '') }}"></div>
                                <div class="col-md-6">
                                    <select class="form-select form-select-sm" name="languages[{{ $index }}][proficiency]">
                                        @foreach ($options['languageProficiency'] as $value => $label)
                                            <option value="{{ $value }}" @selected(($language['proficiency'] ?? 'professional') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-1"><button class="btn btn-sm btn-outline-danger w-100" type="button" data-repeater-remove>&times;</button></div>
                            </div>
                        @endforeach
                    </div>
                    <x-admin.button type="button" size="sm" variant="outline-primary" icon="bi-plus-lg" data-repeater-add>Add language</x-admin.button>
                    <template data-repeater-template>
                        <div class="row g-2 border rounded p-2 mb-2 repeater-row">
                            <div class="col-md-5"><input class="form-control form-control-sm" name="languages[__INDEX__][language]" placeholder="Language"></div>
                            <div class="col-md-6">
                                <select class="form-select form-select-sm" name="languages[__INDEX__][proficiency]">
                                    @foreach ($options['languageProficiency'] as $value => $label)
                                        <option value="{{ $value }}" @selected($value === 'professional')>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-1"><button class="btn btn-sm btn-outline-danger w-100" type="button" data-repeater-remove>&times;</button></div>
                        </div>
                    </template>
                </div>
            </x-admin.card>
        </div>

        <div class="col-xl-4">
            <x-admin.card title="Job preferences" subtitle="Preferred roles, locations and compensation">
                <x-admin.field label="Preferred category" name="preferences[job_category_id]" type="select" searchable :options="$categoryOptions" :value="old('preferences.job_category_id', $preferences['job_category_id'] ?? null)" />
                <x-admin.field label="Preferred employment type" name="preferences[employment_type_id]" type="select" searchable :options="$employmentOptions" :value="old('preferences.employment_type_id', $preferences['employment_type_id'] ?? null)" />
                <x-admin.field label="Preferred location" name="preferences[preferred_location]" :value="old('preferences.preferred_location', $preferences['preferred_location'] ?? null)" />
                <x-admin.field label="Preferred locations" name="preferences[preferred_locations][]" type="select" multiple searchable :options="$locationOptions" :value="old('preferences.preferred_locations', $preferences['preferred_locations'] ?? [])" help="Search and select multiple locations." />
                <x-admin.field label="Preferred categories" name="preferences[preferred_job_category_ids][]" type="select" multiple searchable :options="$categoryOptions" :value="old('preferences.preferred_job_category_ids', $preferences['preferred_job_category_ids'] ?? [])" />
                <x-admin.field label="Preferred employment types" name="preferences[preferred_employment_type_ids][]" type="select" multiple searchable :options="$employmentOptions" :value="old('preferences.preferred_employment_type_ids', $preferences['preferred_employment_type_ids'] ?? [])" />
                <x-admin.field label="Minimum salary" name="preferences[minimum_salary]" type="number" step="0.01" min="0" :value="old('preferences.minimum_salary', $preferences['minimum_salary'] ?? null)" />
                <x-admin.field label="Salary currency" name="preferences[salary_currency]" type="select" :options="$options['currencies']" :value="old('preferences.salary_currency', $preferences['salary_currency'] ?? 'USD')" />
                <x-admin.field label="Salary period" name="preferences[salary_period]" type="select" :options="$options['salaryPeriods']" :value="old('preferences.salary_period', $preferences['salary_period'] ?? 'year')" />
                <x-admin.field label="Availability" name="preferences[availability]" type="select" :options="$options['availability']" :value="old('preferences.availability', $preferences['availability'] ?? null)" />
                <input type="hidden" name="preferences[is_open_to_relocate]" value="0">
                <x-admin.field label="Open to relocation" name="preferences[is_open_to_relocate]" type="checkbox" placeholder="Open to relocation" :value="old('preferences.is_open_to_relocate', $preferences['is_open_to_relocate'] ?? false)" />
            </x-admin.card>

            <x-admin.card title="Notifications" subtitle="Candidate notification preferences">
                <input type="hidden" name="notifications[application_updates]" value="0">
                <x-admin.field label="Application updates" name="notifications[application_updates]" type="checkbox" placeholder="Application updates" :value="old('notifications.application_updates', $notifications['application_updates'] ?? true)" />
                <input type="hidden" name="notifications[interview_updates]" value="0">
                <x-admin.field label="Interview updates" name="notifications[interview_updates]" type="checkbox" placeholder="Interview updates" :value="old('notifications.interview_updates', $notifications['interview_updates'] ?? true)" />
                <input type="hidden" name="notifications[job_alerts]" value="0">
                <x-admin.field label="Job alerts" name="notifications[job_alerts]" type="checkbox" placeholder="Job alerts" :value="old('notifications.job_alerts', $notifications['job_alerts'] ?? true)" />
                <input type="hidden" name="notifications[marketing]" value="0">
                <x-admin.field label="Marketing messages" name="notifications[marketing]" type="checkbox" placeholder="Marketing messages" :value="old('notifications.marketing', $notifications['marketing'] ?? false)" />
            </x-admin.card>

            <x-admin.card title="Save candidate">
                <div class="d-grid gap-2">
                    <x-admin.button type="submit" icon="bi-check-lg">{{ $isEdit ? 'Save changes' : 'Create candidate' }}</x-admin.button>
                    <x-admin.button :href="route('admin.candidates.index')" variant="outline-secondary">Cancel</x-admin.button>
                </div>
            </x-admin.card>
        </div>
    </div>
</form>

@push('scripts')
    <script>
        document.querySelectorAll('[data-repeater]').forEach(function (root) {
            const rows = root.querySelector('.repeater-rows');
            const template = root.querySelector('[data-repeater-template]');
            const add = root.querySelector('[data-repeater-add]');

            if (!rows || !template || !add) return;

            add.addEventListener('click', function () {
                const indexes = Array.from(rows.querySelectorAll('.repeater-row'))
                    .map(function (row) { return Number(row.dataset.index || 0); });
                const next = indexes.length ? Math.max.apply(null, indexes) + 1 : 0;
                const wrapper = document.createElement('div');
                wrapper.innerHTML = template.innerHTML.replaceAll('__INDEX__', String(next));
                const row = wrapper.firstElementChild;
                if (row) {
                    row.dataset.index = String(next);
                    rows.appendChild(row);
                }
            });

            rows.addEventListener('click', function (event) {
                const button = event.target.closest('[data-repeater-remove]');
                if (button) {
                    const row = button.closest('.repeater-row');
                    if (row) row.remove();
                }
            });
        });
    </script>
@endpush
