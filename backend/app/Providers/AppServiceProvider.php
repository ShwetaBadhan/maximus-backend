<?php

namespace App\Providers;

use App\Listeners\LogEmailActivity;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::before(function (User $user) {
            return $user->hasRole('Super Admin') ? true : null;
        });

        Password::defaults(function () {
            return $this->app->isProduction()
                ? Password::min(12)->mixedCase()->numbers()->symbols()->uncompromised()
                : Password::min(8);
        });

        Event::listen(MessageSending::class, [LogEmailActivity::class, 'sending']);
        Event::listen(MessageSent::class, [LogEmailActivity::class, 'sent']);

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(240)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('public', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            $key = mb_strtolower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute(5)->by($key)->response(function (Request $request, array $headers) {
                $message = 'Too many login attempts. Please try again later.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                        'code' => 'RATE_LIMITED',
                    ], 429, $headers);
                }

                return redirect()
                    ->back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => $message]);
            });
        });

        RateLimiter::for('register', fn (Request $request) => Limit::perHour(5)->by($request->ip()));

        RateLimiter::for('forgot-password', fn (Request $request) => Limit::perHour(3)->by($request->ip()));

        RateLimiter::for('verification-resend', function (Request $request) {
            return Limit::perMinute(6)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('apply', function (Request $request) {
            return Limit::perHour(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('contact', fn (Request $request) => Limit::perHour(3)->by($request->ip()));

        RateLimiter::for('admin-email', function (Request $request) {
            return Limit::perHour(30)->by($request->user()?->id ?: $request->ip());
        });
    }
}
