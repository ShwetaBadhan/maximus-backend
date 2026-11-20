<header class="admin-topbar d-flex align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-2">
        <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" id="sidebarToggle" aria-label="Toggle navigation">
            <i class="bi bi-list"></i>
        </button>
        <div>
            <div class="fw-semibold">@yield('heading', 'Admin')</div>
            <div class="small text-secondary">@yield('subheading', '')</div>
        </div>
    </div>
    <div class="d-flex align-items-center gap-3">
        <a class="d-none d-md-inline small text-decoration-none" href="{{ url('/') }}" target="_blank" rel="noopener">
            <i class="bi bi-box-arrow-up-right"></i> Public site
        </a>
        <div class="text-end small">
            <div class="fw-semibold">{{ auth()->user()?->name }}</div>
            <div class="text-secondary">{{ auth()->user()?->email }}</div>
        </div>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button class="btn btn-sm btn-outline-danger" type="submit">
                <i class="bi bi-box-arrow-right"></i> Sign out
            </button>
        </form>
    </div>
</header>
