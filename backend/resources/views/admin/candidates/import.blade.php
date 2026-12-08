@extends('admin.layouts.master')

@section('title', 'Import Candidates')
@section('heading', 'Import Candidates')
@section('subheading', 'Upload a CSV file, review each row, correct errors and commit valid candidates')

@section('content')
    @php
        use Illuminate\Support\Js;

        $step = $preview ? 2 : 1;
        $steps = [1 => 'Upload CSV', 2 => 'Review rows', 3 => 'Import'];
        $confirmMessage = 'Import the selected candidate rows?';
    @endphp

    <style>
        .im {
            --m-blue: #1d4ed8;
            --m-blue-dark: #1e3a8a;
            --m-green: #65a30d;
            --m-ink: #0f172a;
            --m-text: #334155;
            --m-muted: #64748b;
            --m-line: #e5e9f0;
            --m-soft: #f6f8fb;
            color: var(--m-text);
            font-variant-numeric: tabular-nums;
        }

        .im a { text-decoration: none; }

        .im .topline { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: 1rem; }
        .im .back { display: inline-flex; align-items: center; gap: .4rem; font-size: .85rem; font-weight: 600; color: var(--m-muted); }
        .im .back:hover { color: var(--m-blue); }

        /* ---------- Buttons ---------- */
        .im .btn-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.5rem; padding: 0 1.1rem; border: 1px solid var(--m-line); border-radius: .65rem; background: #fff; color: var(--m-text); font-size: .86rem; font-weight: 700; white-space: nowrap; transition: background-color .15s, border-color .15s, color .15s, opacity .15s; }
        .im .btn-x:hover { background: var(--m-soft); border-color: #d3dbe6; color: var(--m-ink); }
        .im .btn-x.primary { border-color: var(--m-blue); background: var(--m-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .im .btn-x.primary:hover { background: var(--m-blue-dark); border-color: var(--m-blue-dark); color: #fff; }
        .im .btn-x.sm { height: 2.15rem; padding: 0 .85rem; font-size: .8rem; }
        .im .btn-x.block { width: 100%; }
        .im .btn-x:disabled { opacity: .5; cursor: not-allowed; }

        /* ---------- Stepper ---------- */
        .im .stepper { display: flex; align-items: center; gap: .5rem; margin-bottom: 1rem; padding: .9rem 1.25rem; background: #fff; border: 1px solid var(--m-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); overflow-x: auto; }
        .im .stepper .s { display: flex; align-items: center; gap: .6rem; flex: none; font-size: .86rem; font-weight: 600; color: var(--m-muted); }
        .im .stepper .dot { width: 1.75rem; height: 1.75rem; display: grid; place-items: center; border: 2px solid var(--m-line); border-radius: 50%; background: #fff; font-size: .76rem; font-weight: 800; color: var(--m-muted); }
        .im .stepper .s.is-done .dot { border-color: var(--m-green); background: var(--m-green); color: #fff; }
        .im .stepper .s.is-current { color: var(--m-ink); }
        .im .stepper .s.is-current .dot { border-color: var(--m-blue); color: var(--m-blue); box-shadow: 0 0 0 4px #dbe6ff; }
        .im .stepper .bar { flex: 1 0 2rem; height: 2px; background: var(--m-line); }
        .im .stepper .bar.is-done { background: var(--m-green); }

        /* ---------- Panels ---------- */
        .im .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--m-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); overflow: hidden; }
        .im .panel-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.05rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .im .panel-head.with-icon { justify-content: flex-start; gap: .85rem; }
        .im .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--m-blue); font-size: 1.05rem; }
        .im .panel-icon.ok { background: #ecfccb; color: #4d7c0f; }
        .im .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--m-ink); }
        .im .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--m-muted); }
        .im .panel-body { padding: 1.35rem; }

        /* ---------- Result tiles ---------- */
        .im .tiles { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .im .tile { padding: 1rem 1.4rem; }
        .im .tile + .tile { border-left: 1px solid #eef1f6; }
        .im .tile-num { font-size: 1.6rem; font-weight: 800; letter-spacing: -.03em; line-height: 1.1; color: var(--m-ink); }
        .im .tile-num.ok { color: #4d7c0f; }
        .im .tile-num.warn { color: #b45309; }
        .im .tile-num.bad { color: #b91c1c; }
        .im .tile-num.mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 1.15rem; padding-top: .35rem; }
        .im .tile-label { font-size: .78rem; color: var(--m-muted); }

        @media (max-width: 767.98px) {
            .im .tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .im .tile:nth-child(3) { border-left: 0; }
            .im .tile:nth-child(n+3) { border-top: 1px solid #eef1f6; }
        }

        .im .errors { padding: 1rem 1.35rem 1.2rem; border-top: 1px solid #eef1f6; background: #fffafa; }
        .im .errors h3 { display: flex; align-items: center; gap: .5rem; margin: 0 0 .5rem; font-size: .86rem; font-weight: 700; color: #991b1b; }
        .im .errors ul { margin: 0; padding-left: 1.15rem; font-size: .84rem; line-height: 1.7; color: #7f1d1d; }

        /* ---------- Upload ---------- */
        .im .drop { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .35rem; padding: 2.25rem 1rem; margin: 0; border: 2px dashed #bcc9de; border-radius: .9rem; background: var(--m-soft); text-align: center; cursor: pointer; transition: border-color .15s, background-color .15s; }
        .im .drop:hover,
        .im .drop.is-over { border-color: var(--m-blue); background: #eff4ff; }
        .im .drop:focus-within { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; }
        .im .drop .big { font-size: 2.2rem; color: var(--m-blue); line-height: 1; }
        .im .drop .t { font-size: .95rem; font-weight: 700; color: var(--m-ink); }
        .im .drop .s { font-size: .8rem; color: var(--m-muted); word-break: break-all; }
        .im .drop.has-file { border-style: solid; border-color: #c7d6fb; background: #f5f8ff; }
        .im .drop input { position: absolute; width: 1px; height: 1px; opacity: 0; }
        .im .hint { margin-top: .6rem; font-size: .8rem; color: var(--m-muted); }
        .im .err { margin-top: .5rem; font-size: .82rem; font-weight: 500; color: #dc2626; }

        .im .how { list-style: none; margin: 0; padding: 0; counter-reset: how; }
        .im .how li { position: relative; display: flex; gap: .85rem; padding-bottom: 1.1rem; counter-increment: how; }
        .im .how li:last-child { padding-bottom: 0; }
        .im .how li::before { content: counter(how); flex: none; width: 1.7rem; height: 1.7rem; display: grid; place-items: center; border-radius: 50%; background: #e3ebff; color: var(--m-blue-dark); font-size: .78rem; font-weight: 800; }
        .im .how .t { font-size: .88rem; font-weight: 700; color: var(--m-ink); }
        .im .how .s { font-size: .8rem; line-height: 1.5; color: var(--m-muted); }

        .im .cols { display: flex; flex-wrap: wrap; gap: .4rem; }
        .im .col-tag { padding: .22rem .65rem; border: 1px solid var(--m-line); border-radius: .5rem; background: var(--m-soft); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .76rem; font-weight: 600; color: #334155; }

        /* ---------- Review ---------- */
        .im .toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .85rem 1.25rem; border-bottom: 1px solid var(--m-line); background: var(--m-soft); }
        .im .toolbar-left { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
        .im .sel-count { font-size: .82rem; color: var(--m-muted); }
        .im .sel-count b { color: var(--m-blue); }

        .im .seg { display: inline-flex; padding: .2rem; border: 1px solid var(--m-line); border-radius: .65rem; background: #fff; }
        .im .seg button { padding: .3rem .8rem; border: 0; border-radius: .5rem; background: transparent; font-size: .8rem; font-weight: 700; color: var(--m-muted); transition: background-color .15s, color .15s; }
        .im .seg button:hover { color: var(--m-ink); }
        .im .seg button.is-on { background: #eff4ff; color: var(--m-blue-dark); }

        .im .table-wrap { max-height: 34rem; overflow: auto; }
        .im .itable { width: max-content; min-width: 100%; margin: 0; border-collapse: separate; border-spacing: 0; }
        .im .itable th { position: sticky; top: 0; z-index: 3; padding: .65rem .9rem; background: #fff; border-bottom: 1px solid var(--m-line); font-size: .75rem; font-weight: 700; color: var(--m-muted); white-space: nowrap; }
        .im .itable td { padding: .55rem .9rem; vertical-align: top; border-bottom: 1px solid #eef1f6; background: #fff; }

        .im .itable .c-check { position: sticky; left: 0; z-index: 2; width: 2.75rem; min-width: 2.75rem; padding-left: 1.1rem; padding-right: .4rem; }
        .im .itable .c-row { position: sticky; left: 2.75rem; z-index: 2; width: 3.5rem; min-width: 3.5rem; font-weight: 700; color: var(--m-ink); }
        .im .itable .c-status { position: sticky; left: 6.25rem; z-index: 2; width: 15rem; min-width: 15rem; max-width: 15rem; border-right: 1px solid var(--m-line); box-shadow: 6px 0 8px -8px rgba(15, 23, 42, .18); }
        .im .itable th.c-check, .im .itable th.c-row, .im .itable th.c-status { z-index: 4; }

        .im .itable tr.is-invalid td { background: #fffafa; }
        .im .itable tr.is-invalid .form-control { border-color: #f5c2c2; background: #fff; }
        .im .itable tr.is-selected td { background: #f3f7ff; }
        .im .itable tr.is-invalid.is-selected td { background: #fff3f3; }

        .im .row-errors { margin-top: .4rem; font-size: .76rem; line-height: 1.45; color: #b91c1c; }

        .im .itable .form-control { min-width: 9.5rem; height: 2.15rem; padding: .25rem .6rem; border-radius: .5rem; border-color: var(--m-line); background-color: var(--m-soft); font-size: .82rem; transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .im .itable .form-control:focus { background-color: #fff; border-color: var(--m-blue); box-shadow: 0 0 0 .2rem rgba(29, 78, 216, .14); }

        .im .form-check-input { width: 1.05rem; height: 1.05rem; margin: .1rem 0 0; cursor: pointer; border-color: #b6c2d4; }
        .im .form-check-input:checked { background-color: var(--m-blue); border-color: var(--m-blue); }
        .im .form-check-input:focus { box-shadow: 0 0 0 .22rem rgba(29, 78, 216, .18); border-color: var(--m-blue); }

        .im .action-bar { position: sticky; bottom: 0; z-index: 10; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .85rem 1.25rem; border: 1px solid var(--m-line); border-radius: .9rem; background: rgba(255, 255, 255, .92); -webkit-backdrop-filter: saturate(180%) blur(10px); backdrop-filter: saturate(180%) blur(10px); box-shadow: 0 -8px 24px -14px rgba(15, 23, 42, .25); }
        .im .ab-info { display: flex; align-items: center; gap: .5rem; font-size: .84rem; color: var(--m-muted); }

        .im .back:focus-visible,
        .im .btn-x:focus-visible,
        .im .seg button:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        @media (prefers-reduced-motion: reduce) { .im * { transition: none !important; } }
    </style>

    <div class="im">
        <div class="topline">
            <a class="back" href="{{ route('admin.candidates.index') }}"><i class="bi bi-arrow-left"></i> Back to candidates</a>
            <a class="btn-x" href="{{ route('admin.candidates.import.template') }}"><i class="bi bi-download"></i> Download CSV template</a>
        </div>

        <x-admin.alert type="success" :message="session('success')" />

        {{-- ============ Stepper ============ --}}
        <div class="stepper" aria-label="Import progress">
            @foreach ($steps as $number => $label)
                @php $state = $number < $step ? 'is-done' : ($number === $step ? 'is-current' : ''); @endphp
                <div class="s {{ $state }}" @if ($number === $step) aria-current="step" @endif>
                    <span class="dot">@if ($number < $step)<i class="bi bi-check-lg"></i>@else{{ $number }}@endif</span>
                    <span>{{ $label }}</span>
                </div>
                @if (! $loop->last)<span class="bar {{ $number < $step ? 'is-done' : '' }}"></span>@endif
            @endforeach
        </div>

        {{-- ============ Last import result ============ --}}
        @if ($result)
            <section class="panel">
                <header class="panel-head with-icon">
                    <span class="panel-icon ok"><i class="bi bi-check2-circle"></i></span>
                    <div>
                        <h2 class="panel-title">Import result</h2>
                        <p class="panel-sub">Summary of the completed import</p>
                    </div>
                </header>

                <div class="tiles">
                    <div class="tile"><div class="tile-num">{{ $result['total'] ?? 0 }}</div><div class="tile-label">Rows in file</div></div>
                    <div class="tile"><div class="tile-num ok">{{ $result['imported'] ?? 0 }}</div><div class="tile-label">Imported</div></div>
                    <div class="tile"><div class="tile-num warn">{{ $result['skipped'] ?? 0 }}</div><div class="tile-label">Skipped</div></div>
                    <div class="tile"><div class="tile-num bad">{{ $result['failed'] ?? 0 }}</div><div class="tile-label">Failed</div></div>
                </div>

                @if (! empty($result['errors']))
                    <div class="errors">
                        <h3><i class="bi bi-exclamation-triangle"></i> Some rows could not be imported</h3>
                        <ul>
                            @foreach ($result['errors'] as $error)
                                <li>{{ $error['row'] ? 'Row '.$error['row'].':' : '' }} {{ $error['message'] }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>
        @endif

        @if (! $preview)
            {{-- ============ Upload ============ --}}
            <div class="row g-3">
                <div class="col-lg-7">
                    <section class="panel">
                        <header class="panel-head with-icon">
                            <span class="panel-icon"><i class="bi bi-file-earmark-arrow-up"></i></span>
                            <div>
                                <h2 class="panel-title">Upload CSV</h2>
                                <p class="panel-sub">Maximum file size: 5 MB</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <form method="POST" id="uploadForm" action="{{ route('admin.candidates.import.preview') }}" enctype="multipart/form-data">
                                @csrf

                                <label class="drop" id="dropZone">
                                    <i class="bi bi-cloud-arrow-up big"></i>
                                    <span class="t" id="dropTitle">Choose a CSV file or drop it here</span>
                                    <span class="s" id="dropName">.csv or .txt · first row must contain the template headings</span>
                                    <input type="file" name="file" id="csvFile" accept=".csv,.txt,text/csv,text/plain" required>
                                </label>

                                <div class="hint">The first row must contain the template headings.</div>
                                @error('file')<div class="err">{{ $message }}</div>@enderror

                                <div class="mt-3">
                                    <button class="btn-x primary" type="submit" id="previewBtn"><i class="bi bi-eye"></i> Preview rows</button>
                                </div>
                            </form>
                        </div>
                    </section>
                </div>

                <div class="col-lg-5">
                    <section class="panel">
                        <header class="panel-head"><h2 class="panel-title">How it works</h2></header>
                        <div class="panel-body">
                            <ol class="how">
                                <li>
                                    <div>
                                        <div class="t">Download the template</div>
                                        <div class="s">Fill in one candidate per row. Keep the column names exactly as they are.</div>
                                    </div>
                                </li>
                                <li>
                                    <div>
                                        <div class="t">Upload and preview</div>
                                        <div class="s">Every row is checked before anything is saved.</div>
                                    </div>
                                </li>
                                <li>
                                    <div>
                                        <div class="t">Correct and import</div>
                                        <div class="s">Fix invalid values in place, choose the rows you want and import them.</div>
                                    </div>
                                </li>
                            </ol>
                        </div>
                    </section>
                </div>
            </div>

            <section class="panel">
                <header class="panel-head">
                    <div>
                        <h2 class="panel-title">Expected columns</h2>
                        <p class="panel-sub">Column names must match exactly</p>
                    </div>
                </header>
                <div class="panel-body">
                    <div class="cols">
                        @foreach ($headers as $header)
                            <span class="col-tag">{{ $header }}</span>
                        @endforeach
                    </div>
                </div>
            </section>
        @else
            {{-- ============ Review ============ --}}
            <section class="panel">
                <header class="panel-head with-icon">
                    <span class="panel-icon"><i class="bi bi-list-check"></i></span>
                    <div>
                        <h2 class="panel-title">Review import</h2>
                        <p class="panel-sub">Correct invalid values, choose rows and commit</p>
                    </div>
                </header>

                <div class="tiles">
                    <div class="tile"><div class="tile-num">{{ $preview['total'] }}</div><div class="tile-label">Rows found</div></div>
                    <div class="tile"><div class="tile-num ok">{{ $preview['valid'] }}</div><div class="tile-label">Valid</div></div>
                    <div class="tile"><div class="tile-num bad">{{ $preview['failed'] }}</div><div class="tile-label">Failed</div></div>
                    <div class="tile"><div class="tile-num mono">{{ substr($preview['token'], 0, 8) }}</div><div class="tile-label">Session</div></div>
                </div>
            </section>

            <form method="POST" action="{{ route('admin.candidates.import.commit') }}" id="candidate-import-form">
                @csrf
                <input type="hidden" name="token" value="{{ $preview['token'] }}">

                <section class="panel">
                    <div class="toolbar">
                        <div class="toolbar-left">
                            <button type="button" class="btn-x sm" id="select-valid-rows"><i class="bi bi-check2-circle"></i> Select valid rows</button>
                            <button type="button" class="btn-x sm" id="select-all-rows">Select all rows</button>
                            <button type="button" class="btn-x sm" id="clear-rows">Clear selection</button>
                            <span class="sel-count" id="selCount" aria-live="polite"><b>0</b> selected</span>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="seg" role="group" aria-label="Show rows">
                                <button type="button" class="is-on" data-filter="all">All</button>
                                <button type="button" data-filter="valid">Valid</button>
                                <button type="button" data-filter="invalid">Invalid</button>
                            </div>
                            <button class="btn-x primary sm" type="submit" onclick="return confirm({{ Js::from($confirmMessage) }})"><i class="bi bi-upload"></i> Import selected rows</button>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table class="itable">
                            <thead>
                                <tr>
                                    <th class="c-check"><span class="visually-hidden">Select</span></th>
                                    <th class="c-row">Row</th>
                                    <th class="c-status">Status</th>
                                    @foreach ($headers as $header)
                                        <th>{{ $header }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($preview['rows'] as $row)
                                    @php
                                        $selectedRows = old('rows', []);
                                        $isChecked = is_array($selectedRows)
                                            ? in_array((string) $row['row'], array_map('strval', $selectedRows), true)
                                            : $row['status'] === 'valid';
                                    @endphp
                                    <tr class="import-row {{ $row['status'] === 'valid' ? '' : 'is-invalid' }}" data-status="{{ $row['status'] === 'valid' ? 'valid' : 'invalid' }}">
                                        <td class="c-check">
                                            <input class="form-check-input import-row-checkbox" type="checkbox" name="rows[]" value="{{ $row['row'] }}" data-status="{{ $row['status'] }}" @checked($isChecked) aria-label="Select row {{ $row['row'] }}">
                                        </td>
                                        <td class="c-row">{{ $row['row'] }}</td>
                                        <td class="c-status">
                                            <x-admin.badge :value="ucfirst($row['status'])" :tone="$row['status'] === 'valid' ? 'success' : 'danger'" />
                                            @if (! empty($row['errors']))
                                                <div class="row-errors">{{ implode(' ', $row['errors']) }}</div>
                                            @endif
                                        </td>
                                        @foreach ($headers as $header)
                                            <td>
                                                <input
                                                    class="form-control"
                                                    name="corrections[{{ $row['row'] }}][{{ $header }}]"
                                                    value="{{ old('corrections.'.$row['row'].'.'.$header, $row['data'][$header] ?? '') }}"
                                                    aria-label="Row {{ $row['row'] }} {{ $header }}"
                                                >
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <div class="action-bar">
                    <div class="ab-info">
                        <i class="bi bi-info-circle"></i>
                        <span>Only the selected rows are imported. Your corrections are saved with them.</span>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn-x" href="{{ route('admin.candidates.import') }}">Start over</a>
                        <button class="btn-x primary" type="submit" onclick="return confirm({{ Js::from($confirmMessage) }})"><i class="bi bi-upload"></i> Import selected rows</button>
                    </div>
                </div>
            </form>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            /* ---- Upload step: drag and drop + file name ---- */
            var input = document.getElementById('csvFile');
            var zone = document.getElementById('dropZone');
            if (input && zone) {
                var title = document.getElementById('dropTitle');
                var name = document.getElementById('dropName');

                function showFile() {
                    var file = input.files && input.files[0];
                    if (!file) return;
                    zone.classList.add('has-file');
                    title.textContent = 'Ready to preview';
                    name.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
                }

                input.addEventListener('change', showFile);
                ['dragenter', 'dragover'].forEach(function (evt) {
                    zone.addEventListener(evt, function (e) { e.preventDefault(); zone.classList.add('is-over'); });
                });
                ['dragleave', 'drop'].forEach(function (evt) {
                    zone.addEventListener(evt, function (e) { e.preventDefault(); zone.classList.remove('is-over'); });
                });
                zone.addEventListener('drop', function (e) {
                    if (e.dataTransfer && e.dataTransfer.files.length) {
                        input.files = e.dataTransfer.files;
                        showFile();
                    }
                });
            }

            /* ---- Review step: selection helpers ---- */
            var form = document.getElementById('candidate-import-form');
            if (!form) return;

            var boxes = function () { return Array.prototype.slice.call(document.querySelectorAll('.import-row-checkbox')); };
            var counter = document.getElementById('selCount');

            function refresh() {
                var list = boxes();
                var n = 0;
                list.forEach(function (b) {
                    if (b.checked) n++;
                    var tr = b.closest('tr');
                    if (tr) tr.classList.toggle('is-selected', b.checked);
                });
                if (counter) counter.innerHTML = '<b>' + n + '</b> selected';
            }

            document.getElementById('select-valid-rows')?.addEventListener('click', function () {
                document.querySelectorAll('.import-row-checkbox[data-status="valid"]').forEach(function (checkbox) {
                    checkbox.checked = true;
                });
                refresh();
            });

            document.getElementById('select-all-rows')?.addEventListener('click', function () {
                boxes().forEach(function (checkbox) { checkbox.checked = true; });
                refresh();
            });

            document.getElementById('clear-rows')?.addEventListener('click', function () {
                boxes().forEach(function (checkbox) { checkbox.checked = false; });
                refresh();
            });

            form.addEventListener('change', function (e) {
                if (e.target.classList && e.target.classList.contains('import-row-checkbox')) refresh();
            });

            /* ---- Row filter (display only; hidden rows keep their values and still submit) ---- */
            var filterButtons = Array.prototype.slice.call(document.querySelectorAll('.im .seg button'));
            filterButtons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var mode = btn.dataset.filter;
                    filterButtons.forEach(function (b) { b.classList.toggle('is-on', b === btn); });
                    document.querySelectorAll('.import-row').forEach(function (tr) {
                        tr.hidden = mode !== 'all' && tr.dataset.status !== mode;
                    });
                });
            });

            refresh();
        })();
    </script>
@endpush