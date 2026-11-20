<aside class="admin-sidebar" id="adminSidebar">
    <a class="admin-brand" href="{{ route('admin.dashboard') }}">
        <span class="admin-brand-mark">M</span>
        <span class="fw-semibold">{{ config('app.name') }} Admin</span>
    </a>
    <nav class="admin-nav">
        @if (auth()->user()?->can('dashboard.view'))
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        @endif

        @php
            $can = fn ($permissions) => collect((array) $permissions)
                ->contains(fn ($permission) => auth()->user()?->can($permission));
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
        @endphp

        @foreach ($groups as $label => $items)
            @php $visible = collect($items)->contains(fn ($item) => $can($item[1])); @endphp
            @if ($visible)
                <div class="admin-nav-label">{{ $label }}</div>
                @foreach ($items as [$routeName, $permissions, $icon, $text])
                    @if (\Illuminate\Support\Facades\Route::has($routeName) && $can($permissions))
                        <a class="nav-link {{ request()->routeIs(str_replace('.index', '.*', $routeName)) ? 'active' : '' }}" href="{{ route($routeName) }}">
                            <i class="bi {{ $icon }}"></i> {{ $text }}
                        </a>
                    @endif
                @endforeach
            @endif
        @endforeach
    </nav>
</aside>
