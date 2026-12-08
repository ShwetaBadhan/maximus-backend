@php
    $can = fn($permissions) => collect((array) $permissions)
        ->contains(fn($permission) => auth()->user()?->can($permission));

    $groups = [
        'Recruitment' => [
            ['admin.companies.index', ['companies.view'], 'bi-building', 'Company Management'],
            ['admin.jobs.index', ['jobs.view', 'jobs.manage'], 'bi-briefcase', 'Job Management'],
            ['admin.applications.index', ['applications.view', 'applications.manage'], 'bi-file-earmark-text', 'Application Management'],
            ['admin.interviews.index', ['interviews.view', 'interviews.manage'], 'bi-calendar-event', 'Interview Management'],
        ],
        'Candidate Management' => [
            ['admin.candidates.index', ['candidates.view', 'candidates.manage'], 'bi-people', 'Candidates'],
            ['admin.candidates.import', ['candidates.import', 'candidates.create', 'candidates.manage'], 'bi-file-earmark-arrow-up', 'Candidate Import'],
        ],
        'Administration' => [
            ['admin.users.index', ['users.view', 'admins.manage'], 'bi-person-gear', 'User Management'],
            ['admin.roles.index', ['roles.view'], 'bi-shield-lock', 'Roles'],
            ['admin.permissions.index', ['permissions.view'], 'bi-key', 'Permissions'],
            ['admin.audit-logs.index', ['settings.view', 'settings.manage'], 'bi-clock-history', 'Audit Logs'],
        ],
        'Content' => [
            ['admin.cms.index', ['cms.view', 'cms.manage'], 'bi-layout-text-window', 'CMS'],
            ['admin.communications.index', ['communications.view'], 'bi-envelope-paper', 'Communications'],
            ['admin.email-logs.index', ['email_logs.view'], 'bi-envelope-check', 'Email Logs'],
            ['admin.email-templates.index', ['email_templates.view', 'email_templates.manage'], 'bi-envelope-gear', 'Email Templates'],
        ],
        'Insights & Configuration' => [
            ['admin.reports.index', ['reports.view'], 'bi-graph-up', 'Reports'],
            ['admin.settings.index', ['settings.view', 'settings.manage'], 'bi-gear', 'Settings'],
        ],
    ];

    $isActive = fn(string $routeName): bool => request()->routeIs(str_replace('.index', '.*', $routeName));
@endphp

