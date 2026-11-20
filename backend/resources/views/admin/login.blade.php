<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>Administrator sign in | {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --royal-blue: #1d4ed8;
            --royal-blue-dark: #1e3a8a;
            --lime: #84cc16;
            --ink: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
        }

        body {
            min-height: 100vh;
            margin: 0;
            color: var(--ink);
            background: radial-gradient(circle at top left, #dbeafe 0%, #eff6ff 35%, #f8fafc 100%);
            font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
        }

        .login-shell {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 1.5rem;
        }

        .login-card {
            width: 100%;
            max-width: 440px;
            overflow: hidden;
            border: 1px solid var(--border);
            border-radius: 1.125rem;
            box-shadow: 0 24px 60px -24px rgba(15, 23, 42, 0.35);
        }

        .login-head {
            padding: 1.75rem 2rem;
            color: #fff;
            background: linear-gradient(135deg, var(--royal-blue-dark), var(--royal-blue));
        }

        .brand-mark {
            width: 2.375rem;
            height: 2.375rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: .625rem;
            background: var(--lime);
            color: var(--royal-blue-dark);
            font-weight: 800;
        }

        .login-body { padding: 2rem; }

        .form-control:focus {
            border-color: var(--royal-blue);
            box-shadow: 0 0 0 .2rem rgba(29, 78, 216, .15);
        }

        .btn-signin {
            background: var(--royal-blue);
            border-color: var(--royal-blue);
            font-weight: 700;
        }

        .btn-signin:hover,
        .btn-signin:focus {
            background: var(--royal-blue-dark);
            border-color: var(--royal-blue-dark);
        }
    </style>
</head>
<body>
    <main class="login-shell">
        <section class="login-card" aria-labelledby="loginHeading">
            <div class="login-head">
                <div class="d-flex align-items-center gap-3">
                    <span class="brand-mark">M</span>
                    <div>
                        <div class="fs-5 fw-bold letter-spacing-tight" id="loginHeading">{{ config('app.name') }} Admin</div>
                        <div class="small text-white-50">Recruitment control center</div>
                    </div>
                </div>
                <p class="mb-0 mt-3 small text-white-75">Sign in with an administrator account to manage companies, jobs and hiring activity.</p>
            </div>

            <div class="login-body">
                @if ($errors->any())
                    <x-admin.alert type="danger" :dismissible="false" class="mb-4">
                        <div class="fw-semibold mb-1">We could not sign you in.</div>
                        <ul class="mb-0 small">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-admin.alert>
                @endif

                <form method="POST" action="{{ route('admin.login.attempt') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="email">Email address</label>
                        <input
                            class="form-control @error('email') is-invalid @enderror"
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            autocomplete="username"
                            aria-describedby="emailHelp"
                            required
                            autofocus
                        >
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @else
                            <div class="form-text" id="emailHelp">Use the email linked to your administrator account.</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <label class="form-label fw-semibold" for="password">Password</label>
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
                        <input
                            class="form-check-input"
                            id="remember"
                            name="remember"
                            type="checkbox"
                            value="1"
                            @checked(old('remember'))
                        >
                        <label class="form-check-label small text-secondary" for="remember">Keep me signed in on this device</label>
                    </div>

                    <button class="btn btn-signin w-100 py-2" type="submit">
                        <i class="bi bi-box-arrow-in-right me-2"></i> Sign in to dashboard
                    </button>
                </form>

                <div class="d-flex align-items-center gap-2 mt-4 pt-3 border-top small text-secondary">
                    <i class="bi bi-shield-lock"></i>
                    <span>Administrator access only. Candidate accounts use the public site sign in.</span>
                </div>
            </div>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
