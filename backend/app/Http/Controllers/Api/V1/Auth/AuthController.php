<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
// use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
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

            return $user;
        });

        // event(new Registered($user)); // Temporarily disabled: verification email sending.

        $user->load('candidate');

        return ApiResponse::success(
            new UserResource($user),
            'Registration successful. Please check your email to verify your account.',
            201
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if ($user->isSuspended()) {
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return ApiResponse::error('ACCOUNT_SUSPENDED', 'Your account has been suspended.', 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $user->load('candidate');

        return ApiResponse::success(new UserResource($user), 'Logged in successfully.');
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return ApiResponse::success(null, 'Logged out successfully.');
    }

    public function user(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->loadMissing(['candidate', 'roles', 'permissions']);

        return ApiResponse::success(new UserResource($user));
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! Hash::check($request->validated('current_password'), $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        $user->update(['password' => $request->validated('password')]);

        return ApiResponse::success(null, 'Password updated successfully.');
    }

    public function resendVerification(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return ApiResponse::success(null, 'Your email address is already verified.');
        }

        // $user->sendEmailVerificationNotification(); // Temporarily disabled: verification email sending.

        return ApiResponse::success(null, 'Email verification is temporarily disabled.');
    }
}
