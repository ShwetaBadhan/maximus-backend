@php
    $user = auth()->user();
    $userName = $user?->name ?: 'Administrator';
    $userEmail = $user?->email;
    $userInitials = \Illuminate\Support\Str::of($userName)
        ->squish()
        ->explode(' ')
        ->take(2)
        ->map(fn ($part) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($part, 0, 1)))
        ->implode('');
@endphp


<header class="admin-topbar d-flex align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3 min-w-0">
        <button class="tb-toggle d-lg-none" type="button" id="sidebarToggle" aria-label="Toggle navigation">
            <i class="bi bi-list"></i>
        </button>

        <div class="min-w-0" style="min-width:0">
            <h1 class="tb-title">@yield('heading', 'Admin')</h1>
            @hasSection('subheading')
                <p class="tb-sub">@yield('subheading')</p>
            @endif
        </div>
    </div>

    <div class="d-flex align-items-center gap-3">
        <a class="tb-site d-none d-md-inline-flex" href="{{ url('/') }}" target="_blank" rel="noopener">
            <i class="bi bi-box-arrow-up-right"></i>
            <span>View public site</span>
        </a>

        <span class="tb-divider d-none d-md-block" aria-hidden="true"></span>

        <div class="dropdown">
            <button class="tb-user dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" aria-label="Account menu">
                <span class="tb-avatar" aria-hidden="true">{{ $userInitials }}</span>
                <span class="d-none d-sm-block">
                    <span class="tb-user-name d-block">{{ $userName }}</span>
                    <span class="tb-user-role d-block">Administrator</span>
                </span>
                <i class="bi bi-chevron-down tb-chevron d-none d-sm-inline" aria-hidden="true"></i>
            </button>

            <div class="dropdown-menu dropdown-menu-end tb-menu">
                <div class="tb-menu-head">
                    <div class="n">{{ $userName }}</div>
                    @if ($userEmail)
                        <div class="e">{{ $userEmail }}</div>
                    @endif
                </div>

                <div class="dropdown-divider my-1"></div>

                <a class="dropdown-item d-md-none" href="{{ url('/') }}" target="_blank" rel="noopener">
                    <i class="bi bi-box-arrow-up-right"></i> View public site
                </a>

                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="dropdown-item danger" type="submit">
                        <i class="bi bi-box-arrow-right"></i> Sign out
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>