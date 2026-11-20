@extends('layouts.public')

@section('title', 'Create account | '.config('app.name'))

@section('content')
    <div class="auth-shell">
        <div class="card auth-card border-0 shadow-sm" style="max-width: 560px;">
            <div class="card-body p-4 p-md-5">
                <h1 class="h3 fw-bold mb-1">Create your account</h1>
                <p class="text-secondary mb-4">Join Maximus to save jobs, apply faster and track your applications.</p>

                <form method="POST" action="{{ route('register.store') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-medium" for="name">Full name</label>
                        <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label fw-medium" for="email">Email address</label>
                            <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-medium" for="phone">Mobile number</label>
                            <input class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" placeholder="+971 50 000 0000" required>
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-medium" for="location">Location</label>
                            <input class="form-control @error('location') is-invalid @enderror" id="location" name="location" type="text" value="{{ old('location') }}" autocomplete="address-level2" placeholder="Dubai, UAE" required>
                            @error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium" for="professional_category_id">Professional category</label>
                            <select class="form-select @error('professional_category_id') is-invalid @enderror" id="professional_category_id" name="professional_category_id" required>
                                <option value="">Select a category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) old('professional_category_id') === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('professional_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-medium" for="password">Password</label>
                            <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="new-password" required>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium" for="password_confirmation">Confirm password</label>
                            <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                        </div>
                    </div>

                    <button class="btn btn-primary w-100 py-2" type="submit">Create account</button>
                </form>

                <p class="text-center text-secondary mt-4 mb-0">
                    Already have an account? <a href="{{ route('login') }}">Sign in</a>
                </p>
            </div>
        </div>
    </div>
@endsection