<style>
    aside.admin-sidebar {
        overflow-y: auto;
        overflow-x: hidden;
        background: linear-gradient(180deg, #0d2260 0%, #0a1a4a 100%);
        color: rgba(255, 255, 255, .74);
        border-right: 1px solid rgba(255, 255, 255, .06);
        font-family: "Manrope", "Segoe UI", system-ui, -apple-system, sans-serif;
        scrollbar-width: thin;
        scrollbar-color: rgba(255, 255, 255, .2) transparent;
    }

    aside.admin-sidebar::-webkit-scrollbar {
        width: 6px;
    }

    aside.admin-sidebar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, .18);
        border-radius: 999px;
    }

    /* ---------- Brand ---------- */
    aside.admin-sidebar .admin-brand {
        position: sticky;
        top: 0;
        z-index: 2;
        display: flex;
        align-items: center;
        gap: .75rem;
        min-height: 4rem;
        padding: .75rem 1.25rem;
        background: #0d2260;
        border-bottom: 1px solid rgba(255, 255, 255, .08);
        color: #fff;
        text-decoration: none;
    }

    aside.admin-sidebar .admin-brand-mark {
        flex: none;
        width: 2.2rem;
        height: 2.2rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: .6rem;
        background: #84cc16;
        color: #0b1e5b;
        font-size: 1.05rem;
        font-weight: 800;
    }

    aside.admin-sidebar .admin-brand-text {
        min-width: 0;
        line-height: 1.2;
    }

    aside.admin-sidebar .admin-brand-name {
        display: block;
        font-size: .95rem;
        font-weight: 700;
        letter-spacing: -.01em;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    aside.admin-sidebar .admin-brand-sub {
        display: block;
        font-size: .72rem;
        color: rgba(255, 255, 255, .55);
    }

    /* ---------- Navigation ---------- */
    aside.admin-sidebar .admin-nav {
        padding: 1rem .75rem 1.5rem;
    }

    aside.admin-sidebar .admin-nav-label {
        margin: 1.35rem 0 .4rem;
        padding: 0 .75rem;
        font-size: .75rem;
        font-weight: 600;
        letter-spacing: .01em;
        text-transform: none;
        color: rgba(255, 255, 255, .45);
    }

    aside.admin-sidebar .admin-nav>.nav-link:first-child {
        margin-top: 0;
    }

    aside.admin-sidebar .admin-nav .nav-link {
        position: relative;
        display: flex;
        align-items: center;
        gap: .75rem;
        margin-bottom: 2px;
        padding: .55rem .75rem;
        border-radius: .6rem;
        font-size: .875rem;
        font-weight: 500;
        line-height: 1.3;
        color: rgba(255, 255, 255, .74);
        text-decoration: none;
        transition: background-color .15s, color .15s;
    }

    aside.admin-sidebar .admin-nav .nav-link i {
        flex: none;
        width: 1.25rem;
        font-size: 1.05rem;
        text-align: center;
        color: rgba(255, 255, 255, .55);
        transition: color .15s;
    }

    aside.admin-sidebar .admin-nav .nav-link:hover {
        background: rgba(255, 255, 255, .07);
        color: #fff;
    }

    aside.admin-sidebar .admin-nav .nav-link:hover i {
        color: rgba(255, 255, 255, .85);
    }

    aside.admin-sidebar .admin-nav .nav-link.active {
        background: rgba(255, 255, 255, .12);
        color: #fff;
        font-weight: 600;
    }

    aside.admin-sidebar .admin-nav .nav-link.active i {
        color: #a3e635;
    }

    aside.admin-sidebar .admin-nav .nav-link.active::before {
        content: "";
        position: absolute;
        left: -.75rem;
        top: 22%;
        bottom: 22%;
        width: 3px;
        border-radius: 0 3px 3px 0;
        background: #84cc16;
    }

    aside.admin-sidebar .admin-nav .nav-link:focus-visible,
    aside.admin-sidebar .admin-brand:focus-visible {
        outline: 2px solid #a3e635;
        outline-offset: -2px;
    }

    @media (prefers-reduced-motion: reduce) {
        aside.admin-sidebar * {
            transition: none !important;
        }
    }
</style>

<aside class="admin-sidebar" id="adminSidebar" aria-label="Main navigation">
    <a class="admin-brand" href="{{ route('admin.dashboard') }}">
        <span class="admin-brand-mark" aria-hidden="true">M</span>
        <span class="admin-brand-text">
            <span class="admin-brand-name">{{ config('app.name') }}</span>
            <span class="admin-brand-sub">Admin</span>
        </span>
    </a>

    <nav class="admin-nav">
        @if (auth()->user()?->can('dashboard.view'))
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page"
                @endif>
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        @endif

        @foreach ($groups as $label => $items)
            @php $visible = collect($items)->contains(fn($item) => \Illuminate\Support\Facades\Route::has($item[0]) && $can($item[1])); @endphp
            @if ($visible)
                <div class="admin-nav-label">{{ $label }}</div>
                @foreach ($items as [$routeName, $permissions, $icon, $text])
                    @if (\Illuminate\Support\Facades\Route::has($routeName) && $can($permissions))
                        @php $active = $isActive($routeName); @endphp
                        <a class="nav-link {{ $active ? 'active' : '' }}" href="{{ route($routeName) }}" @if ($active)
                        aria-current="page" @endif>
                            <i class="bi {{ $icon }}"></i>
                            <span>{{ $text }}</span>
                        </a>
                    @endif
                @endforeach
            @endif
        @endforeach
    </nav>
</aside>