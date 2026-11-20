<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name').' | Careers & Recruitment')</title>
    <meta name="description" content="@yield('meta_description', 'Find your next role with trusted employers on '.config('app.name').'.')">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/site.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
@php($currentUser = auth()->user())
<div class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg bg-white border-bottom py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="{{ route('home') }}">
                <span class="brand-mark">M</span>
                <span>Maximus</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-controls="publicNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="publicNav">
                <div class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
                    <a class="nav-link {{ request()->routeIs('home', 'home.alias') ? 'text-primary-brand fw-medium' : 'text-secondary fw-medium' }}" href="{{ route('home') }}">Home</a>
                    <a class="nav-link {{ request()->routeIs('jobs.*') ? 'text-primary-brand fw-medium' : 'text-secondary fw-medium' }}" href="{{ route('jobs.index') }}">Find jobs</a>

                    @auth
                        @if ($currentUser?->isCandidate())
                            <a class="nav-link {{ request()->routeIs('applications.*') ? 'text-primary-brand fw-medium' : 'text-secondary fw-medium' }}" href="{{ route('applications.index') }}">My applications</a>
                            <a class="nav-link {{ request()->routeIs('profile.*') ? 'text-primary-brand fw-medium' : 'text-secondary fw-medium' }}" href="{{ route('profile.edit') }}">Profile</a>
                            <a class="nav-link {{ request()->routeIs('dashboard') ? 'text-primary-brand fw-medium' : 'text-secondary fw-medium' }}" href="{{ route('dashboard') }}">Dashboard</a>
                        @elseif ($currentUser?->isAdmin())
                            <a class="nav-link text-secondary fw-medium" href="{{ route('admin.dashboard') }}">Admin dashboard</a>
                        @endif

                        <span class="text-secondary d-none d-lg-inline small">{{ $currentUser?->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="btn btn-outline-secondary btn-sm" type="submit">Sign out</button>
                        </form>
                    @else
                        <a class="nav-link text-secondary fw-medium" href="{{ route('login') }}">Sign in</a>
                        <a class="btn btn-primary btn-sm px-3" href="{{ route('register') }}">Create account</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1">
        @include('public.partials.flash')
        @yield('content')
    </main>

    <footer class="site-footer py-4 mt-auto">
        <div class="container d-flex flex-column flex-md-row justify-content-between gap-3">
            <div>
                <div class="fw-semibold text-white mb-1">Maximus</div>
                <div class="small">Connecting talent with opportunity.</div>
            </div>
            <div class="d-flex gap-4 small align-items-center">
                <a href="{{ route('home') }}">Home</a>
                <a href="{{ route('jobs.index') }}">Find jobs</a>
                @guest
                    <a href="{{ route('login') }}">Sign in</a>
                    <a href="{{ route('register') }}">Create account</a>
                @endguest
            </div>
        </div>
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
