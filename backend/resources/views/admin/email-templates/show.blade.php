@extends('admin.layouts.master')

@section('title', 'Email Template: '.$template->label)
@section('heading', $template->label)
@section('subheading', 'Template details and placeholder preview')

@section('content')
    <style>
        .pf {
            --f-blue: #1d4ed8;
            --f-blue-dark: #1e3a8a;
            --f-green: #65a30d;
            --f-ink: #0f172a;
            --f-text: #334155;
            --f-muted: #64748b;
            --f-line: #e5e9f0;
            --f-soft: #f6f8fb;
            --f-danger: #dc2626;
            color: var(--f-text);
        }
        .pf a { text-decoration: none; }
        .pf .back { display: inline-flex; align-items: center; gap: .4rem; margin-bottom: 1rem; font-size: .85rem; font-weight: 600; color: var(--f-muted); }
        .pf .back:hover { color: var(--f-blue); }

        /* Panels */
        .pf .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .pf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .pf .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
        .pf .panel-icon.danger { background: #fee2e2; color: #991b1b; }
        .pf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .pf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .pf .panel-body { padding: 1.35rem; }

        /* Key-Value List */
        .pf .kv { margin: 0; padding: 0; }
        .pf .kv-row { display: grid; grid-template-columns: 8rem 1fr; gap: 1rem; padding: .85rem 0; border-top: 1px solid #f1f4f8; align-items: flex-start; }
        .pf .kv-row:first-child { border-top: 0; padding-top: 0; }
        .pf .kv-row:last-child { padding-bottom: 0; }
        .pf .kv-key { font-size: .82rem; font-weight: 600; color: var(--f-muted); }
        .pf .kv-val { font-size: .9rem; color: var(--f-ink); word-break: break-word; }
        .pf .kv-val code { padding: .15rem .45rem; border-radius: .35rem; background: var(--f-soft); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .82rem; color: var(--f-ink); font-weight: 600; }

        /* Meta Block */
        .pf .meta-block { margin: 0; padding: 1rem 1.1rem; border-radius: .7rem; background: var(--f-soft); border: 1px solid var(--f-line); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .85rem; line-height: 1.6; color: var(--f-ink); white-space: pre-wrap; word-break: break-word; }

        /* Badges */
        .pf .badge-x { display: inline-flex; align-items: center; gap: .3rem; padding: .2rem .55rem; border-radius: .45rem; font-size: .76rem; font-weight: 700; }
        .pf .badge-x.success { background: #ecfccb; color: #3f6212; }
        .pf .badge-x.secondary { background: #f1f5f9; color: #475569; }

        /* Tokens */
        .pf .token-badge { display: inline-flex; align-items: center; padding: .25rem .6rem; border-radius: .45rem; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .78rem; font-weight: 600; transition: all .15s; }
        .pf .token-badge.detected { background: #ecfccb; color: #3f6212; }
        .pf .token-badge.missing { background: var(--f-soft); color: var(--f-muted); border: 1px solid var(--f-line); }

        /* Buttons */
        .pf .btn-primary-x, .pf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.3rem; border-radius: .65rem; font-size: .9rem; font-weight: 700; transition: all .15s; border: 0; cursor: pointer; }
        .pf .btn-primary-x { background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .pf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .pf .btn-ghost-x { border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .pf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }
        .pf .btn-ghost-x.danger { color: var(--f-danger); border-color: #fecaca; }
        .pf .btn-ghost-x.danger:hover { background: #fef2f2; border-color: var(--f-danger); color: var(--f-danger); }

        .pf .back:focus-visible, .pf .btn-primary-x:focus-visible, .pf .btn-ghost-x:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }
        @media (prefers-reduced-motion: reduce) { .pf * { transition: none !important; } }
    </style>

    <div class="pf">
        <a class="back" href="{{ route('admin.email-templates.index') }}"><i class="bi bi-arrow-left"></i> Back to templates</a>

        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
                <div class="text-secondary">@yield('subheading')</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if (auth()->user()?->can('email_templates.edit') || auth()->user()?->can('email_templates.manage'))
                    <a class="btn-primary-x" href="{{ route('admin.email-templates.edit', $template) }}"><i class="bi bi-pencil"></i> Edit</a>
                @endif
                @if (auth()->user()?->can('email_templates.create') || auth()->user()?->can('email_templates.manage'))
                    <form method="POST" action="{{ route('admin.email-templates.duplicate', $template) }}">
                        @csrf
                        <button class="btn-ghost-x" type="submit"><i class="bi bi-files"></i> Duplicate</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="row g-3">
            {{-- =================== Left Column =================== --}}
            <div class="col-lg-8">
                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-envelope"></i></span>
                        <div>
                            <h2 class="panel-title">Subject and body</h2>
                            <p class="panel-sub">Stored template content</p>
                        </div>
                    </header>
                    <div class="panel-body">
                        <dl class="kv">
                            <div class="kv-row">
                                <dt class="kv-key">Subject</dt>
                                <dd class="kv-val">{{ $template->subject }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">Template key</dt>
                                <dd class="kv-val"><code>{{ $template->template_key }}</code></dd>
                            </div>
                        </dl>
                        
                        <div class="mt-4">
                            <div class="kv-key mb-2">Body</div>
                            <div class="meta-block">{{ $template->body }}</div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- =================== Right Column =================== --}}
            <div class="col-lg-4">
                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-info-circle"></i></span>
                        <div>
                            <h2 class="panel-title">Template details</h2>
                        </div>
                    </header>
                    <div class="panel-body">
                        <dl class="kv">
                            <div class="kv-row">
                                <dt class="kv-key">Status</dt>
                                <dd class="kv-val">
                                    <span class="badge-x {{ $template->is_active ? 'success' : 'secondary' }}">
                                        {{ $template->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">Created</dt>
                                <dd class="kv-val">{{ $template->created_at?->format('M j, Y H:i') ?? '—' }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">Updated</dt>
                                <dd class="kv-val">{{ $template->updated_at?->format('M j, Y H:i') ?? '—' }}</dd>
                            </div>
                        </dl>
                    </div>
                </section>

                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-braces"></i></span>
                        <div>
                            <h2 class="panel-title">Variables</h2>
                            <p class="panel-sub">Tokens detected in the subject and body</p>
                        </div>
                    </header>
                    <div class="panel-body">
                        @php
                            preg_match_all('/\{([a-z_]+)\}/', $template->subject.' '.$template->body, $matches);
                            $detected = array_values(array_unique($matches[1] ?? []));
                        @endphp
                        
                        <div class="kv-key mb-2">Detected tokens</div>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            @forelse ($detected as $token)
                                <span class="token-badge detected">{{ '{'.$token.'}' }}</span>
                            @empty
                                <span class="text-secondary" style="font-size: .84rem;">No tokens detected.</span>
                            @endforelse
                        </div>

                        <div class="kv-key mb-2">Available tokens</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($tokens as $token)
                                @if (in_array($token, $detected, true))
                                    <span class="token-badge detected">{{ '{'.$token.'}' }}</span>
                                @else
                                    <span class="token-badge missing">{{ '{'.$token.'}' }}</span>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </section>

                @if (auth()->user()?->can('email_templates.delete') || auth()->user()?->can('email_templates.manage'))
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon danger"><i class="bi bi-exclamation-triangle"></i></span>
                            <div>
                                <h2 class="panel-title" style="color: var(--f-danger);">Danger zone</h2>
                            </div>
                        </header>
                        <div class="panel-body">
                            <form method="POST" action="{{ route('admin.email-templates.destroy', $template) }}" onsubmit="return confirm('Delete this email template? This action cannot be undone.');">
                                @csrf
                                @method('DELETE')
                                <button class="btn-ghost-x danger" type="submit" style="width: 100%;"><i class="bi bi-trash"></i> Delete template</button>
                            </form>
                        </div>
                    </section>
                @endif
            </div>
        </div>
    </div>
@endsection