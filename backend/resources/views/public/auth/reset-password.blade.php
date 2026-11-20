@extends('layouts.public')

@section('title', 'Reset password | '.config('app.name'))

@section('content')
    <div class="auth-shell">
        <div class="card auth-card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <h1 class="h3 fw-bold mb-1">Choose a new password</h1>
                <p class="text-secondary mb-4">Make it strong and unique to your account.</p>

                <form method="POST" action="{{ route('password.update') }}" novalidate>
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="mb-3">
                        <label class="form-label fw-medium" for="email">Email address</label>
                        <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium" for="password">New password</label>
                        <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="new-password" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-medium" for="password_confirmation">Confirm new password</label>
                        <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                    </div>

                    <button class="btn btn-primary w-100 py-2" type="submit" @disabled($token === '')>Reset password</button>
                </form>

                @if ($token === '')
                    <div class="alert alert-warning mt-4 mb-0" role="alert">
                        This reset link is missing a token. Request a new link from the
                        <a href="{{ route('password.request') }}">forgot password</a> page.
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
