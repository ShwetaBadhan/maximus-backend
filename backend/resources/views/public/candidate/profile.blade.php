@extends('layouts.public')

@section('title', 'My profile | '.config('app.name'))

@section('content')
    <div class="bg-brand-soft py-5 min-vh-100">
        <div class="container py-3">
            <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-4">
                <div>
                    <h1 class="h2 fw-bold mb-1">My profile</h1>
                    <p class="text-secondary mb-0">Keep your details and CV up to date so employers can find you.</p>
                </div>
                <div class="d-flex align-items-start gap-2">
                    <a class="btn btn-outline-secondary" href="{{ route('dashboard') }}">Dashboard</a>
                    <a class="btn btn-outline-secondary" href="{{ route('applications.index') }}">My applications</a>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white fw-semibold">Personal details</div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label required" for="name">Full name</label>
                                        <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $candidate->user->name) }}" required>
                                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="email">Email address</label>
                                        <input class="form-control" id="email" value="{{ $candidate->user->email }}" disabled>
                                        <div class="form-text">Contact support to change your email address.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="phone">Mobile number</label>
                                        <input class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone', $candidate->user->phone) }}" placeholder="+971500000000">
                                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="professional_category_id">Professional category</label>
                                        <select class="form-select @error('professional_category_id') is-invalid @enderror" id="professional_category_id" name="professional_category_id">
                                            <option value="">Select a category</option>
                                            @foreach ($categories as $category)
                                                <option value="{{ $category->id }}" @selected((string) old('professional_category_id', $candidate->professional_category_id) === (string) $category->id)>{{ $category->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('professional_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="headline">Professional headline</label>
                                        <input class="form-control @error('headline') is-invalid @enderror" id="headline" name="headline" value="{{ old('headline', $candidate->headline) }}" placeholder="e.g. Senior Laravel Developer" maxlength="160">
                                        @error('headline')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="summary">Professional summary</label>
                                        <textarea class="form-control @error('summary') is-invalid @enderror" id="summary" name="summary" rows="5" maxlength="5000">{{ old('summary', $candidate->summary) }}</textarea>
                                        @error('summary')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label" for="location">Current location</label>
                                        <input class="form-control @error('location') is-invalid @enderror" id="location" name="location" value="{{ old('location', $candidate->location) }}" placeholder="City, Country">
                                        @error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="availability">Availability</label>
                                        <select class="form-select @error('availability') is-invalid @enderror" id="availability" name="availability">
                                            <option value="">Not specified</option>
                                            @foreach ($availabilityOptions as $option)
                                                <option value="{{ $option->value }}" @selected(old('availability', $candidate->availability?->value) === $option->value)>{{ $option->label() }}</option>
                                            @endforeach
                                        </select>
                                        @error('availability')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="expected_salary">Expected salary</label>
                                        <input class="form-control @error('expected_salary') is-invalid @enderror" id="expected_salary" name="expected_salary" type="number" min="0" step="0.01" value="{{ old('expected_salary', $candidate->expected_salary) }}">
                                        @error('expected_salary')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="salary_currency">Currency</label>
                                        <input class="form-control text-uppercase @error('salary_currency') is-invalid @enderror" id="salary_currency" name="salary_currency" value="{{ old('salary_currency', $candidate->salary_currency ?? 'USD') }}" maxlength="3" placeholder="USD">
                                        @error('salary_currency')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="salary_period">Salary period</label>
                                        <select class="form-select @error('salary_period') is-invalid @enderror" id="salary_period" name="salary_period">
                                            <option value="">Not specified</option>
                                            @foreach ($salaryPeriods as $period)
                                                <option value="{{ $period->value }}" @selected(old('salary_period', $candidate->salary_period?->value) === $period->value)>{{ $period->label() }}</option>
                                            @endforeach
                                        </select>
                                        @error('salary_period')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm mt-4">
                            <div class="card-header bg-white fw-semibold">CV / Resume</div>
                            <div class="card-body">
                                @if ($candidate->hasCv())
                                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 p-3 rounded bg-light mb-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <i class="bi bi-file-earmark-text fs-3 text-primary-brand"></i>
                                            <div>
                                                <div class="fw-semibold">{{ $candidate->cv_original_name ?: 'Current CV' }}</div>
                                                <div class="small text-secondary">
                                                    Uploaded {{ \App\Support\JobView::date($candidate->cv_uploaded_at) ?? 'recently' }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <a class="btn btn-outline-secondary btn-sm" href="{{ route('profile.cv') }}">Download</a>
                                        </div>
                                    </div>
                                @else
                                    <div class="alert alert-warning">Upload a CV before applying for jobs.</div>
                                @endif

                                <label class="form-label" for="cv">{{ $candidate->hasCv() ? 'Replace CV' : 'Upload CV' }}</label>
                                <input class="form-control @error('cv') is-invalid @enderror" accept=".pdf,.doc,.docx" id="cv" name="cv" type="file">
                                <div class="form-text">
                                    {{ strtoupper(implode(', ', config('maximus.cv.mimes'))) }} up to {{ config('maximus.cv.max_size_mb') }} MB.
                                </div>
                                @error('cv')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <button class="btn btn-primary px-4" type="submit">Save changes</button>
                            <a class="btn btn-outline-secondary" href="{{ route('dashboard') }}">Cancel</a>
                        </div>
                    </form>

                    @if ($candidate->hasCv())
                        <form class="mt-3" method="POST" action="{{ route('profile.cv.destroy') }}" onsubmit="return confirm('Remove your current CV?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-link text-danger p-0" type="submit">Remove current CV</button>
                        </form>
                    @endif
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <h2 class="h6 text-uppercase text-secondary fw-semibold mb-3">Profile completion</h2>
                            <div class="d-flex justify-content-between small mb-1">
                                <span>Overall</span>
                                <span class="fw-semibold">{{ number_format((float) $candidate->profile_completion, 0) }}%</span>
                            </div>
                            <div class="progress mb-3" role="progressbar" aria-label="Profile completion" aria-valuenow="{{ (int) $candidate->profile_completion }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: {{ (float) $candidate->profile_completion }}%"></div>
                            </div>
                            <p class="small text-secondary mb-0">
                                Add your work experience, education and skills through your profile to improve your completion score.
                            </p>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm mt-3">
                        <div class="card-body p-4">
                            <h2 class="h6 text-uppercase text-secondary fw-semibold mb-3">Application checklist</h2>
                            <ul class="list-unstyled d-grid gap-2 mb-0 small">
                                <li class="d-flex gap-2">
                                    <i class="bi {{ $candidate->hasCv() ? 'bi-check-circle-fill text-success' : 'bi-circle text-secondary' }}"></i>
                                    <span>CV uploaded</span>
                                </li>
                                <li class="d-flex gap-2">
                                    <i class="bi {{ filled($candidate->headline) ? 'bi-check-circle-fill text-success' : 'bi-circle text-secondary' }}"></i>
                                    <span>Professional headline added</span>
                                </li>
                                <li class="d-flex gap-2">
                                    <i class="bi {{ filled($candidate->summary) ? 'bi-check-circle-fill text-success' : 'bi-circle text-secondary' }}"></i>
                                    <span>Professional summary added</span>
                                </li>
                                <li class="d-flex gap-2">
                                    <i class="bi {{ filled($candidate->location) ? 'bi-check-circle-fill text-success' : 'bi-circle text-secondary' }}"></i>
                                    <span>Location added</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
