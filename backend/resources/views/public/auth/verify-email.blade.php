@extends('layouts.public')

@section('title', 'Verify email | '.config('app.name'))

@section('content')
    <div class="auth-shell">
        <div class="card auth-card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5 text-center">
                <span class="step-badge mb-3">@</span>
                <h1 class="h3 fw-bold mb-2">Verify your email</h1>
                <p class="text-secondary mb-4">
                    Verify the email address{{ $email ? ' '.$email : '' }} linked to your account before applying for jobs.
                </p>

                <form method="POST" action="{{ route('verification.resend') }}">
                    @csrf
                    <button class="btn btn-primary w-100 py-2" type="submit">Resend verification email</button>
                </form>

                <p class="text-secondary mt-4 mb-0">
                    <a href="{{ route('dashboard') }}">Continue to dashboard</a>
                </p>
            </div>
        </div>
    </div>
@endsection
