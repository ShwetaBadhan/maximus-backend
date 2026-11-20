@extends('admin.layouts.master')

@section('title', 'Import Candidates')
@section('heading', 'Import Candidates')
@section('subheading', 'Upload a CSV file, review each row, correct errors and commit valid candidates')

@section('content')
    <x-admin.alert type="success" :message="session('success')" />

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <x-admin.button :href="route('admin.candidates.index')" variant="outline-secondary" icon="bi-arrow-left">Back to candidates</x-admin.button>
        <x-admin.button :href="route('admin.candidates.import.template')" variant="outline-primary" icon="bi-download">Download CSV template</x-admin.button>
    </div>

    @if ($result)
        <x-admin.card title="Import result" subtitle="Summary of the completed import">
            <div class="row g-3">
                <div class="col-md-3">
                    <x-admin.stat label="Rows in file" :value="$result['total'] ?? 0" icon="bi-list" tone="primary" />
                </div>
                <div class="col-md-3">
                    <x-admin.stat label="Imported" :value="$result['imported'] ?? 0" icon="bi-check-circle" tone="success" />
                </div>
                <div class="col-md-3">
                    <x-admin.stat label="Skipped" :value="$result['skipped'] ?? 0" icon="bi-skip-forward" tone="warning" />
                </div>
                <div class="col-md-3">
                    <x-admin.stat label="Failed" :value="$result['failed'] ?? 0" icon="bi-x-circle" tone="danger" />
                </div>
            </div>

            @if (! empty($result['errors']))
                <div class="alert alert-danger mt-3 mb-0">
                    <div class="fw-semibold mb-1">Some rows could not be imported:</div>
                    <ul class="mb-0">
                        @foreach ($result['errors'] as $error)
                            <li>{{ $error['row'] ? 'Row '.$error['row'].':' : '' }} {{ $error['message'] }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </x-admin.card>
    @endif

    @if (! $preview)
        <x-admin.card title="Upload CSV" subtitle="Maximum file size: 5 MB">
            <form method="POST" action="{{ route('admin.candidates.import.preview') }}" enctype="multipart/form-data">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <x-admin.field label="CSV file" name="file" type="file" accept=".csv,.txt,text/csv,text/plain" required help="The first row must contain the template headings." />
                    </div>
                    <div class="col-md-3">
                        <x-admin.button type="submit" icon="bi-eye">Preview rows</x-admin.button>
                    </div>
                </div>
            </form>
        </x-admin.card>

        <x-admin.card title="Expected columns" subtitle="Column names must match exactly">
            <div class="d-flex flex-wrap gap-2">
                @foreach ($headers as $header)
                    <span class="badge text-bg-light border">{{ $header }}</span>
                @endforeach
            </div>
        </x-admin.card>
    @else
        <x-admin.card title="Review import" subtitle="Correct invalid values, choose rows and commit">
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <x-admin.stat label="Rows found" :value="$preview['total']" icon="bi-list" tone="primary" />
                </div>
                <div class="col-md-3">
                    <x-admin.stat label="Valid" :value="$preview['valid']" icon="bi-check-circle" tone="success" />
                </div>
                <div class="col-md-3">
                    <x-admin.stat label="Failed" :value="$preview['failed']" icon="bi-x-circle" tone="danger" />
                </div>
                <div class="col-md-3">
                    <x-admin.stat label="Session" :value="substr($preview['token'], 0, 8)" icon="bi-key" tone="secondary" />
                </div>
            </div>

            <form method="POST" action="{{ route('admin.candidates.import.commit') }}" id="candidate-import-form">
                @csrf
                <input type="hidden" name="token" value="{{ $preview['token'] }}">

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="d-flex flex-wrap gap-2">
                        <x-admin.button type="button" variant="outline-secondary" size="sm" id="select-valid-rows">Select valid rows</x-admin.button>
                        <x-admin.button type="button" variant="outline-secondary" size="sm" id="select-all-rows">Select all rows</x-admin.button>
                        <x-admin.button type="button" variant="outline-secondary" size="sm" id="clear-rows">Clear selection</x-admin.button>
                    </div>
                    <x-admin.button type="submit" icon="bi-upload" confirm="Import the selected candidate rows?">Import selected rows</x-admin.button>
                </div>

                <x-admin.table :headers="array_merge(['', 'Row', 'Status'], $headers)">
                    @foreach ($preview['rows'] as $row)
                        @php
                            $selectedRows = old('rows', []);
                            $isChecked = is_array($selectedRows)
                                ? in_array((string) $row['row'], array_map('strval', $selectedRows), true)
                                : $row['status'] === 'valid';
                        @endphp
                        <tr>
                            <td>
                                <input class="form-check-input import-row-checkbox" type="checkbox" name="rows[]" value="{{ $row['row'] }}" data-status="{{ $row['status'] }}" @checked($isChecked) aria-label="Select row {{ $row['row'] }}">
                            </td>
                            <td class="fw-semibold">{{ $row['row'] }}</td>
                            <td>
                                <x-admin.badge :value="ucfirst($row['status'])" :tone="$row['status'] === 'valid' ? 'success' : 'danger'" />
                                @if (! empty($row['errors']))
                                    <div class="small text-danger mt-1">{{ implode(' ', $row['errors']) }}</div>
                                @endif
                            </td>
                            @foreach ($headers as $header)
                                <td style="min-width: 140px;">
                                    <input
                                        class="form-control form-control-sm"
                                        name="corrections[{{ $row['row'] }}][{{ $header }}]"
                                        value="{{ old('corrections.'.$row['row'].'.'.$header, $row['data'][$header] ?? '') }}"
                                        aria-label="Row {{ $row['row'] }} {{ $header }}"
                                    >
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </x-admin.table>

                <div class="mt-3">
                    <x-admin.button type="submit" icon="bi-upload" confirm="Import the selected candidate rows?">Import selected rows</x-admin.button>
                </div>
            </form>
        </x-admin.card>

        @push('scripts')
            <script>
                document.getElementById('select-valid-rows')?.addEventListener('click', function () {
                    document.querySelectorAll('.import-row-checkbox[data-status="valid"]').forEach(function (checkbox) {
                        checkbox.checked = true;
                    });
                });

                document.getElementById('select-all-rows')?.addEventListener('click', function () {
                    document.querySelectorAll('.import-row-checkbox').forEach(function (checkbox) {
                        checkbox.checked = true;
                    });
                });

                document.getElementById('clear-rows')?.addEventListener('click', function () {
                    document.querySelectorAll('.import-row-checkbox').forEach(function (checkbox) {
                        checkbox.checked = false;
                    });
                });
            </script>
        @endpush
    @endif
@endsection
