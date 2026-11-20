@extends('layouts.public')

@section('title', 'Forgot password | '.config('app.name'))

@section('content')
    <div class="auth-shell">
        <div class="card auth-card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <h1 class="h3 fw-bold mb-1">Forgot your password?</h1>
                <p class="text-secondary mb-4">Enter your email address and we will send you a link to reset it.</p>

                <form method="POST" action="{{ route('password.email') }}" novalidate>
                    @csrf

                    <div class="mb-4">
                        <label class="form-label fw-medium" for="email">Email address</label>
                        <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <button class="btn btn-primary w-100 py-2" type="submit">Send reset link</button>
                </form>

                <p class="text-center text-secondary mt-4 mb-0">
                    <a href="{{ route('login') }}">Back to sign in</a>
                </p>
            </div>
        </div>
    </div>
@endsection
