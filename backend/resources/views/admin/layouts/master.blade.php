<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') | {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --admin-primary: #1d4ed8;
            --admin-primary-dark: #1e3a8a;
            --admin-sidebar: #0f172a;
            --admin-lime: #84cc16;
        }
        body { background: #f1f5f9; color: #0f172a; }
        .admin-shell { min-height: 100vh; }
        .admin-sidebar {
            width: 260px;
            background: var(--admin-sidebar);
            color: #cbd5e1;
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 1040;
            overflow-y: auto;
            transition: transform .2s ease;
        }
        .admin-brand {
            display: flex; align-items: center; gap: .75rem;
            padding: 1.15rem 1.25rem; color: #fff; text-decoration: none;
            border-bottom: 1px solid rgba(255,255,255,.08);
        }
        .admin-brand-mark {
            width: 36px; height: 36px; border-radius: 10px; background: var(--admin-lime);
            color: var(--admin-primary-dark); display: inline-flex; align-items: center;
            justify-content: center; font-weight: 800;
        }
        .admin-nav { padding: .75rem; padding-bottom: 2rem; }
        .admin-nav .nav-link {
            color: #cbd5e1; border-radius: .55rem; padding: .55rem .75rem;
            display: flex; align-items: center; gap: .65rem; font-size: .925rem;
        }
        .admin-nav .nav-link:hover { color: #fff; background: rgba(255,255,255,.08); }
        .admin-nav .nav-link.active { color: #0f172a; background: var(--admin-lime); font-weight: 600; }
        .admin-nav-label {
            padding: .85rem .75rem .35rem; font-size: .7rem; letter-spacing: .08em;
            text-transform: uppercase; color: #64748b;
        }
        .admin-main { margin-left: 260px; min-height: 100vh; }
        .admin-topbar {
            background: #fff; border-bottom: 1px solid #e2e8f0;
            padding: .85rem 1.25rem; position: sticky; top: 0; z-index: 1030;
        }
        .admin-content { padding: 1.5rem; }
        .card { border-color: #e2e8f0; box-shadow: 0 1px 2px rgba(15,23,42,.04); }
        .table > :not(caption) > * > * { padding: .65rem .75rem; }
        .stat-card { border-left: 4px solid var(--admin-primary); }
        .badge-soft { background: #e0e7ff; color: #3730a3; }
        .pagination { margin-bottom: 0; }
        .required::after { content: " *"; color: #dc3545; }
        .admin-table-wrap { overflow-x: auto; }
        .admin-table th { white-space: nowrap; font-size: .8rem; text-transform: uppercase; letter-spacing: .04em; color: #64748b; }
        @media (max-width: 991.98px) {
            .admin-sidebar { transform: translateX(-100%); }
            .admin-sidebar.show { transform: translateX(0); }
            .admin-main { margin-left: 0; }
        }
         .admin-topbar {
        position: sticky;
        top: 0;
        z-index: 1020;
        min-height: 4rem;
        padding: .5rem 1.25rem;
        background: rgba(255, 255, 255, .88);
        -webkit-backdrop-filter: saturate(180%) blur(10px);
                backdrop-filter: saturate(180%) blur(10px);
        border-bottom: 1px solid #e5e9f0;
        font-family: "Manrope", "Segoe UI", system-ui, -apple-system, sans-serif;
    }

    .admin-topbar .tb-toggle {
        width: 2.5rem;
        height: 2.5rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        border: 1px solid #e5e9f0;
        border-radius: .65rem;
        background: #fff;
        color: #334155;
        font-size: 1.25rem;
        transition: background-color .15s, border-color .15s;
    }

    .admin-topbar .tb-toggle:hover { background: #f1f5f9; border-color: #d3dbe6; }

    .admin-topbar .tb-title {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 700;
        line-height: 1.25;
        letter-spacing: -.015em;
        color: #0f172a;
    }

    .admin-topbar .tb-sub {
        max-width: 38rem;
        margin: 0;
        font-size: .8rem;
        line-height: 1.3;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .admin-topbar .tb-site {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        padding: .45rem .8rem;
        border: 1px solid #e5e9f0;
        border-radius: .65rem;
        background: #fff;
        color: #334155;
        font-size: .84rem;
        font-weight: 600;
        text-decoration: none;
        transition: background-color .15s, border-color .15s, color .15s;
    }

    .admin-topbar .tb-site:hover { background: #eff4ff; border-color: #c7d6fb; color: #1d4ed8; }

    .admin-topbar .tb-divider { width: 1px; height: 1.75rem; background: #e5e9f0; }

    .admin-topbar .tb-user {
        display: inline-flex;
        align-items: center;
        gap: .65rem;
        padding: .3rem .55rem .3rem .3rem;
        border: 1px solid transparent;
        border-radius: 999px;
        background: transparent;
        text-align: left;
        transition: background-color .15s, border-color .15s;
    }

    .admin-topbar .tb-user:hover,
    .admin-topbar .tb-user[aria-expanded="true"] { background: #f1f5f9; border-color: #e5e9f0; }

    .admin-topbar .tb-avatar {
        flex: none;
        width: 2.15rem;
        height: 2.15rem;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: linear-gradient(135deg, #1e3a8a, #1d4ed8);
        color: #fff;
        font-size: .76rem;
        font-weight: 700;
    }

    .admin-topbar .tb-user-name { font-size: .84rem; font-weight: 700; line-height: 1.2; color: #0f172a; }
    .admin-topbar .tb-user-role { font-size: .73rem; line-height: 1.2; color: #64748b; }
    .admin-topbar .tb-chevron { font-size: .7rem; color: #94a3b8; }
    .admin-topbar .tb-user::after { display: none; }

    .admin-topbar .tb-menu {
        min-width: 15.5rem;
        padding: .5rem;
        border: 1px solid #e5e9f0;
        border-radius: .85rem;
        box-shadow: 0 18px 40px -16px rgba(15, 23, 42, .3);
        font-size: .86rem;
    }

    .admin-topbar .tb-menu-head { padding: .55rem .6rem .65rem; }
    .admin-topbar .tb-menu-head .n { font-weight: 700; color: #0f172a; }
    .admin-topbar .tb-menu-head .e { font-size: .78rem; color: #64748b; word-break: break-all; }

    .admin-topbar .tb-menu .dropdown-item {
        display: flex;
        align-items: center;
        gap: .6rem;
        padding: .5rem .6rem;
        border-radius: .55rem;
        font-weight: 600;
        color: #334155;
    }

    .admin-topbar .tb-menu .dropdown-item:hover { background: #f1f5f9; }
    .admin-topbar .tb-menu .dropdown-item.danger { color: #b91c1c; }
    .admin-topbar .tb-menu .dropdown-item.danger:hover { background: #fef2f2; }

    .admin-topbar .tb-toggle:focus-visible,
    .admin-topbar .tb-site:focus-visible,
    .admin-topbar .tb-user:focus-visible,
    .admin-topbar .tb-menu .dropdown-item:focus-visible {
        outline: 3px solid rgba(29, 78, 216, .35);
        outline-offset: 2px;
    }

    @media (max-width: 575.98px) {
        .admin-topbar { padding: .5rem .85rem; }
        .admin-topbar .tb-sub { display: none; }
    }

    @media (prefers-reduced-motion: reduce) {
        .admin-topbar * { transition: none !important; }
    }
    </style>
    @stack('styles')
</head>
<body>
<div class="admin-shell">
    @include('admin.layouts.sidebar')

    <div class="admin-main">
        @include('admin.layouts.header')

        <main class="admin-content">
            @include('admin.partials.flash')
            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@include('admin.partials.searchable-select')
<script>
    document.getElementById('sidebarToggle')?.addEventListener('click', function () {
        document.getElementById('adminSidebar')?.classList.toggle('show');
    });
    document.addEventListener('submit', function (event) {
        const form = event.target;
        const message = form.getAttribute('data-confirm');
        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });
</script>
@stack('scripts')
</body>
</html>
