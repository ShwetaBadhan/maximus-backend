@extends('layouts.public')

@section('title', 'Dashboard | '.config('app.name'))

@section('content')
    <div class="bg-brand-soft py-5 min-vh-100">
        <div class="container py-4">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4 p-md-5">
                            <p class="text-secondary mb-1">Welcome back</p>
                            <h1 class="h3 fw-bold mb-4">{{ $user->name }}</h1>

                            @if (! $user->hasVerifiedEmail())
                                <div class="alert alert-warning" role="alert">
                                    <p class="mb-2">
                                        Your email address is not verified. Email verification is temporarily disabled,
                                        so you can still continue using your account and applying for jobs.
                                    </p>
                                    <form method="POST" action="{{ route('verification.resend') }}">
                                        @csrf
                                        <button class="btn btn-warning btn-sm" type="submit">Check verification status</button>
                                    </form>
                                </div>
                            @endif

                            <dl class="row mb-0">
                                <dt class="col-sm-3 text-secondary fw-normal">Email</dt>
                                <dd class="col-sm-9">{{ $user->email }}</dd>

                                <dt class="col-sm-3 text-secondary fw-normal">Mobile</dt>
                                <dd class="col-sm-9">{{ $user->phone ?? 'Not provided' }}</dd>

                                <dt class="col-sm-3 text-secondary fw-normal">Account type</dt>
                                <dd class="col-sm-9 text-capitalize">{{ $user->user_type->label() }}</dd>

                                <dt class="col-sm-3 text-secondary fw-normal">Email status</dt>
                                <dd class="col-sm-9">
                                    @if ($user->hasVerifiedEmail())
                                        <span class="badge text-bg-success">Verified</span>
                                    @else
                                        <span class="badge text-bg-warning">Unverified</span>
                                    @endif
                                </dd>

                                <dt class="col-sm-3 text-secondary fw-normal">CV status</dt>
                                <dd class="col-sm-9">
                                    @if ($user->candidate?->hasCv())
                                        <span class="badge text-bg-success">Uploaded</span>
                                        <a class="small ms-2" href="{{ route('profile.cv') }}">Download</a>
                                    @else
                                        <span class="badge text-bg-warning">Not uploaded</span>
                                        <a class="small ms-2" href="{{ route('profile.edit') }}">Upload now</a>
                                    @endif
                                </dd>

                                @if ($roles->isNotEmpty())
                                    <dt class="col-sm-3 text-secondary fw-normal">Roles</dt>
                                    <dd class="col-sm-9">
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($roles as $role)
                                                <span class="badge text-bg-primary text-capitalize">{{ str_replace('_', ' ', $role) }}</span>
                                            @endforeach
                                        </div>
                                    </dd>
                                @endif
                            </dl>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <h2 class="h6 text-uppercase text-secondary fw-semibold mb-3">Next steps</h2>
                            <ul class="list-unstyled d-grid gap-3 mb-0">
                                <li>
                                    <a class="fw-medium" href="{{ route('profile.edit') }}">Complete your candidate profile</a>
                                    <div class="small text-secondary">Add your details and upload your CV.</div>
                                </li>
                                <li>
                                    <a class="fw-medium" href="{{ route('applications.index') }}">My applications</a>
                                    <div class="small text-secondary">Track the status of every job you applied for.</div>
                                </li>
                                <li>
                                    <a class="fw-medium" href="{{ route('jobs.index') }}">Browse jobs</a>
                                    <div class="small text-secondary">Find your next opportunity and apply in minutes.</div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
