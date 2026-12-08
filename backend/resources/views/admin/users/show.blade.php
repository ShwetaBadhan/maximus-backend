@extends('admin.layouts.master')

@section('title', $user->name)
@section('heading', $user->name)
@section('subheading', 'Administrator profile and access summary')

@section('content')
    @php
        use Illuminate\Support\Js;
        use Illuminate\Support\Str;

        $initials = Str::of($user->name)->squish()->explode(' ')->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('') ?: '?';
        $isActive = $user->account_status?->value === 'active';
        $canEdit = auth()->user()?->can('users.edit');
        $canDelete = auth()->user()?->can('users.delete');
        $roleCount = $user->roles->count();
    @endphp

    <style>
        .us {
            --s-blue: #1d4ed8;
            --s-blue-dark: #1e3a8a;
            --s-green: #65a30d;
            --s-ink: #0f172a;
            --s-text: #334155;
            --s-muted: #64748b;
            --s-line: #e5e9f0;
            --s-soft: #f6f8fb;
            color: var(--s-text);
            font-variant-numeric: tabular-nums;
        }

        .us a { text-decoration: none; }

        .us .back { display: inline-flex; align-items: center; gap: .4rem; margin-bottom: 1rem; font-size: .85rem; font-weight: 600; color: var(--s-muted); }
        .us .back:hover { color: var(--s-blue); }

        /* ---------- Panels ---------- */
        .us .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--s-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); overflow: hidden; }
        .us .panel-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.05rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .us .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--s-ink); }
        .us .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--s-muted); }
        .us .panel-body { padding: 1.35rem; }
        .us .panel-body.flush { padding: 0; }

        /* ---------- Hero ---------- */
        .us .hero-banner { position: relative; height: 6.5rem; background: radial-gradient(520px 200px at 100% 0%, rgba(37, 99, 235, .6), transparent 65%), linear-gradient(135deg, #0b1e5b, #1e3a8a); }
        .us .hero-banner::after { content: ""; position: absolute; inset: 0; background-image: linear-gradient(rgba(255, 255, 255, .05) 1px, transparent 1px), linear-gradient(90deg, rgba(255, 255, 255, .05) 1px, transparent 1px); background-size: 36px 36px; -webkit-mask-image: linear-gradient(to right, transparent, #000 80%); mask-image: linear-gradient(to right, transparent, #000 80%); }

        .us .hero-main { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; padding: 0 1.5rem 1.35rem; }
        .us .hero-id { display: flex; align-items: flex-end; gap: 1.1rem; min-width: 0; }

        .us .hero-avatar { flex: none; display: grid; place-items: center; width: 5.5rem; height: 5.5rem; margin-top: -2.75rem; border: 4px solid #fff; border-radius: 50%; background: linear-gradient(135deg, #1e3a8a, #1d4ed8); color: #fff; font-size: 1.7rem; font-weight: 800; box-shadow: 0 8px 20px -10px rgba(15, 23, 42, .45); position: relative; z-index: 1; }

        .us .hero-name { margin: 0 0 .25rem; font-size: 1.5rem; font-weight: 800; letter-spacing: -.025em; line-height: 1.2; color: var(--s-ink); }
        .us .hero-line { display: flex; flex-wrap: wrap; gap: .15rem 1.1rem; font-size: .84rem; color: var(--s-muted); }
        .us .hero-line i { margin-right: .3rem; }
        .us .hero-badges { display: flex; flex-wrap: wrap; gap: .45rem; margin-top: .6rem; }

        .us .hero-actions { display: flex; flex-wrap: wrap; gap: .5rem; }
        .us .hero-actions form { margin: 0; }

        .us .btn-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.5rem; padding: 0 1.05rem; border: 1px solid var(--s-line); border-radius: .65rem; background: #fff; color: var(--s-text); font-size: .86rem; font-weight: 700; white-space: nowrap; transition: background-color .15s, border-color .15s, color .15s; }
        .us .btn-x:hover { background: var(--s-soft); border-color: #d3dbe6; color: var(--s-ink); }
        .us .btn-x.primary { border-color: var(--s-blue); background: var(--s-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .us .btn-x.primary:hover { background: var(--s-blue-dark); border-color: var(--s-blue-dark); color: #fff; }
        .us .btn-x.danger { color: #b91c1c; }
        .us .btn-x.danger:hover { background: #fef2f2; border-color: #fcd5d5; color: #991b1b; }
        .us .btn-x.warn { color: #b45309; }
        .us .btn-x.warn:hover { background: #fffbeb; border-color: #fcd9a0; color: #92400e; }
        .us .btn-x.success { color: #3f6212; }
        .us .btn-x.success:hover { background: #f4fbe4; border-color: #d3eaa5; }
        .us .btn-x.block { width: 100%; }

        /* ---------- Stats ---------- */
        .us .stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); border-top: 1px solid #eef1f6; }
        .us .stat { display: flex; align-items: center; gap: .85rem; padding: 1rem 1.4rem; min-width: 0; }
        .us .stat + .stat { border-left: 1px solid #eef1f6; }
        .us .stat-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--s-blue); font-size: 1.05rem; }
        .us .stat:nth-child(2) .stat-icon { background: #ecfccb; color: #4d7c0f; }
        .us .stat:nth-child(3) .stat-icon { background: #e0f2fe; color: #0369a1; }
        .us .stat:nth-child(4) .stat-icon { background: #eef2f7; color: #475569; }
        .us .stat-value { font-size: 1.2rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.1; color: var(--s-ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .us .stat-value.small { font-size: .95rem; padding-top: .2rem; }
        .us .stat-label { font-size: .76rem; color: var(--s-muted); }

        @media (max-width: 991.98px) {
            .us .stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .us .stat:nth-child(3) { border-left: 0; }
            .us .stat:nth-child(n+3) { border-top: 1px solid #eef1f6; }
        }

        @media (max-width: 575.98px) {
            .us .hero-id { flex-direction: column; align-items: flex-start; gap: .6rem; }
            .us .stats { grid-template-columns: 1fr; }
            .us .stat + .stat { border-left: 0; border-top: 1px solid #eef1f6; }
        }

        /* ---------- Details ---------- */
        .us .kv { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; padding: .85rem 1.35rem; border-top: 1px solid #eef1f6; font-size: .86rem; }
        .us .kv:first-child { border-top: 0; }
        .us .kv .k { flex: none; color: var(--s-muted); }
        .us .kv .v { min-width: 0; font-weight: 600; text-align: right; color: var(--s-ink); word-break: break-word; }
        .us .muted { font-weight: 500; color: #94a3b8; }

        /* ---------- Roles ---------- */
        .us .role-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .6rem; }
        .us .role { display: flex; align-items: center; gap: .7rem; padding: .7rem .9rem; border: 1px solid #c7d6fb; border-radius: .75rem; background: #f5f8ff; }
        .us .role-icon { flex: none; width: 2rem; height: 2rem; display: grid; place-items: center; border-radius: .55rem; background: #e3ebff; color: var(--s-blue); font-size: .95rem; }
        .us .role-name { font-size: .86rem; font-weight: 700; color: var(--s-ink); word-break: break-word; }
        .us .empty-note { padding: 1.5rem 1.35rem; text-align: center; font-size: .86rem; color: var(--s-muted); }

        @media (max-width: 575.98px) { .us .role-grid { grid-template-columns: 1fr; } }

        /* ---------- Quick actions ---------- */
        .us .state-note { display: flex; align-items: flex-start; gap: .65rem; margin-bottom: 1rem; padding: .8rem .95rem; border-radius: .75rem; font-size: .84rem; line-height: 1.5; }
        .us .state-note .bi { margin-top: .15rem; }
        .us .state-note.active { background: #f4fbe4; color: #3f6212; }
        .us .state-note.suspended { background: #fffbeb; color: #92400e; }

        .us .back:focus-visible,
        .us .btn-x:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        @media (prefers-reduced-motion: reduce) { .us * { transition: none !important; } }
    </style>

    <div class="us">
        <a class="back" href="{{ route('admin.users.index') }}"><i class="bi bi-arrow-left"></i> Back to administrators</a>

        {{-- ============ Hero ============ --}}
        <section class="panel">
            <div class="hero-banner" aria-hidden="true"></div>

            <div class="hero-main">
                <div class="hero-id">
                    <span class="hero-avatar" aria-hidden="true">{{ $initials }}</span>

                    <div style="min-width:0" class="pt-3">
                        <h2 class="hero-name">{{ $user->name }}</h2>
                        <div class="hero-line">
                            <span><i class="bi bi-envelope"></i>{{ $user->email }}</span>
                            <span><i class="bi bi-telephone"></i>{{ $user->phone ?: 'No phone' }}</span>
                        </div>

                        <div class="hero-badges">
                            <x-admin.badge :status="$user->account_status?->value" :value="ucfirst($user->account_status?->value ?: 'unknown')" />
                            @if ($user->trashed())
                                <x-admin.badge value="Deleted" tone="danger" />
                            @endif
                        </div>
                    </div>
                </div>

                <div class="hero-actions">
                    @if ($canEdit)
                        <a class="btn-x primary" href="{{ route('admin.users.edit', $user) }}"><i class="bi bi-pencil"></i> Edit administrator</a>
                    @endif

                    @if ($canDelete)
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm({{ Js::from('Delete '.$user->name.'?') }})">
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
                    <div><div class="stat-value">{{ number_format($user->jobsCreated_count ?? 0) }}</div><div class="stat-label">Jobs created</div></div>
                </div>
                <div class="stat">
                    <span class="stat-icon"><i class="bi bi-file-earmark-check"></i></span>
                    <div><div class="stat-value">{{ number_format($user->reviews_count ?? 0) }}</div><div class="stat-label">Applications reviewed</div></div>
                </div>
                <div class="stat">
                    <span class="stat-icon"><i class="bi bi-shield-check"></i></span>
                    <div><div class="stat-value">{{ number_format($roleCount) }}</div><div class="stat-label">{{ Str::plural('Role', $roleCount) }} assigned</div></div>
                </div>
                <div class="stat">
                    <span class="stat-icon"><i class="bi bi-clock-history"></i></span>
                    <div>
                        <div class="stat-value small" title="{{ $user->last_login_at?->format('M j, Y g:i A') }}">{{ $user->last_login_at?->diffForHumans() ?: 'Never' }}</div>
                        <div class="stat-label">Last login</div>
                    </div>
                </div>
            </div>
        </section>

        <div class="row g-3">
            {{-- =================== Main column =================== --}}
            <div class="col-lg-7">
                <section class="panel">
                    <header class="panel-head"><h2 class="panel-title">Account details</h2></header>

                    <div class="panel-body flush">
                        <div class="kv"><span class="k">Status</span><span class="v"><x-admin.badge :status="$user->account_status?->value" :value="ucfirst($user->account_status?->value ?: 'unknown')" /></span></div>
                        <div class="kv"><span class="k">Email</span><span class="v">{{ $user->email }}</span></div>
                        <div class="kv"><span class="k">Phone</span><span class="v {{ $user->phone ? '' : 'muted' }}">{{ $user->phone ?: 'Not set' }}</span></div>
                        <div class="kv"><span class="k">Last login</span><span class="v {{ $user->last_login_at ? '' : 'muted' }}">{{ $user->last_login_at?->format('M j, Y g:i A') ?: 'Never' }}</span></div>
                        <div class="kv"><span class="k">Created</span><span class="v">{{ $user->created_at?->format('M j, Y') }}</span></div>
                        <div class="kv"><span class="k">Deleted</span><span class="v {{ $user->deleted_at ? '' : 'muted' }}">{{ $user->deleted_at?->format('M j, Y') ?: 'No' }}</span></div>
                    </div>
                </section>

                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Assigned roles</h2>
                            <p class="panel-sub">Permissions are inherited from these roles</p>
                        </div>
                    </header>

                    @if ($roleCount)
                        <div class="panel-body">
                            <div class="role-grid">
                                @foreach ($user->roles as $role)
                                    <div class="role">
                                        <span class="role-icon"><i class="bi bi-shield-check"></i></span>
                                        <span class="role-name">{{ $role->name }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="empty-note">This administrator has no assigned roles.</div>
                    @endif
                </section>
            </div>

            {{-- =================== Side column =================== --}}
            <div class="col-lg-5">
                @if ($canEdit)
                    <section class="panel">
                        <header class="panel-head">
                            <div>
                                <h2 class="panel-title">Quick actions</h2>
                                <p class="panel-sub">Control whether this account can sign in</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="state-note {{ $isActive ? 'active' : 'suspended' }}">
                                <i class="bi {{ $isActive ? 'bi-check-circle' : 'bi-pause-circle' }}"></i>
                                <span>{{ $isActive ? 'This account is active and can sign in.' : 'This account is not active, so it cannot sign in.' }}</span>
                            </div>

                            <form method="POST" action="{{ route('admin.users.status', $user) }}">
                                @csrf
                                <input name="status" type="hidden" value="{{ $isActive ? 'suspended' : 'active' }}">
                                <button class="btn-x block {{ $isActive ? 'warn' : 'success' }}" type="submit">
                                    <i class="bi {{ $isActive ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                    {{ $isActive ? 'Suspend this account' : 'Activate this account' }}
                                </button>
                            </form>
                        </div>
                    </section>
                @endif

                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Activity summary</h2>
                            <p class="panel-sub">What this administrator has done</p>
                        </div>
                    </header>

                    <div class="panel-body flush">
                        <div class="kv"><span class="k">Jobs created</span><span class="v">{{ number_format($user->jobsCreated_count ?? 0) }}</span></div>
                        <div class="kv"><span class="k">Applications reviewed</span><span class="v">{{ number_format($user->reviews_count ?? 0) }}</span></div>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection