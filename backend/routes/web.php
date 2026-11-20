<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\ApplicationController as AdminApplicationController;
use App\Http\Controllers\Admin\CandidateController;
use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\JobController;
use App\Http\Controllers\Admin\LookupController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CandidateApplicationController;
use App\Http\Controllers\Web\CandidateProfileController;
use App\Http\Controllers\Web\DashboardController as CandidateDashboardController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\JobController as PublicJobController;
use App\Http\Controllers\Web\PasswordResetController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/email/verify/{id}/{hash}', EmailVerificationController::class)
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::get('/', HomeController::class)->name('home');
Route::get('/home', HomeController::class)->name('home.alias');

Route::get('/jobs', [PublicJobController::class, 'index'])->name('jobs.index');
Route::get('/jobs/{slug}', [PublicJobController::class, 'show'])->name('jobs.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:register')
        ->name('register.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:forgot-password')
        ->name('password.email');
    Route::get('/reset-password', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:forgot-password')
        ->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', CandidateDashboardController::class)->name('dashboard');
    Route::get('/verify-email', [AuthController::class, 'showVerifyEmail'])->name('verification.notice');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])
        ->middleware('throttle:verification-resend')
        ->name('verification.resend');

    Route::get('/profile', [CandidateProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [CandidateProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/cv', [CandidateProfileController::class, 'downloadCv'])->name('profile.cv');
    Route::delete('/profile/cv', [CandidateProfileController::class, 'destroyCv'])->name('profile.cv.destroy');

    Route::get('/applications', [CandidateApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/{application}', [CandidateApplicationController::class, 'show'])
        ->whereNumber('application')
        ->name('applications.show');
    Route::post('/applications/{application}/withdraw', [CandidateApplicationController::class, 'withdraw'])
        ->whereNumber('application')
        ->name('applications.withdraw');
    Route::post('/jobs/{slug}/apply', [CandidateApplicationController::class, 'apply'])
        ->middleware('throttle:apply')
        ->name('jobs.apply');
});

Route::prefix('admin')->group(function () {
    Route::get('/', function (Request $request) {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            return redirect()->route('admin.login');
        }

        return redirect()->to('admin/dashboard');
    })->name('admin.home');

    Route::get('login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('admin.login.attempt');
    Route::post('logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

    Route::middleware(['auth', 'admin'])->name('admin.')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        Route::middleware('permission:companies.view|jobs.view')->group(function () {
            Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
            Route::get('companies/{company}', [CompanyController::class, 'show'])->whereNumber('company')->name('companies.show');
        });
        Route::get('companies/create', [CompanyController::class, 'create'])
            ->middleware('permission:companies.create')
            ->name('companies.create');
        Route::post('companies', [CompanyController::class, 'store'])
            ->middleware('permission:companies.create')
            ->name('companies.store');
        Route::get('companies/{company}/edit', [CompanyController::class, 'edit'])
            ->whereNumber('company')
            ->middleware('permission:companies.edit')
            ->name('companies.edit');
        Route::put('companies/{company}', [CompanyController::class, 'update'])
            ->whereNumber('company')
            ->middleware('permission:companies.edit')
            ->name('companies.update');
        Route::delete('companies/{company}', [CompanyController::class, 'destroy'])
            ->whereNumber('company')
            ->middleware('permission:companies.delete')
            ->name('companies.destroy');

        Route::middleware('permission:jobs.view')->group(function () {
            Route::get('jobs', [JobController::class, 'index'])->name('jobs.index');
        });
        Route::get('jobs/create', [JobController::class, 'create'])
            ->middleware('permission:jobs.create')
            ->name('jobs.create');
        Route::post('jobs', [JobController::class, 'store'])
            ->middleware('permission:jobs.create')
            ->name('jobs.store');
        Route::get('jobs/{job}/edit', [JobController::class, 'edit'])
            ->middleware('permission:jobs.edit')
            ->name('jobs.edit');
        Route::put('jobs/{job}', [JobController::class, 'update'])
            ->middleware('permission:jobs.edit')
            ->name('jobs.update');
        Route::delete('jobs/{job}', [JobController::class, 'destroy'])
            ->middleware('permission:jobs.delete')
            ->name('jobs.destroy');
        Route::post('jobs/{job}/publish', [JobController::class, 'publish'])
            ->middleware('permission:jobs.publish')
            ->name('jobs.publish');
        Route::post('jobs/{job}/unpublish', [JobController::class, 'unpublish'])
            ->middleware('permission:jobs.publish')
            ->name('jobs.unpublish');
        Route::post('jobs/{job}/schedule', [JobController::class, 'schedule'])
            ->middleware('permission:jobs.publish')
            ->name('jobs.schedule');
        Route::post('jobs/{job}/feature', [JobController::class, 'feature'])
            ->middleware('permission:jobs.edit')
            ->name('jobs.feature');
        Route::post('jobs/{job}/close', [JobController::class, 'close'])
            ->middleware('permission:jobs.close')
            ->name('jobs.close');

        Route::middleware('permission:candidates.view|candidates.manage')->group(function () {
            Route::get('candidates', [CandidateController::class, 'index'])->name('candidates.index');
            Route::get('candidates/{candidate}', [CandidateController::class, 'show'])
                ->whereNumber('candidate')
                ->name('candidates.show');
            Route::get('candidates/{candidate}/cv', [CandidateController::class, 'downloadCv'])
                ->whereNumber('candidate')
                ->middleware('permission:candidates.download_cv|candidates.manage')
                ->name('candidates.cv');
        });

        Route::post('candidates/{candidate}/notes', [CandidateController::class, 'storeNote'])
            ->whereNumber('candidate')
            ->middleware('permission:candidates.notes|candidates.manage')
            ->name('candidates.notes.store');
        Route::post('candidates/{candidate}/archive', [CandidateController::class, 'archive'])
            ->whereNumber('candidate')
            ->middleware('permission:candidates.edit|candidates.manage')
            ->name('candidates.archive');
        Route::post('candidates/{candidate}/restore', [CandidateController::class, 'restore'])
            ->whereNumber('candidate')
            ->middleware('permission:candidates.edit|candidates.manage')
            ->name('candidates.restore');

        Route::middleware('permission:applications.view|applications.export|applications.manage')->group(function () {
            Route::get('applications', [AdminApplicationController::class, 'index'])->name('applications.index');
            Route::get('applications/export', [AdminApplicationController::class, 'export'])
                ->middleware('permission:applications.export|applications.view|applications.manage')
                ->name('applications.export');
            Route::get('applications/{application}', [AdminApplicationController::class, 'show'])
                ->whereNumber('application')
                ->name('applications.show');
            Route::get('applications/{application}/cv', [AdminApplicationController::class, 'downloadCv'])
                ->whereNumber('application')
                ->name('applications.cv');
        });

        Route::post('applications/{application}/status', [AdminApplicationController::class, 'updateStatus'])
            ->whereNumber('application')
            ->middleware('permission:applications.edit|applications.shortlist|applications.reject|applications.manage')
            ->name('applications.status');
        Route::post('applications/{application}/notes', [AdminApplicationController::class, 'storeNote'])
            ->whereNumber('application')
            ->middleware('permission:applications.edit|applications.manage')
            ->name('applications.notes.store');

        Route::get('lookups/{type?}', [LookupController::class, 'index'])
            ->whereIn('type', array_keys(LookupController::TYPES))
            ->middleware('permission:jobs.view')
            ->name('lookups.index');
        Route::post('lookups/{type}', [LookupController::class, 'store'])
            ->whereIn('type', array_keys(LookupController::TYPES))
            ->middleware('permission:jobs.edit')
            ->name('lookups.store');
        Route::put('lookups/{type}/{id}', [LookupController::class, 'update'])
            ->whereIn('type', array_keys(LookupController::TYPES))
            ->whereNumber('id')
            ->middleware('permission:jobs.edit')
            ->name('lookups.update');
        Route::post('lookups/{type}/{id}/toggle', [LookupController::class, 'toggle'])
            ->whereIn('type', array_keys(LookupController::TYPES))
            ->whereNumber('id')
            ->middleware('permission:jobs.edit')
            ->name('lookups.toggle');
        Route::delete('lookups/{type}/{id}', [LookupController::class, 'destroy'])
            ->whereIn('type', array_keys(LookupController::TYPES))
            ->whereNumber('id')
            ->middleware('permission:jobs.edit')
            ->name('lookups.destroy');

        Route::middleware('permission:users.view')->group(function () {
            Route::get('users', [UserController::class, 'index'])->name('users.index');
        });
        Route::get('users/create', [UserController::class, 'create'])
            ->middleware('permission:users.create')
            ->name('users.create');
        Route::post('users', [UserController::class, 'store'])
            ->middleware('permission:users.create')
            ->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])
            ->middleware('permission:users.edit')
            ->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])
            ->middleware('permission:users.edit')
            ->name('users.update');
        Route::post('users/{user}/status', [UserController::class, 'status'])
            ->middleware('permission:users.edit')
            ->name('users.status');
        Route::delete('users/{user}', [UserController::class, 'destroy'])
            ->middleware('permission:users.delete')
            ->name('users.destroy');
        Route::post('users/{user}/restore', [UserController::class, 'restore'])
            ->middleware('permission:users.delete')
            ->name('users.restore');

        Route::middleware('permission:roles.view')->group(function () {
            Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        });
        Route::get('roles/create', [RoleController::class, 'create'])
            ->middleware('permission:roles.create')
            ->name('roles.create');
        Route::post('roles', [RoleController::class, 'store'])
            ->middleware('permission:roles.create')
            ->name('roles.store');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])
            ->middleware('permission:roles.edit')
            ->name('roles.edit');
        Route::put('roles/{role}', [RoleController::class, 'update'])
            ->middleware('permission:roles.edit')
            ->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])
            ->middleware('permission:roles.delete')
            ->name('roles.destroy');

        Route::middleware('permission:permissions.view')->group(function () {
            Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index');
        });
        Route::get('permissions/create', [PermissionController::class, 'create'])
            ->middleware('permission:permissions.create')
            ->name('permissions.create');
        Route::post('permissions', [PermissionController::class, 'store'])
            ->middleware('permission:permissions.create')
            ->name('permissions.store');
        Route::get('permissions/{permission}/edit', [PermissionController::class, 'edit'])
            ->middleware('permission:permissions.edit')
            ->name('permissions.edit');
        Route::put('permissions/{permission}', [PermissionController::class, 'update'])
            ->middleware('permission:permissions.edit')
            ->name('permissions.update');
        Route::delete('permissions/{permission}', [PermissionController::class, 'destroy'])
            ->middleware('permission:permissions.delete')
            ->name('permissions.destroy');

        require __DIR__.'/admin.php';
    });
});

Route::get('/admin/{any?}', function (Request $request) {
    $index = public_path('build/index.html');

    if (! is_file($index)) {
        return response()->json([
            'name' => config('app.name'),
            'status' => 'ok',
            'message' => 'Frontend build not found. Run "npm run build" inside the frontend directory.',
        ]);
    }

    $base = rtrim($request->root(), '/').'/';
    $html = file_get_contents($index);
    $html = str_replace(['./assets/', './favicon.svg'], ['build/assets/', 'build/favicon.svg'], $html);
    $html = preg_replace('/<head>/i', '<head>'."\n".'    <base href="'.e($base).'">', $html, 1);

    return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
})->where('any', '.*');
