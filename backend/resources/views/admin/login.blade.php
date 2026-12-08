<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>Administrator sign in | {{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --blue-950: #0b1e5b;
            --blue-800: #1e3a8a;
            --blue-700: #1d4ed8;
            --blue-600: #2563eb;
            --lime: #84cc16;
            --ink: #0f172a;
            --muted: #64748b;
            --line: #e2e8f0;
            --surface: #ffffff;
            --page: #f8fafc;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            color: var(--ink);
            background: var(--surface);
            font-family: "Manrope", "Segoe UI", system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .auth {
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
            min-height: 100vh;
        }

        /* ---------- Brand panel ---------- */
        .auth-brand {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 3rem 3.5rem;
            color: #fff;
            overflow: hidden;
            background:
                radial-gradient(900px 500px at 110% -10%, rgba(37, 99, 235, .55), transparent 60%),
                linear-gradient(160deg, var(--blue-950) 0%, var(--blue-800) 100%);
        }

        /* faint grid that gives the panel structure without decoration */
        .auth-brand::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, .05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, .05) 1px, transparent 1px);
            background-size: 44px 44px;
            -webkit-mask-image: linear-gradient(to bottom, rgba(0, 0, 0, .9), transparent 80%);
                    mask-image: linear-gradient(to bottom, rgba(0, 0, 0, .9), transparent 80%);
            pointer-events: none;
        }

        .auth-brand > * { position: relative; }

        .brand-row { display: flex; align-items: center; gap: .75rem; }

        .brand-mark {
            width: 2.5rem;
            height: 2.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: .7rem;
            background: var(--lime);
            color: var(--blue-950);
            font-size: 1.15rem;
            font-weight: 800;
        }

        .brand-name { font-size: 1.1rem; font-weight: 700; letter-spacing: -.01em; }

        .brand-copy { max-width: 30rem; }

        .brand-copy h1 {
            margin: 0 0 1rem;
            font-size: clamp(1.9rem, 2.6vw, 2.6rem);
            line-height: 1.15;
            font-weight: 800;
            letter-spacing: -.03em;
        }

        .brand-copy p {
            margin: 0 0 2.25rem;
            color: rgba(255, 255, 255, .72);
            font-size: 1.02rem;
            line-height: 1.6;
        }

        .feature-list { list-style: none; margin: 0; padding: 0; display: grid; gap: 1rem; }

        .feature-list li { display: flex; align-items: flex-start; gap: .9rem; }

        .feature-icon {
            flex: none;
            width: 2.25rem;
            height: 2.25rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: .6rem;
            background: rgba(255, 255, 255, .1);
            border: 1px solid rgba(255, 255, 255, .16);
            color: var(--lime);
            font-size: 1.05rem;
        }

        .feature-list strong { display: block; font-size: .95rem; font-weight: 600; }
        .feature-list span.desc { color: rgba(255, 255, 255, .62); font-size: .875rem; }

        .brand-foot { color: rgba(255, 255, 255, .5); font-size: .8rem; }

        /* ---------- Form panel ---------- */
        .auth-form {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2.5rem 1.5rem;
            background: var(--surface);
        }

        .form-wrap { width: 100%; max-width: 25rem; }

        .mobile-brand { display: none; }

        .form-wrap h2 {
            margin: 0 0 .4rem;
            font-size: 1.65rem;
            font-weight: 800;
            letter-spacing: -.025em;
        }

        .form-wrap .lead-text { margin: 0 0 1.75rem; color: var(--muted); font-size: .95rem; }

        .form-label { font-size: .85rem; font-weight: 600; margin-bottom: .4rem; }

        .field { position: relative; }

        .field > .bi {
            position: absolute;
            left: .95rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            pointer-events: none;
        }

        .field .form-control {
            height: 3rem;
            padding-left: 2.6rem;
            border-radius: .7rem;
            border-color: var(--line);
            font-size: .95rem;
            background-color: var(--page);
            transition: border-color .15s, box-shadow .15s, background-color .15s;
        }

        .field .form-control::placeholder { color: #a8b3c4; }

        .field .form-control:focus {
            background-color: #fff;
            border-color: var(--blue-700);
            box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14);
        }

        .field .form-control.is-invalid { background-image: none; }

        .field.has-toggle .form-control { padding-right: 3rem; }

        .toggle-pass {
            position: absolute;
            right: .35rem;
            top: 50%;
            transform: translateY(-50%);
            width: 2.4rem;
            height: 2.4rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: .55rem;
            background: transparent;
            color: var(--muted);
        }

        .toggle-pass:hover { color: var(--ink); background: #eef2f7; }

        .form-check-input { cursor: pointer; border-color: #cbd5e1; }
        .form-check-input:checked { background-color: var(--blue-700); border-color: var(--blue-700); }
        .form-check-input:focus { box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); border-color: var(--blue-700); }
        .form-check-label { cursor: pointer; color: #475569; font-size: .875rem; }

        .btn-signin {
            height: 3rem;
            border: 0;
            border-radius: .7rem;
            background: var(--blue-700);
            color: #fff;
            font-weight: 700;
            font-size: .95rem;
            box-shadow: 0 10px 20px -10px rgba(29, 78, 216, .7);
            transition: background-color .15s, box-shadow .15s, transform .05s;
        }

        .btn-signin:hover,
        .btn-signin:focus-visible { background: var(--blue-800); color: #fff; }

        .btn-signin:focus-visible { box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .3); }

        .btn-signin:active { transform: translateY(1px); }

        .btn-signin[disabled] { opacity: .85; pointer-events: none; }

        .secure-note {
            display: flex;
            align-items: flex-start;
            gap: .6rem;
            margin-top: 1.75rem;
            padding: .85rem 1rem;
            border: 1px solid var(--line);
            border-radius: .7rem;
            background: var(--page);
            color: var(--muted);
            font-size: .82rem;
            line-height: 1.5;
        }

        .secure-note .bi { margin-top: .1rem; color: var(--blue-700); }

        .alert-slot .alert { border-radius: .7rem; font-size: .875rem; }

        @media (max-width: 991.98px) {
            .auth { grid-template-columns: 1fr; }
            .auth-brand { display: none; }
            .auth-form { align-items: flex-start; padding-top: 3.5rem; }

            .mobile-brand {
                display: flex;
                align-items: center;
                gap: .7rem;
                margin-bottom: 2rem;
            }

            .mobile-brand .brand-mark { background: var(--blue-700); color: #fff; }
            .mobile-brand .brand-name { color: var(--ink); }
        }

        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; }
        }
    </style>
</head>
<body>
    <main class="auth">
        {{-- Brand panel (desktop) --}}
        <aside class="auth-brand" aria-hidden="false">
            <div class="brand-row">
                <span class="brand-mark">M</span>
                <span class="brand-name">{{ config('app.name') }}</span>
            </div>

            <div class="brand-copy">
                <h1>Run your recruitment from one place.</h1>
                <p>Review companies, manage job listings and follow hiring activity as it happens.</p>

                <ul class="feature-list">
                    <li>
                        <span class="feature-icon"><i class="bi bi-buildings"></i></span>
                        <div>
                            <strong>Companies</strong>
                            <span class="desc">Approve employers and keep their profiles up to date.</span>
                        </div>
                    </li>
                    <li>
                        <span class="feature-icon"><i class="bi bi-briefcase"></i></span>
                        <div>
                            <strong>Jobs</strong>
                            <span class="desc">Publish, edit and close listings across every company.</span>
                        </div>
                    </li>
                    <li>
                        <span class="feature-icon"><i class="bi bi-people"></i></span>
                        <div>
                            <strong>Hiring activity</strong>
                            <span class="desc">See applications and candidate progress in real time.</span>
                        </div>
                    </li>
                </ul>
            </div>

            <div class="brand-foot">&copy; {{ date('Y') }} {{ config('app.name') }}</div>
        </aside>

        {{-- Form panel --}}
        <section class="auth-form" aria-labelledby="loginHeading">
            <div class="form-wrap">
                <div class="mobile-brand">
                    <span class="brand-mark">M</span>
                    <span class="brand-name">{{ config('app.name') }} Admin</span>
                </div>

                <h2 id="loginHeading">Sign in to Admin</h2>
                <p class="lead-text">Use your administrator account to continue.</p>

                @if ($errors->any())
                    <div class="alert-slot">
                        <x-admin.alert type="danger" :dismissible="false" class="mb-4">
                            <div class="fw-semibold mb-1">We could not sign you in.</div>
                            <ul class="mb-0 small ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-admin.alert>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.attempt') }}" id="loginForm" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label class="form-label" for="email">Email address</label>
                        <div class="field">
                            <i class="bi bi-envelope"></i>
                            <input
                                class="form-control @error('email') is-invalid @enderror"
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                placeholder="you@company.com"
                                autocomplete="username"
                                aria-describedby="emailHelp"
                                required
                                autofocus
                            >
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        @error('email')
                        @else
                            <div class="form-text" id="emailHelp">The email linked to your administrator account.</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <div class="field has-toggle">
                            <i class="bi bi-lock"></i>
                            <input
                                class="form-control @error('password') is-invalid @enderror"
                                id="password"
                                name="password"
                                type="password"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >
                            <button type="button" class="toggle-pass" id="togglePass" aria-label="Show password" aria-pressed="false">
                                <i class="bi bi-eye" id="togglePassIcon"></i>
                            </button>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-text d-none text-warning-emphasis" id="capsNote">
                            <i class="bi bi-exclamation-triangle me-1"></i>Caps Lock is on.
                        </div>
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
                        <label class="form-check-label" for="remember">Keep me signed in on this device</label>
                    </div>

                    <button class="btn btn-signin w-100" type="submit" id="submitBtn">
                        <span class="btn-label">Sign in</span>
                        <span class="spinner-border spinner-border-sm ms-2 d-none" role="status" aria-hidden="true"></span>
                    </button>
                </form>

                <div class="secure-note">
                    <i class="bi bi-shield-lock"></i>
                    <span>This area is for administrators only. Candidates sign in on the public site.</span>
                </div>
            </div>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            var pass = document.getElementById('password');
            var toggle = document.getElementById('togglePass');
            var icon = document.getElementById('togglePassIcon');
            var caps = document.getElementById('capsNote');
            var form = document.getElementById('loginForm');
            var btn = document.getElementById('submitBtn');

            toggle.addEventListener('click', function () {
                var show = pass.type === 'password';
                pass.type = show ? 'text' : 'password';
                icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
                toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });

            function checkCaps(e) {
                if (e.getModifierState) {
                    caps.classList.toggle('d-none', !e.getModifierState('CapsLock'));
                }
            }
            pass.addEventListener('keyup', checkCaps);
            pass.addEventListener('keydown', checkCaps);
            pass.addEventListener('blur', function () { caps.classList.add('d-none'); });

            form.addEventListener('submit', function () {
                btn.setAttribute('disabled', 'disabled');
                btn.querySelector('.btn-label').textContent = 'Signing in';
                btn.querySelector('.spinner-border').classList.remove('d-none');
            });
        })();
    </script>
</body>
</html>