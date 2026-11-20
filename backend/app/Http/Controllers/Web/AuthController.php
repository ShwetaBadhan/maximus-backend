<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\JobCategory;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->user() !== null) {
            return $this->homeRedirect($request->user());
        }

        return view('public.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if ($user->isSuspended()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Your account has been suspended.',
            ]);
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        if ($request->user() !== null) {
            return $this->homeRedirect($request->user());
        }

        return view('public.auth.register', [
            'categories' => JobCategory::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? $data['mobile'] ?? null,
                'password' => $data['password'],
            ]);

            $candidate = $user->candidate()->create([
                'professional_category_id' => $data['professional_category_id'],
                'location' => $data['location'],
            ]);

            $candidate->notificationSetting()->create([]);
            $candidate->jobPreferences()->create([]);
        });

        return redirect()
            ->route('login')
            ->with('success', 'Your account has been created. Sign in to continue.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been signed out.');
    }

    public function showVerifyEmail(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if ($user->hasVerifiedEmail()) {
            return $this->homeRedirect($user);
        }

        return view('public.auth.verify-email', [
            'email' => $user->email,
        ]);
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return back()->with('status', 'Your email address is already verified.');
        }

        return back()->with('status', 'Email verification is temporarily disabled.');
    }

    private function homeRedirect(User $user): RedirectResponse
    {
        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'dashboard');
    }
}
