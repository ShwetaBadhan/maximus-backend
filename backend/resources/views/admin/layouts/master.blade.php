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
