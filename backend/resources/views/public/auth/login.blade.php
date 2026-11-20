@extends('layouts.public')

@section('title', 'Sign in | '.config('app.name'))

@section('content')
    <div class="auth-shell">
        <div class="card auth-card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <h1 class="h3 fw-bold mb-1">Welcome back</h1>
                <p class="text-secondary mb-4">Sign in to manage your profile and applications.</p>

                @if (request()->boolean('verified'))
                    <div class="alert alert-success" role="alert">
                        Your email address has been verified. You can sign in now.
                    </div>
                @endif

                @if (request()->boolean('reset'))
                    <div class="alert alert-success" role="alert">
                        Your password has been reset. Sign in with your new password.
                    </div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-medium" for="email">Email address</label>
                        <input
                            class="form-control @error('email') is-invalid @enderror"
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            autocomplete="email"
                            placeholder="you@example.com"
                            required
                            autofocus
                        >
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <label class="form-label fw-medium" for="password">Password</label>
                            <a class="small" href="{{ route('password.request') }}">Forgot password?</a>
                        </div>
                        <input
                            class="form-control @error('password') is-invalid @enderror"
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
                        <label class="form-check-label" for="remember">Keep me signed in</label>
                    </div>

                    <button class="btn btn-primary w-100 py-2" type="submit">Sign in</button>
                </form>

                <p class="text-center text-secondary mt-4 mb-0">
                    New to Maximus? <a href="{{ route('register') }}">Create an account</a>
                </p>
            </div>
        </div>
    </div>
@endsection
