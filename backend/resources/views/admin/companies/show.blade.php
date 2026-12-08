@extends('admin.layouts.master')

@section('title', $company->name)
@section('heading', $company->name)
@section('subheading', $company->company_id.' · Company profile')

@section('content')
    @php
        $initials = mb_strtoupper(mb_substr($company->name, 0, 2));
        $hasValidSite = $company->website && preg_match('#^https?://#i', $company->website);
        $phoneHref = $company->contact_number ? preg_replace('/[^\d+]/', '', $company->contact_number) : null;
        $industryCount = $company->industries->count();
    @endphp

    <style>
        .cs {
            --s-blue: #1d4ed8;
            --s-blue-dark: #1e3a8a;
            --s-ink: #0f172a;
            --s-text: #334155;
            --s-muted: #64748b;
            --s-line: #e5e9f0;
            --s-soft: #f6f8fb;
            color: var(--s-text);
            font-variant-numeric: tabular-nums;
        }

        .cs a { text-decoration: none; }

        .cs .back { display: inline-flex; align-items: center; gap: .4rem; margin-bottom: 1rem; font-size: .85rem; font-weight: 600; color: var(--s-muted); }
        .cs .back:hover { color: var(--s-blue); }

        /* ---------- Panels ---------- */
        .cs .panel {
            margin-bottom: 1rem;
            background: #fff;
            border: 1px solid var(--s-line);
            border-radius: .9rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
            overflow: hidden;
        }

        .cs .panel-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .cs .panel-title { margin: 0; font-size: 1rem; font-weight: 700; color: var(--s-ink); letter-spacing: -.01em; }
        .cs .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--s-muted); }
        .cs .panel-body { padding: 1.35rem; }

        /* ---------- Profile header ---------- */
        .cs .hero-banner {
            height: 6.5rem;
            background:
                radial-gradient(520px 200px at 100% 0%, rgba(37, 99, 235, .6), transparent 65%),
                linear-gradient(135deg, #0b1e5b, #1e3a8a);
            position: relative;
        }

        .cs .hero-banner::after {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, .05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, .05) 1px, transparent 1px);
            background-size: 36px 36px;
            -webkit-mask-image: linear-gradient(to right, transparent, #000 80%);
                    mask-image: linear-gradient(to right, transparent, #000 80%);
        }

        .cs .hero-main { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; padding: 0 1.5rem 1.35rem; }
        .cs .hero-id { display: flex; align-items: flex-end; gap: 1.1rem; min-width: 0; }

        .cs .hero-logo,
        .cs .hero-logo-fallback {
            flex: none;
            width: 5.25rem;
            height: 5.25rem;
            margin-top: -2.6rem;
            border: 4px solid #fff;
            border-radius: 1.1rem;
            box-shadow: 0 8px 20px -10px rgba(15, 23, 42, .45);
            position: relative;
            z-index: 1;
        }

        .cs .hero-logo { object-fit: contain; background: #fff; padding: .25rem; }

        .cs .hero-logo-fallback {
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #e3ebff, #c9d9fb);
            color: var(--s-blue-dark);
            font-size: 1.5rem;
            font-weight: 800;
        }

        .cs .hero-name { margin: 0 0 .35rem; font-size: 1.5rem; font-weight: 800; letter-spacing: -.025em; color: var(--s-ink); line-height: 1.2; }
        .cs .hero-meta { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem .75rem; font-size: .84rem; color: var(--s-muted); }

        .cs .id-chip {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .15rem .35rem .15rem .6rem;
            border: 1px solid var(--s-line);
            border-radius: 999px;
            background: var(--s-soft);
            color: var(--s-text);
            font-size: .78rem;
            font-weight: 700;
        }

        .cs .id-chip button {
            display: grid;
            place-items: center;
            width: 1.4rem;
            height: 1.4rem;
            padding: 0;
            border: 0;
            border-radius: 50%;
            background: transparent;
            color: var(--s-muted);
            font-size: .72rem;
        }

        .cs .id-chip button:hover { background: #e3ebff; color: var(--s-blue); }

        .cs .hero-actions { display: flex; flex-wrap: wrap; gap: .5rem; }
        .cs .hero-actions form { margin: 0; }

        .cs .btn-x {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            height: 2.5rem;
            padding: 0 1.05rem;
            border: 1px solid var(--s-line);
            border-radius: .65rem;
            background: #fff;
            color: var(--s-text);
            font-size: .86rem;
            font-weight: 700;
            transition: background-color .15s, border-color .15s, color .15s;
        }

        .cs .btn-x:hover { background: var(--s-soft); border-color: #d3dbe6; color: var(--s-ink); }
        .cs .btn-x.primary { border-color: var(--s-blue); background: var(--s-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .cs .btn-x.primary:hover { background: var(--s-blue-dark); border-color: var(--s-blue-dark); color: #fff; }
        .cs .btn-x.danger { color: #b91c1c; }
        .cs .btn-x.danger:hover { background: #fef2f2; border-color: #fcd5d5; color: #991b1b; }

        .cs .back:focus-visible,
        .cs .btn-x:focus-visible,
        .cs .id-chip button:focus-visible,
        .cs .contact-link:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; }

        /* ---------- Stat strip ---------- */
        .cs .stats { display: grid; grid-template-columns: repeat(3, 1fr); border-top: 1px solid #eef1f6; }
        .cs .stat { display: flex; align-items: center; gap: .85rem; padding: 1rem 1.5rem; }
        .cs .stat + .stat { border-left: 1px solid #eef1f6; }

        .cs .stat-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--s-blue); font-size: 1.05rem; }
        .cs .stat:nth-child(2) .stat-icon { background: #ecfccb; color: #4d7c0f; }
        .cs .stat:nth-child(3) .stat-icon { background: #eef2f7; color: #475569; }

        .cs .stat-value { font-size: 1.25rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.1; color: var(--s-ink); }
        .cs .stat-label { font-size: .76rem; color: var(--s-muted); }

        @media (max-width: 575.98px) {
            .cs .stats { grid-template-columns: 1fr; }
            .cs .stat + .stat { border-left: 0; border-top: 1px solid #eef1f6; }
            .cs .hero-id { flex-direction: column; align-items: flex-start; gap: .6rem; }
        }

        /* ---------- Intro ---------- */
        .cs .intro { margin: 0; font-size: .95rem; line-height: 1.75; color: var(--s-text); white-space: pre-wrap; }

        /* ---------- Jobs table ---------- */
        .cs .jtable { width: 100%; margin: 0; border-collapse: collapse; }
        .cs .jtable th { padding: .65rem 1.35rem; background: var(--s-soft); border-top: 1px solid var(--s-line); border-bottom: 1px solid var(--s-line); font-size: .76rem; font-weight: 600; color: var(--s-muted); white-space: nowrap; }
        .cs .jtable td { padding: .85rem 1.35rem; font-size: .86rem; vertical-align: middle; border-bottom: 1px solid #eef1f6; }
        .cs .jtable tbody tr:last-child td { border-bottom: 0; }
        .cs .jtable tbody tr:hover { background: #fafbfe; }
        .cs .jtitle { display: block; font-weight: 700; color: var(--s-ink); line-height: 1.3; }
        .cs .sub { display: block; font-size: .76rem; color: var(--s-muted); line-height: 1.4; }
        .cs .pager { padding: 1rem 1.35rem; border-top: 1px solid #eef1f6; }

        /* ---------- Details list ---------- */
        .cs .detail { display: flex; gap: .85rem; padding: .95rem 1.35rem; border-top: 1px solid #eef1f6; }
        .cs .detail:first-child { border-top: 0; }
        .cs .detail-icon { flex: none; width: 2rem; height: 2rem; display: grid; place-items: center; border-radius: .55rem; background: var(--s-soft); color: #64748b; font-size: .92rem; }
        .cs .detail-body { min-width: 0; flex: 1; }
        .cs .detail-label { font-size: .74rem; font-weight: 600; color: var(--s-muted); margin-bottom: .1rem; }
        .cs .detail-value { font-size: .88rem; font-weight: 600; color: var(--s-ink); word-break: break-word; }
        .cs .detail-value.muted { font-weight: 500; color: #94a3b8; }
        .cs .contact-link { color: var(--s-blue); }
        .cs .contact-link:hover { color: var(--s-blue-dark); text-decoration: underline !important; }
        .cs .tags { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .2rem; }

        .cs .empty-pad { padding: 1.25rem; }

        @media (prefers-reduced-motion: reduce) {
            .cs * { transition: none !important; }
        }
    </style>

    <div class="cs">
        <a class="back" href="{{ route('admin.companies.index') }}"><i class="bi bi-arrow-left"></i> Back to companies</a>

        {{-- ============ Profile header ============ --}}
        <section class="panel">
            <div class="hero-banner" aria-hidden="true"></div>

            <div class="hero-main">
                <div class="hero-id">
                    @if ($company->logoUrl())
                        <img alt="{{ $company->name }} logo" class="hero-logo" src="{{ $company->logoUrl() }}" width="84" height="84">
                    @else
                        <span class="hero-logo-fallback" aria-hidden="true">{{ $initials }}</span>
                    @endif

                    <div class="min-w-0 pt-3">
                        <h2 class="hero-name">{{ $company->name }}</h2>
                        <div class="hero-meta">
                            <x-admin.badge :status="$company->status?->value" :value="$company->status?->label()" />
                            <span class="id-chip">
                                {{ $company->company_id }}
                                <button type="button" data-copy="{{ $company->company_id }}" title="Copy company ID" aria-label="Copy company ID"><i class="bi bi-copy"></i></button>
                            </span>
                            <span>Added {{ $company->created_at?->format('M j, Y') }}</span>
                        </div>
                    </div>
                </div>

                <div class="hero-actions">
                    @if (auth()->user()?->can('companies.edit'))
                        <a class="btn-x primary" href="{{ route('admin.companies.edit', $company) }}"><i class="bi bi-pencil"></i> Edit company</a>
                    @endif

                    @if (auth()->user()?->can('companies.delete'))
                        <form method="POST" action="{{ route('admin.companies.destroy', $company) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from('Delete '.$company->name.'? Companies with jobs cannot be deleted.') }})">
                            @csrf
                            @method('DELETE')
                            <button class="btn-x danger" type="submit"><i class="bi bi-trash"></i> Delete</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="stats">
                <div class="stat">
                    <span class="stat-icon"><i class="bi bi-briefcase"></i></span>
                    <div>
                        <div class="stat-value">{{ number_format((int) $company->jobs_count) }}</div>
                        <div class="stat-label">Total jobs</div>
                    </div>
                </div>
                <div class="stat">
                    <span class="stat-icon"><i class="bi bi-diagram-3"></i></span>
                    <div>
                        <div class="stat-value">{{ number_format($industryCount) }}</div>
                        <div class="stat-label">{{ \Illuminate\Support\Str::plural('Industry', $industryCount) }}</div>
                    </div>
                </div>
                <div class="stat">
                    <span class="stat-icon"><i class="bi bi-calendar3"></i></span>
                    <div>
                        <div class="stat-value">{{ $company->created_at?->format('M j, Y') ?: '—' }}</div>
                        <div class="stat-label">Date added</div>
                    </div>
                </div>
            </div>
        </section>

        <div class="row g-3">
            <div class="col-xl-8">
                {{-- ============ Introduction ============ --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">About the company</h2>
                            <p class="panel-sub">Short introduction shown with job listings</p>
                        </div>
                    </header>

                    @if ($company->short_introduction)
                        <div class="panel-body"><p class="intro">{{ $company->short_introduction }}</p></div>
                    @else
                        <div class="empty-pad"><x-admin.empty message="No short introduction has been added." icon="bi-card-text" /></div>
                    @endif
                </section>

                {{-- ============ Jobs ============ --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Jobs</h2>
                            <p class="panel-sub">{{ number_format((int) $company->jobs_count) }} total jobs for this company</p>
                        </div>
                    </header>

                    @if ($jobs->count())
                        <div class="table-responsive">
                            <table class="jtable">
                                <thead>
                                    <tr>
                                        <th>Job</th>
                                        <th class="d-none d-md-table-cell">Category</th>
                                        <th class="d-none d-lg-table-cell">Type</th>
                                        <th>Status</th>
                                        <th class="d-none d-md-table-cell">Created</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($jobs as $job)
                                        <tr>
                                            <td>
                                                <span class="jtitle">{{ $job->title }}</span>
                                                <span class="sub">{{ $job->job_id }}@if ($job->location) · {{ $job->location }}@endif</span>
                                            </td>
                                            <td class="d-none d-md-table-cell">{{ $job->category?->name ?: '—' }}</td>
                                            <td class="d-none d-lg-table-cell">{{ $job->employmentType?->name ?: '—' }}</td>
                                            <td><x-admin.badge :status="$job->status?->value" :value="$job->status?->label()" /></td>
                                            <td class="d-none d-md-table-cell sub" style="white-space: nowrap">{{ $job->created_at?->format('M j, Y') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="empty-pad"><x-admin.empty message="No jobs are assigned to this company." icon="bi-briefcase" /></div>
                    @endif

                    @if ($jobs->hasPages())
                        <div class="pager">
                            <x-admin.pagination :paginator="$jobs" />
                        </div>
                    @endif
                </section>
            </div>

            <div class="col-xl-4">
                {{-- ============ Details ============ --}}
                <section class="panel">
                    <header class="panel-head">
                        <h2 class="panel-title">Company details</h2>
                    </header>

                    <div class="detail">
                        <span class="detail-icon"><i class="bi bi-diagram-3"></i></span>
                        <div class="detail-body">
                            <div class="detail-label">Industries</div>
                            @if ($industryCount)
                                <div class="tags">
                                    @foreach ($company->industries as $industry)
                                        <x-admin.badge :value="$industry->name" tone="light" />
                                    @endforeach
                                </div>
                            @else
                                <div class="detail-value muted">Not set</div>
                            @endif
                        </div>
                    </div>

                    <div class="detail">
                        <span class="detail-icon"><i class="bi bi-envelope"></i></span>
                        <div class="detail-body">
                            <div class="detail-label">Email</div>
                            @if ($company->email)
                                <div class="detail-value"><a class="contact-link" href="mailto:{{ $company->email }}">{{ $company->email }}</a></div>
                            @else
                                <div class="detail-value muted">Not set</div>
                            @endif
                        </div>
                    </div>

                    <div class="detail">
                        <span class="detail-icon"><i class="bi bi-telephone"></i></span>
                        <div class="detail-body">
                            <div class="detail-label">Phone</div>
                            @if ($company->contact_number)
                                <div class="detail-value"><a class="contact-link" href="tel:{{ $phoneHref }}">{{ $company->contact_number }}</a></div>
                            @else
                                <div class="detail-value muted">Not set</div>
                            @endif
                        </div>
                    </div>

                    <div class="detail">
                        <span class="detail-icon"><i class="bi bi-globe2"></i></span>
                        <div class="detail-body">
                            <div class="detail-label">Website</div>
                            @if ($hasValidSite)
                                <div class="detail-value"><a class="contact-link" href="{{ $company->website }}" rel="noopener noreferrer" target="_blank">{{ $company->website }}</a></div>
                            @elseif ($company->website)
                                <div class="detail-value">{{ $company->website }}</div>
                            @else
                                <div class="detail-value muted">Not set</div>
                            @endif
                        </div>
                    </div>

                    <div class="detail">
                        <span class="detail-icon"><i class="bi bi-geo-alt"></i></span>
                        <div class="detail-body">
                            <div class="detail-label">Address</div>
                            <div class="detail-value {{ $company->address ? '' : 'muted' }}">{{ $company->address ?: 'Not set' }}</div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <script>
        (() => {
            document.querySelectorAll('[data-copy]').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const icon = btn.querySelector('i');
                    try {
                        await navigator.clipboard.writeText(btn.dataset.copy);
                        icon.className = 'bi bi-check-lg';
                        btn.title = 'Copied';
                        setTimeout(() => { icon.className = 'bi bi-copy'; btn.title = 'Copy company ID'; }, 1500);
                    } catch (e) { /* clipboard unavailable */ }
                });
            });
        })();
    </script>
@endsection