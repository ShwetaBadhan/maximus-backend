@extends('admin.layouts.master')

@section('title', $candidate->user?->name ?? 'Candidate')
@section('heading', $candidate->user?->name ?? 'Candidate')
@section('subheading', $candidate->candidate_id.' · '.($candidate->headline ?: 'Candidate profile'))

@section('content')
    <x-admin.alert type="success" :message="session('success')" />

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            @if ($candidate->avatarUrl())
                <img alt="" class="rounded-circle border object-fit-cover" height="72" src="{{ $candidate->avatarUrl() }}" width="72">
            @else
                <span class="badge text-bg-light border rounded-circle p-3 fs-5">{{ mb_substr($candidate->user?->name ?? '?', 0, 2) }}</span>
            @endif
            <div>
                <div class="fs-5 fw-semibold">{{ $candidate->user?->name ?? 'Unknown candidate' }}</div>
                <div class="small text-secondary">{{ $candidate->user?->email }} @if ($candidate->user?->phone) &middot; {{ $candidate->user->phone }} @endif</div>
                <div class="small text-secondary">{{ $candidate->candidate_id }} @if ($candidate->professionalCategory) &middot; {{ $candidate->professionalCategory->name }} @endif</div>
                <div class="mt-2 d-flex flex-wrap gap-2">
                    @if ($candidate->archived_at)
                        <x-admin.badge status="archived" />
                    @elseif ($candidate->user?->isSuspended())
                        <x-admin.badge value="Suspended" tone="danger" />
                    @else
                        <x-admin.badge status="active" />
                    @endif
                    @if ($candidate->hasCv())
                        <x-admin.badge value="CV uploaded" tone="success" />
                    @else
                        <x-admin.badge value="No CV" tone="secondary" />
                    @endif
                    <x-admin.badge :value="number_format((float) $candidate->profile_completion, 0).'% complete'" tone="primary" />
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <x-admin.button :href="route('admin.candidates.index')" variant="outline-secondary" icon="bi-arrow-left">Back to candidates</x-admin.button>
            @canany(['candidates.edit', 'candidates.manage'])
                <x-admin.button :href="route('admin.candidates.edit', $candidate)" variant="outline-primary" icon="bi-pencil">Edit profile</x-admin.button>
                @if ($candidate->archived_at)
                    <x-admin.button type="submit" form="candidate-restore-form" variant="outline-success" icon="bi-arrow-counterclockwise">Restore</x-admin.button>
                @else
                    <x-admin.button type="submit" form="candidate-archive-form" variant="outline-warning" icon="bi-archive">Archive</x-admin.button>
                @endif
            @endcanany
            @if ($candidate->hasCv())
                <x-admin.button :href="route('admin.candidates.cv', $candidate)" variant="outline-secondary" icon="bi-download">Download CV</x-admin.button>
            @endif
            @canany(['candidates.delete', 'candidates.manage'])
                <x-admin.button type="submit" form="candidate-delete-form" variant="outline-danger" icon="bi-trash" confirm="Delete this candidate permanently?">Delete</x-admin.button>
            @endcanany
        </div>
    </div>

    @canany(['candidates.edit', 'candidates.manage'])
        <form class="d-none" id="candidate-archive-form" method="POST" action="{{ route('admin.candidates.archive', $candidate) }}">@csrf</form>
        <form class="d-none" id="candidate-restore-form" method="POST" action="{{ route('admin.candidates.restore', $candidate) }}">@csrf</form>
        <form class="d-none" id="candidate-delete-form" method="POST" action="{{ route('admin.candidates.destroy', $candidate) }}">@csrf @method('DELETE')</form>
    @endcanany

    <div class="row g-3">
        <div class="col-xl-8">
            <x-admin.card title="Professional summary">
                @if ($candidate->summary)
                    <p class="mb-0" style="white-space: pre-wrap">{{ $candidate->summary }}</p>
                @else
                    <x-admin.empty message="No professional summary provided." icon="bi-text-paragraph" />
                @endif
            </x-admin.card>

            <x-admin.card title="Work experience" :subtitle="$candidate->experiences->count().' records'">
                @forelse ($candidate->experiences->sortByDesc('start_date') as $experience)
                    <div class="border-bottom pb-3 mb-3 {{ $loop->last ? 'border-0 pb-0 mb-0' : '' }}">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <div>
                                <div class="fw-semibold">{{ $experience->job_title }}</div>
                                <div class="small text-secondary">{{ $experience->company_name }} @if ($experience->location) &middot; {{ $experience->location }} @endif</div>
                            </div>
                            <div class="small text-secondary text-end">
                                {{ \App\Support\JobView::date($experience->start_date) ?: 'Not set' }} -
                                {{ $experience->is_current ? 'Present' : (\App\Support\JobView::date($experience->end_date) ?: 'Not set') }}
                            </div>
                        </div>
                        @if ($experience->employmentType)
                            <div class="small text-secondary mt-1">{{ $experience->employmentType->name }}</div>
                        @endif
                        @if ($experience->description)
                            <p class="small mb-0 mt-2" style="white-space: pre-wrap">{{ $experience->description }}</p>
                        @endif
                    </div>
                @empty
                    <x-admin.empty message="No work experience recorded." icon="bi-briefcase" />
                @endforelse
            </x-admin.card>

            <x-admin.card title="Education" :subtitle="$candidate->educations->count().' records'">
                @forelse ($candidate->educations->sortByDesc('start_date') as $education)
                    <div class="border-bottom pb-3 mb-3 {{ $loop->last ? 'border-0 pb-0 mb-0' : '' }}">
                        <div class="fw-semibold">{{ $education->qualification }}</div>
                        <div class="small text-secondary">{{ $education->institution }} @if ($education->field_of_study) &middot; {{ $education->field_of_study }} @endif</div>
                        <div class="small text-secondary">
                            {{ \App\Support\JobView::date($education->start_date) ?: 'Not set' }} -
                            {{ $education->is_current ? 'Present' : (\App\Support\JobView::date($education->end_date) ?: 'Not set') }}
                            @if ($education->grade) &middot; {{ $education->grade }} @endif
                        </div>
                        @if ($education->description)
                            <p class="small mb-0 mt-2" style="white-space: pre-wrap">{{ $education->description }}</p>
                        @endif
                    </div>
                @empty
                    <x-admin.empty message="No education records." icon="bi-mortarboard" />
                @endforelse
            </x-admin.card>

            <div class="row g-3">
                <div class="col-md-6">
                    <x-admin.card title="Skills">
                        @forelse ($candidate->skills as $skill)
                            <span class="badge text-bg-light border mb-1">
                                {{ $skill->name }}@if ($skill->pivot?->proficiency) ({{ $skill->pivot->proficiency }})@endif
                            </span>
                        @empty
                            <x-admin.empty message="No skills listed." icon="bi-patch-check" />
                        @endforelse
                    </x-admin.card>
                </div>
                <div class="col-md-6">
                    <x-admin.card title="Languages">
                        @forelse ($candidate->languages as $language)
                            <span class="badge text-bg-light border mb-1">{{ $language->language }} ({{ $language->proficiency?->value ?? $language->proficiency }})</span>
                        @empty
                            <x-admin.empty message="No languages listed." icon="bi-chat-left-text" />
                        @endforelse
                    </x-admin.card>
                </div>
            </div>

            <x-admin.card title="Certifications" :subtitle="$candidate->certifications->count().' records'">
                @forelse ($candidate->certifications as $certification)
                    <div class="border-bottom pb-2 mb-2 {{ $loop->last ? 'border-0 pb-0 mb-0' : '' }}">
                        <div class="fw-semibold">{{ $certification->name }}</div>
                        <div class="small text-secondary">
                            {{ $certification->issuing_organization ?: 'No issuer' }}
                            @if ($certification->issue_date) &middot; {{ \App\Support\JobView::date($certification->issue_date) }} @endif
                            @if ($certification->expiry_date) &middot; Expires {{ \App\Support\JobView::date($certification->expiry_date) }} @endif
                        </div>
                        @if ($certification->credential_id)
                            <div class="small text-secondary">Credential: {{ $certification->credential_id }}</div>
                        @endif
                    </div>
                @empty
                    <x-admin.empty message="No certifications listed." icon="bi-award" />
                @endforelse
            </x-admin.card>

            <x-admin.card title="Applications" :subtitle="$candidate->applications->count().' applications'">
                <x-admin.table :headers="['Application', 'Job', 'Company', 'Status', 'Applied', 'Actions']">
                    @forelse ($candidate->applications->sortByDesc('created_at') as $application)
                        <tr>
                            <td>
                                <a class="fw-semibold text-decoration-none" href="{{ route('admin.applications.show', $application) }}">{{ $application->application_id }}</a>
                            </td>
                            <td>{{ $application->job?->title ?? 'Deleted job' }}</td>
                            <td>{{ $application->job?->company?->name ?? '—' }}</td>
                            <td><x-admin.badge :status="$application->status?->value" /></td>
                            <td class="small text-secondary">{{ $application->created_at?->format('M j, Y') }}</td>
                            <td>
                                <x-admin.button :href="route('admin.applications.show', $application)" variant="outline-secondary" size="sm">View</x-admin.button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-admin.empty message="This candidate has not applied for any jobs." icon="bi-file-earmark-text" />
                            </td>
                        </tr>
                    @endforelse
                </x-admin.table>
            </x-admin.card>

            <x-admin.card title="Internal notes" :subtitle="$candidate->notes->count().' notes'">
                @canany(['candidates.notes', 'candidates.manage'])
                    <form class="mb-4" method="POST" action="{{ route('admin.candidates.notes.store', $candidate) }}">
                        @csrf
                        <label class="form-label" for="candidate-note">Add a note</label>
                        <textarea class="form-control mb-2 @error('note') is-invalid @enderror" id="candidate-note" name="note" rows="3" maxlength="5000" required>{{ old('note') }}</textarea>
                        @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <x-admin.button type="submit" size="sm" icon="bi-plus-lg">Add note</x-admin.button>
                    </form>
                @endcanany

                @forelse ($candidate->notes->sortByDesc('created_at') as $note)
                    <div class="border-bottom pb-3 mb-3 {{ $loop->last ? 'border-0 pb-0 mb-0' : '' }}">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                            <div class="small text-secondary">{{ $note->admin?->name ?? 'System' }} &middot; {{ $note->created_at?->format('M j, Y g:i A') }}</div>
                            @canany(['candidates.notes', 'candidates.manage'])
                                <form method="POST" action="{{ route('admin.candidates.notes.destroy', [$candidate, $note]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-admin.button type="submit" variant="link" size="sm" class="text-danger p-0" confirm="Delete this note?">Delete</x-admin.button>
                                </form>
                            @endcanany
                        </div>
                        <p class="mb-0" style="white-space: pre-wrap">{{ $note->note }}</p>
                    </div>
                @empty
                    <x-admin.empty message="No notes yet." icon="bi-sticky" />
                @endforelse
            </x-admin.card>
        </div>

        <div class="col-xl-4">
            <x-admin.card title="Profile" subtitle="Completion and account state">
                <div class="d-flex justify-content-between small mb-1">
                    <span>Completion</span>
                    <span class="fw-semibold">{{ number_format((float) $candidate->profile_completion, 0) }}%</span>
                </div>
                <div class="progress mb-3" style="height: 8px;">
                    <div class="progress-bar" style="width: {{ (float) $candidate->profile_completion }}%"></div>
                </div>
                <dl class="row small mb-0">
                    <dt class="col-5 text-secondary fw-medium">Business ID</dt>
                    <dd class="col-7">{{ $candidate->candidate_id }}</dd>
                    <dt class="col-5 text-secondary fw-medium">Category</dt>
                    <dd class="col-7">{{ $candidate->professionalCategory?->name ?: 'Not set' }}</dd>
                    <dt class="col-5 text-secondary fw-medium">Location</dt>
                    <dd class="col-7">{{ $candidate->location ?: 'Not set' }}</dd>
                    <dt class="col-5 text-secondary fw-medium">Availability</dt>
                    <dd class="col-7">{{ $candidate->availability?->label() ?? 'Not set' }}</dd>
                    <dt class="col-5 text-secondary fw-medium">Expected salary</dt>
                    <dd class="col-7">
                        @if ($candidate->expected_salary !== null)
                            {{ number_format((float) $candidate->expected_salary, 2) }} {{ $candidate->salary_currency }}
                            @if ($candidate->salary_period) / {{ $candidate->salary_period->value }} @endif
                        @else
                            Not set
                        @endif
                    </dd>
                    <dt class="col-5 text-secondary fw-medium">Total experience</dt>
                    <dd class="col-7">{{ $candidate->totalExperienceYears() }} years</dd>
                </dl>
            </x-admin.card>

            <x-admin.card title="CV" subtitle="Upload or download the candidate CV">
                @if ($candidate->hasCv())
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-file-earmark-text fs-4 text-primary"></i>
                        <div class="small">
                            <div class="fw-semibold">{{ $candidate->cv_original_name ?: 'Candidate CV' }}</div>
                            <div class="text-secondary">
                                @if ($candidate->cv_size) {{ number_format($candidate->cv_size / 1024, 1) }} KB @endif
                                @if ($candidate->cv_uploaded_at) &middot; {{ $candidate->cv_uploaded_at->format('M j, Y') }} @endif
                            </div>
                        </div>
                    </div>
                    <x-admin.button :href="route('admin.candidates.cv', $candidate)" variant="outline-secondary" size="sm" icon="bi-download" class="w-100">Download CV</x-admin.button>
                @else
                    <x-admin.empty message="No CV uploaded." icon="bi-file-earmark" />
                @endif

                @canany(['candidates.edit', 'candidates.manage'])
                    <form class="mt-3" method="POST" action="{{ route('admin.candidates.cv.upload', $candidate) }}" enctype="multipart/form-data">
                        @csrf
                        <x-admin.field label="Replace CV" name="cv" type="file" :accept="implode(',', array_map(fn ($mime) => '.'.$mime, config('maximus.cv.mimes', [])))" required />
                        <x-admin.button type="submit" size="sm" variant="outline-primary" icon="bi-upload">Upload CV</x-admin.button>
                    </form>
                @endcanany
            </x-admin.card>

            <x-admin.card title="Avatar" subtitle="Profile photo">
                @if ($candidate->avatarUrl())
                    <img alt="" class="img-thumbnail mb-3" src="{{ $candidate->avatarUrl() }}" style="max-height: 160px;">
                @endif
                @canany(['candidates.edit', 'candidates.manage'])
                    <form method="POST" action="{{ route('admin.candidates.avatar.upload', $candidate) }}" enctype="multipart/form-data">
                        @csrf
                        <x-admin.field label="Profile image" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" required />
                        <x-admin.button type="submit" size="sm" variant="outline-primary" icon="bi-upload">Upload avatar</x-admin.button>
                    </form>
                @endcanany
            </x-admin.card>

            <x-admin.card title="Job preferences">
                @if ($candidate->jobPreferences)
                    <dl class="row small mb-0">
                        <dt class="col-6 text-secondary fw-medium">Preferred location</dt>
                        <dd class="col-6">{{ $candidate->jobPreferences->preferred_location ?: 'Not set' }}</dd>
                        <dt class="col-6 text-secondary fw-medium">Minimum salary</dt>
                        <dd class="col-6">
                            @if ($candidate->jobPreferences->minimum_salary !== null)
                                {{ number_format((float) $candidate->jobPreferences->minimum_salary, 2) }} {{ $candidate->jobPreferences->salary_currency }}
                            @else
                                Not set
                            @endif
                        </dd>
                        <dt class="col-6 text-secondary fw-medium">Open to relocate</dt>
                        <dd class="col-6">{{ $candidate->jobPreferences->is_open_to_relocate ? 'Yes' : 'No' }}</dd>
                        <dt class="col-6 text-secondary fw-medium">Availability</dt>
                        <dd class="col-6">{{ $candidate->jobPreferences->availability?->label() ?? 'Not set' }}</dd>
                        <dt class="col-6 text-secondary fw-medium">Categories</dt>
                        <dd class="col-6">{{ implode(', ', $candidate->jobPreferences->preferred_job_category_ids ?? []) ?: 'Any' }}</dd>
                    </dl>
                @else
                    <x-admin.empty message="No job preferences recorded." icon="bi-sliders" />
                @endif
            </x-admin.card>

            <x-admin.card title="Notifications">
                @if ($candidate->notificationSetting)
                    <dl class="row small mb-0">
                        <dt class="col-7 text-secondary fw-medium">Application updates</dt>
                        <dd class="col-5">{{ $candidate->notificationSetting->application_updates ? 'On' : 'Off' }}</dd>
                        <dt class="col-7 text-secondary fw-medium">Interview updates</dt>
                        <dd class="col-5">{{ $candidate->notificationSetting->interview_updates ? 'On' : 'Off' }}</dd>
                        <dt class="col-7 text-secondary fw-medium">Job alerts</dt>
                        <dd class="col-5">{{ $candidate->notificationSetting->job_alerts ? 'On' : 'Off' }}</dd>
                        <dt class="col-7 text-secondary fw-medium">Marketing</dt>
                        <dd class="col-5">{{ $candidate->notificationSetting->marketing ? 'On' : 'Off' }}</dd>
                    </dl>
                @else
                    <x-admin.empty message="No notification preferences recorded." icon="bi-bell" />
                @endif
            </x-admin.card>
        </div>
    </div>
@endsection
