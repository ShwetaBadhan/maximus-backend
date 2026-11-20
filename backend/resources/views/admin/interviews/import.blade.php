@extends('admin.layouts.master')

@section('title', 'Import Interviews')
@section('heading', 'Interview CSV Import')
@section('subheading', 'Upload, validate, correct and commit interview schedules in bulk')

@php
    $step = (int) ($step ?? 1);
    $token = $token ?? null;
    $rows = $rows ?? [];
    $summary = $summary ?? null;
    $result = $result ?? null;
    $editable = [
        'candidate_id' => 'Candidate ID',
        'candidate_email' => 'Candidate Email',
        'job_id' => 'Job ID',
        'interview_date' => 'Interview Date',
        'interview_time' => 'Interview Time',
        'interview_type' => 'Interview Type',
        'interviewer_name' => 'Interviewer Name',
        'interviewer_email' => 'Interviewer Email',
        'meeting_link' => 'Meeting Link',
        'interview_location' => 'Interview Location',
        'interview_notes' => 'Interview Notes',
    ];
@endphp

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <x-admin.button :href="route('admin.interviews.index')" variant="outline-secondary" icon="bi-arrow-left">Back to interviews</x-admin.button>
        <x-admin.button :href="route('admin.interviews.import.template')" variant="outline-primary" icon="bi-download">Download CSV template</x-admin.button>
    </div>

    <div class="mb-4">
        <div class="d-flex flex-wrap gap-2">
            @foreach ([1 => '1. Upload', 2 => '2. Summary', 3 => '3. Resolve issues', 4 => '4. Confirm', 5 => '5. Results'] as $num => $label)
                <span class="badge {{ $step >= $num ? 'text-bg-primary' : 'text-bg-secondary' }} p-2">{{ $label }}</span>
            @endforeach
        </div>
    </div>

    @if ($step === 1 || ! $token)
        <x-admin.card title="Step 1: Upload CSV" subtitle="Upload an interview import file using the provided template">
            <form method="POST" action="{{ route('admin.interviews.import.preview') }}" enctype="multipart/form-data" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-8">
                    <label class="form-label required" for="file">CSV file</label>
                    <input type="file" name="file" id="file" class="form-control @error('file') is-invalid @enderror" accept=".csv,text/csv" required>
                    @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Max 10 MB, up to 5000 rows. Required columns: Candidate ID, Candidate Email, Job ID, Interview Date, Interview Time, Interview Type (Online / Offline), Interviewer Name.</div>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-upload"></i> Upload and preview</button>
                </div>
            </form>
        </x-admin.card>
    @endif

    @if ($token && $summary)
        <x-admin.card title="Step 2: Summary" subtitle="Validation results for token {{ $token }}">
            <div class="row g-3">
                @foreach ([
                    'total' => 'Total rows',
                    'valid' => 'Valid',
                    'invalid' => 'Invalid',
                    'duplicates' => 'Duplicates',
                    'conflicts' => 'Conflicts',
                    'ready_to_schedule' => 'Ready to schedule',
                ] as $key => $label)
                    <div class="col-6 col-md-2">
                        <div class="border rounded p-2 text-center h-100">
                            <div class="fs-4 fw-bold">{{ $summary[$key] ?? 0 }}</div>
                            <div class="small text-secondary">{{ $label }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($step <= 2)
                <div class="mt-3 d-flex gap-2">
                    <button type="button" class="btn btn-primary" onclick="showStep(3)">Proceed to resolve issues</button>
                    <button type="button" class="btn btn-outline-secondary" onclick="showStep(4)">Skip to confirm</button>
                </div>
            @endif
        </x-admin.card>

        <div id="step3-section" class="{{ $step >= 3 ? '' : 'd-none' }}">
            <x-admin.card title="Step 3: Resolve issues" subtitle="Edit invalid/duplicate/conflict rows, remove unwanted rows, and revalidate">
                <form method="POST" action="{{ route('admin.interviews.import.validate') }}" id="revalidateForm">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <input type="hidden" name="next_step" id="next_step" value="3">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <button type="submit" class="btn btn-outline-primary" onclick="document.getElementById('next_step').value='3'"><i class="bi bi-check2-circle"></i> Revalidate rows</button>
                        <button type="submit" class="btn btn-primary" onclick="document.getElementById('next_step').value='4'">Revalidate and continue to confirm</button>
                    </div>

                    <div class="admin-table-wrap">
                        <table class="table table-sm table-bordered align-middle">
                            <thead>
                                <tr>
                                    <th>Remove</th>
                                    <th>Row</th>
                                    <th>Status</th>
                                    <th>Errors</th>
                                    <th>Resolved</th>
                                    @foreach ($editable as $field => $label)
                                        <th class="small">{{ $label }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rows as $idx => $row)
                                    @php($status = $row['status'] ?? 'invalid')
                                    @php($data = $row['data'] ?? [])
                                    @php($resolved = $row['resolved'] ?? [])
                                    <tr class="import-row {{ in_array($status, ['invalid','duplicate','conflict'], true) ? 'table-warning' : '' }}" data-row="{{ $row['row_number'] }}">
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input remove-row" name="removed_row_numbers[]" value="{{ $row['row_number'] }}">
                                            <input type="hidden" name="rows[{{ $idx }}][row_number]" value="{{ $row['row_number'] }}">
                                        </td>
                                        <td>{{ $row['row_number'] }}</td>
                                        <td><x-admin.badge :status="$status" /></td>
                                        <td class="small text-danger" style="min-width: 220px;">
                                            @if (! empty($row['errors']))
                                                <ul class="mb-0 ps-3">
                                                    @foreach ($row['errors'] as $err)
                                                        <li>{{ $err }}</li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </td>
                                        <td class="small" style="min-width: 220px;">
                                            @if (! empty($resolved['candidate_name']))<div><strong>Candidate:</strong> {{ $resolved['candidate_name'] }} ({{ $resolved['candidate_business_id'] ?? '' }})</div>@endif
                                            @if (! empty($resolved['job_title']))<div><strong>Job:</strong> {{ $resolved['job_title'] }} ({{ $resolved['job_business_id'] ?? '' }})</div>@endif
                                            @if (! empty($resolved['company_name']))<div><strong>Company:</strong> {{ $resolved['company_name'] }}</div>@endif
                                            @if (! empty($resolved['application_business_id']))<div><strong>Application:</strong> {{ $resolved['application_business_id'] }}</div>@endif
                                        </td>
                                        @foreach ($editable as $field => $label)
                                            <td style="min-width: 140px;">
                                                <input type="text" class="form-control form-control-sm" name="rows[{{ $idx }}][data][{{ $field }}]" value="{{ $data[$field] ?? '' }}">
                                            </td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ 5 + count($editable) }}" class="text-center text-secondary py-3">No rows to display.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </form>
            </x-admin.card>
        </div>

        <div id="step4-section" class="{{ $step >= 4 ? '' : 'd-none' }}">
            <x-admin.card title="Step 4: Confirm commit" subtitle="Commit valid rows from the current validated preview">
                <div class="alert alert-info">
                    Committing will schedule <strong>{{ $summary['ready_to_schedule'] ?? 0 }}</strong> ready interview(s). Invalid, duplicate and conflicting rows will be skipped and reported as failures.
                </div>
                <form method="POST" action="{{ route('admin.interviews.import.commit') }}" class="d-flex flex-wrap align-items-center gap-3">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="notify_commit" name="notify" checked>
                        <label class="form-check-label" for="notify_commit">Send interview invitations for scheduled interviews</label>
                    </div>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check2-all"></i> Commit import</button>
                    <button type="button" class="btn btn-outline-secondary" onclick="showStep(3)">Back to resolve issues</button>
                </form>
            </x-admin.card>
        </div>
    @endif

    @if ($result)
        <div id="step5-section">
            <x-admin.card title="Step 5: Results" subtitle="Import batch {{ $result['batch_id'] ?? '' }}">
                <div class="row g-3 mb-3">
                    @foreach ([
                        ['label' => 'Total', 'value' => $result['total'] ?? 0, 'class' => ''],
                        ['label' => 'Scheduled', 'value' => $result['scheduled'] ?? 0, 'class' => 'text-success'],
                        ['label' => 'Failed', 'value' => $result['failed'] ?? 0, 'class' => 'text-danger'],
                        ['label' => 'Skipped', 'value' => $result['skipped'] ?? 0, 'class' => 'text-warning'],
                        ['label' => 'Emails sent', 'value' => $result['emails_sent'] ?? 0, 'class' => ''],
                        ['label' => 'Emails failed', 'value' => $result['emails_failed'] ?? 0, 'class' => 'text-danger'],
                        ['label' => 'Emails skipped', 'value' => $result['emails_skipped'] ?? 0, 'class' => ''],
                    ] as $card)
                        <div class="col-6 col-md-3 col-lg-2">
                            <div class="border rounded p-2 text-center h-100">
                                <div class="fs-4 fw-bold {{ $card['class'] }}">{{ $card['value'] }}</div>
                                <div class="small text-secondary">{{ $card['label'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if (! empty($result['interviews']))
                    <div class="mb-3"><strong>Created interviews:</strong> {{ implode(', ', $result['interviews']) }}</div>
                @endif

                <div class="d-flex flex-wrap gap-2 mb-3">
                    @if (! empty($result['failures']))
                        <a class="btn btn-outline-secondary" href="{{ route('admin.interviews.import.failures', $result['token']) }}"><i class="bi bi-download"></i> Download failures CSV</a>
                    @endif
                    @if (! empty($result['failed_email_interview_ids']))
                        <form method="POST" action="{{ route('admin.interviews.import.resend', $result['token']) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-primary"><i class="bi bi-send"></i> Resend failed invitations ({{ count($result['failed_email_interview_ids']) }})</button>
                        </form>
                    @endif
                    <a class="btn btn-outline-secondary" href="{{ route('admin.interviews.import') }}">Start new import</a>
                </div>

                @if (! empty($result['failures']))
                    <h3 class="h6">Failures and skipped rows</h3>
                    <x-admin.table :headers="['Row', 'Kind', 'Status', 'Message', 'Interview ID', 'Candidate', 'Job', 'Date', 'Time']">
                        @foreach ($result['failures'] as $failure)
                            @php($fdata = $failure['data'] ?? [])
                            @php($fresolved = $failure['resolved'] ?? [])
                            <tr>
                                <td>{{ $failure['row_number'] ?? '' }}</td>
                                <td><x-admin.badge :status="$failure['kind'] ?? ''" /></td>
                                <td><x-admin.badge :status="$failure['status'] ?? ''" /></td>
                                <td class="small">{{ $failure['message'] ?? '' }}</td>
                                <td>{{ $failure['interview_id'] ?? '' }}</td>
                                <td class="small">{{ $fdata['candidate_id'] ?? '' }} {{ $fresolved['candidate_name'] ?? '' }}</td>
                                <td class="small">{{ $fdata['job_id'] ?? '' }} {{ $fresolved['job_title'] ?? '' }}</td>
                                <td class="small">{{ $fdata['interview_date'] ?? '' }}</td>
                                <td class="small">{{ $fdata['interview_time'] ?? '' }}</td>
                            </tr>
                        @endforeach
                    </x-admin.table>
                @else
                    <x-admin.empty message="No failed or skipped rows." icon="bi-check-circle" />
                @endif
            </x-admin.card>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    function showStep(step) {
        var s3 = document.getElementById('step3-section');
        var s4 = document.getElementById('step4-section');
        if (step >= 3 && s3) s3.classList.remove('d-none');
        if (step >= 4 && s4) s4.classList.remove('d-none');
        if (step === 3 && s4) s4.classList.add('d-none');
        if (step === 3 && s3) s3.scrollIntoView({behavior: 'smooth'});
        if (step === 4 && s4) s4.scrollIntoView({behavior: 'smooth'});
    }
    document.addEventListener('change', function (e) {
        if (e.target && e.target.classList.contains('remove-row')) {
            var row = e.target.closest('tr');
            if (!row) return;
            if (e.target.checked) {
                row.classList.add('opacity-50');
                row.querySelectorAll('input[type="text"]').forEach(function (i) { i.disabled = true; });
            } else {
                row.classList.remove('opacity-50');
                row.querySelectorAll('input[type="text"]').forEach(function (i) { i.disabled = false; });
            }
        }
    });
</script>
@endpush
