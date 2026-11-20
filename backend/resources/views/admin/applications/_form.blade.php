@php
    $isEdit = ($mode ?? 'create') === 'edit';
    $candidateOptions = collect($candidates)->mapWithKeys(fn (array $candidate) => [
        $candidate['id'] => trim(
            ($candidate['candidate_id'] ?? 'Candidate').' - '.($candidate['name'] ?? 'Unknown candidate').
            (! empty($candidate['email']) ? ' ('.$candidate['email'].')' : '')
        ),
    ])->all();
    $jobOptions = collect($jobs)->mapWithKeys(fn (array $job) => [
        $job['id'] => trim(
            ($job['job_id'] ?? 'Job').' - '.($job['title'] ?? 'Untitled job').
            (! empty($job['company']) ? ' ('.$job['company'].')' : '')
        ),
    ])->all();
    $statusOptions = collect($statuses)->mapWithKeys(
        fn ($status) => [$status->value => $status->label()]
    )->all();
    $selectedStatus = old('status', $application->status?->value ?? $application->status ?? 'applied');
    $selectedSource = old('source', $source ?? null);
    $additionalText = old('additional_information', $additionalInformation ?? $application->additional_information);
@endphp

<form method="POST" action="{{ $isEdit ? route('admin.applications.update', $application) : route('admin.applications.store') }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-xl-8">
            <x-admin.card title="Application details" subtitle="Link this application to a candidate and job">
                <div class="row g-3">
                    <div class="col-12">
                        <x-admin.field label="Candidate" name="candidate_id" type="select" searchable :options="$candidateOptions" :value="old('candidate_id', $application->candidate_id)" required />
                    </div>
                    <div class="col-12">
                        <x-admin.field label="Job" name="job_id" type="select" searchable :options="$jobOptions" :value="old('job_id', $application->job_id)" required />
                    </div>
                    <div class="col-md-6">
                        <x-admin.field label="Status" name="status" type="select" :options="$statusOptions" :value="$selectedStatus" required />
                    </div>
                    <div class="col-md-6">
                        <x-admin.field label="Source" name="source" type="select" :options="$sources" :value="$selectedSource" help="Stored with the additional information on the application." />
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card title="Cover letter" subtitle="Candidate submission">
                <x-admin.field label="Cover letter" name="cover_letter" type="textarea" :rows="10" :value="old('cover_letter', $application->cover_letter)" />
            </x-admin.card>

            <x-admin.card title="Additional information" subtitle="Notes supplied with the application">
                <x-admin.field label="Additional information" name="additional_information" type="textarea" :rows="6" :value="$additionalText" />
            </x-admin.card>
        </div>

        <div class="col-xl-4">
            @if ($isEdit)
                <x-admin.card title="Current application" subtitle="Read-only identifiers">
                    <dl class="row small mb-0">
                        <dt class="col-6 text-secondary fw-medium">Application ID</dt>
                        <dd class="col-6">{{ $application->application_id }}</dd>
                        <dt class="col-6 text-secondary fw-medium">Applied at</dt>
                        <dd class="col-6">{{ $application->created_at?->format('M j, Y g:i A') ?? 'Not set' }}</dd>
                        <dt class="col-6 text-secondary fw-medium">Status updated</dt>
                        <dd class="col-6">{{ $application->status_updated_at?->format('M j, Y g:i A') ?? 'Not set' }}</dd>
                        <dt class="col-6 text-secondary fw-medium">CV snapshot</dt>
                        <dd class="col-6">
                            @if ($application->cv_snapshot_path)
                                <a href="{{ route('admin.applications.cv', $application) }}">Download</a>
                            @else
                                Not available
                            @endif
                        </dd>
                    </dl>
                </x-admin.card>
            @endif

            <x-admin.card title="Save application">
                <div class="d-grid gap-2">
                    <x-admin.button type="submit" icon="bi-check-lg">{{ $isEdit ? 'Save changes' : 'Create application' }}</x-admin.button>
                    @if ($isEdit)
                        <x-admin.button :href="route('admin.applications.show', $application)" variant="outline-secondary">Cancel</x-admin.button>
                    @else
                        <x-admin.button :href="route('admin.applications.index')" variant="outline-secondary">Cancel</x-admin.button>
                    @endif
                </div>
            </x-admin.card>
        </div>
    </div>
</form>
