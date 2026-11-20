<?php

use App\Http\Controllers\Api\V1\Admin\ApplicationController as AdminApplicationController;
use App\Http\Controllers\Api\V1\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Api\V1\Admin\CompanyController as AdminCompanyController;
use App\Http\Controllers\Api\V1\Admin\CandidateController as AdminCandidateController;
use App\Http\Controllers\Api\V1\Admin\CmsController as AdminCmsController;
use App\Http\Controllers\Api\V1\Admin\CommunicationController as AdminCommunicationController;
use App\Http\Controllers\Api\V1\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\EmailTemplateController as AdminEmailTemplateController;
use App\Http\Controllers\Api\V1\Admin\InterviewController as AdminInterviewController;
use App\Http\Controllers\Api\V1\Admin\InterviewImportController as AdminInterviewImportController;
use App\Http\Controllers\Api\V1\Admin\JobController as AdminJobController;
use App\Http\Controllers\Api\V1\Admin\LookupController as AdminLookupController;
use App\Http\Controllers\Api\V1\Admin\PermissionController as AdminPermissionController;
use App\Http\Controllers\Api\V1\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Api\V1\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Api\V1\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Api\V1\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Candidate\ApplicationController as CandidateApplicationController;
use App\Http\Controllers\Api\V1\JobController as PublicJobController;
use App\Http\Controllers\Api\V1\LookupController;
use App\Http\Resources\UserResource;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', function () {
        return ApiResponse::success([
            'status' => 'ok',
            'app' => config('app.name'),
            'time' => now()->toIso8601String(),
        ]);
    })->middleware('throttle:public');

    Route::middleware('throttle:public')->group(function () {
        Route::get('/jobs', [PublicJobController::class, 'index']);
        Route::get('/jobs/facets', [PublicJobController::class, 'facets']);
        Route::get('/jobs/{slug}/similar', [PublicJobController::class, 'similar']);
        Route::get('/jobs/{slug}', [PublicJobController::class, 'show']);

        Route::get('/industries', [LookupController::class, 'industries']);
        Route::get('/job-categories', [LookupController::class, 'jobCategories']);
        Route::get('/employment-types', [LookupController::class, 'employmentTypes']);
        Route::get('/experience-levels', [LookupController::class, 'experienceLevels']);
    });

    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register'])
            ->middleware('throttle:register');

        Route::post('login', [AuthController::class, 'login'])
            ->middleware('throttle:login');

        Route::post('forgot-password', [PasswordResetController::class, 'forgot'])
            ->middleware('throttle:forgot-password');

        Route::post('reset-password', [PasswordResetController::class, 'reset'])
            ->middleware('throttle:forgot-password');

        Route::middleware(['auth:sanctum', 'active'])->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('user', [AuthController::class, 'user']);
            Route::post('change-password', [AuthController::class, 'changePassword']);
        });
    });

    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])
        ->middleware(['auth:sanctum', 'active', 'throttle:verification-resend']);

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('/jobs/{slug}/apply', [CandidateApplicationController::class, 'store'])
            ->middleware('throttle:api');

        Route::prefix('/candidate/applications')->group(function () {
            Route::get('/', [CandidateApplicationController::class, 'index'])
                ->name('candidate.applications.index');
            Route::get('/summary', [CandidateApplicationController::class, 'summary'])
                ->name('candidate.applications.summary');
            Route::get('/{application}', [CandidateApplicationController::class, 'show'])
                ->name('candidate.applications.show');
            Route::post('/{application}/withdraw', [CandidateApplicationController::class, 'withdraw'])
                ->name('candidate.applications.withdraw');
        });
    });

    Route::middleware(['auth:sanctum', 'admin', 'active'])->prefix('admin')->group(function () {
        Route::get('/me', function (Request $request) {
            return ApiResponse::success(
                new UserResource($request->user()->loadMissing(['candidate', 'roles', 'permissions']))
            );
        });

        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->middleware('permission:dashboard.view');
        Route::get('/dashboard/charts', [AdminDashboardController::class, 'charts'])
            ->middleware('permission:dashboard.view');

        Route::prefix('companies')->group(function () {
            Route::get('/', [AdminCompanyController::class, 'index'])->middleware('permission:companies.view|jobs.view');
            Route::get('/options', [AdminCompanyController::class, 'options'])->middleware('permission:companies.view|jobs.view|jobs.create|jobs.edit');
            Route::post('/', [AdminCompanyController::class, 'store'])->middleware('permission:companies.create|companies.view');
            Route::get('/{company}', [AdminCompanyController::class, 'show'])->middleware('permission:companies.view|jobs.view');
            Route::put('/{company}', [AdminCompanyController::class, 'update'])->middleware('permission:companies.edit|companies.view');
            Route::post('/{company}/update', [AdminCompanyController::class, 'update'])->middleware('permission:companies.edit|companies.view');
            Route::delete('/{company}', [AdminCompanyController::class, 'destroy'])->middleware('permission:companies.delete');
        });

        Route::prefix('jobs')->group(function () {
            Route::get('/', [AdminJobController::class, 'index'])->middleware('permission:jobs.view|jobs.manage');
            Route::post('/', [AdminJobController::class, 'store'])->middleware('permission:jobs.create|jobs.manage');
            Route::get('/{id}', [AdminJobController::class, 'show'])->middleware('permission:jobs.view|jobs.manage');
            Route::put('/{id}', [AdminJobController::class, 'update'])->middleware('permission:jobs.edit|jobs.manage');
            Route::delete('/{id}', [AdminJobController::class, 'destroy'])->middleware('permission:jobs.delete|jobs.manage');
            Route::post('/{id}/publish', [AdminJobController::class, 'publish'])->middleware('permission:jobs.publish|jobs.manage');
            Route::post('/{id}/unpublish', [AdminJobController::class, 'unpublish'])->middleware('permission:jobs.publish|jobs.manage');
            Route::post('/{id}/schedule', [AdminJobController::class, 'schedule'])->middleware('permission:jobs.publish|jobs.manage');
            Route::post('/{id}/feature', [AdminJobController::class, 'feature'])->middleware('permission:jobs.edit|jobs.manage');
            Route::post('/{id}/close', [AdminJobController::class, 'close'])->middleware('permission:jobs.close|jobs.manage');
        });

        Route::prefix('lookups/{type}')
            ->whereIn('type', array_keys(AdminLookupController::TYPES))
            ->group(function () {
                Route::get('/', [AdminLookupController::class, 'index'])->middleware('permission:jobs.view|jobs.manage');
                Route::post('/', [AdminLookupController::class, 'store'])->middleware('permission:jobs.edit|jobs.manage');
                Route::put('/{id}', [AdminLookupController::class, 'update'])->middleware('permission:jobs.edit|jobs.manage');
                Route::delete('/{id}', [AdminLookupController::class, 'destroy'])->middleware('permission:jobs.edit|jobs.manage');
            });

        Route::prefix('candidates')->group(function () {
            Route::get('/', [AdminCandidateController::class, 'index'])->middleware('permission:candidates.view|candidates.manage');
            Route::get('/import/template', [AdminCandidateController::class, 'importTemplate'])->middleware('permission:candidates.view|candidates.import');
            Route::post('/import/preview', [AdminCandidateController::class, 'importPreview'])->middleware('permission:candidates.import|candidates.create');
            Route::post('/import', [AdminCandidateController::class, 'import'])->middleware('permission:candidates.import|candidates.create');
            Route::get('/export', [AdminCandidateController::class, 'export'])->middleware('permission:candidates.view|candidates.export');
            Route::post('/', [AdminCandidateController::class, 'store'])->middleware('permission:candidates.create|candidates.manage');
            Route::get('/{candidate}', [AdminCandidateController::class, 'show'])->middleware('permission:candidates.view|candidates.manage');
            Route::put('/{candidate}', [AdminCandidateController::class, 'update'])->middleware('permission:candidates.edit|candidates.manage');
            Route::delete('/{candidate}', [AdminCandidateController::class, 'destroy'])->middleware('permission:candidates.delete|candidates.manage');
            Route::post('/{candidate}/archive', [AdminCandidateController::class, 'archive'])->middleware('permission:candidates.edit|candidates.manage');
            Route::post('/{candidate}/restore', [AdminCandidateController::class, 'restore'])->middleware('permission:candidates.edit|candidates.manage');
            Route::post('/{candidate}/cv', [AdminCandidateController::class, 'uploadCv'])->middleware('permission:candidates.edit|candidates.manage');
            Route::get('/{candidate}/cv', [AdminCandidateController::class, 'downloadCv'])->middleware('permission:candidates.download_cv|candidates.manage');
            Route::post('/{candidate}/avatar', [AdminCandidateController::class, 'uploadAvatar'])->middleware('permission:candidates.edit|candidates.manage');
            Route::post('/{candidate}/notes', [AdminCandidateController::class, 'storeNote'])->middleware('permission:candidates.notes|candidates.manage');
            Route::delete('/{candidate}/notes/{note}', [AdminCandidateController::class, 'destroyNote'])->middleware('permission:candidates.notes|candidates.manage');
        });

        Route::prefix('applications')->group(function () {
            Route::get('/', [AdminApplicationController::class, 'index'])->middleware('permission:applications.view|applications.manage');
            Route::get('/export', [AdminApplicationController::class, 'export'])->middleware('permission:applications.export|applications.view');
            Route::post('/', [AdminApplicationController::class, 'store'])->middleware('permission:applications.create|applications.manage');
            Route::get('/{application}', [AdminApplicationController::class, 'show'])->middleware('permission:applications.view|applications.manage');
            Route::put('/{application}', [AdminApplicationController::class, 'update'])->middleware('permission:applications.edit|applications.manage');
            Route::post('/{application}/status', [AdminApplicationController::class, 'updateStatus'])->middleware('permission:applications.edit|applications.shortlist|applications.reject|applications.manage');
            Route::post('/{application}/notes', [AdminApplicationController::class, 'storeNote'])->middleware('permission:applications.edit|applications.manage');
            Route::get('/{application}/cv', [AdminApplicationController::class, 'downloadCv'])->middleware('permission:applications.view|applications.manage');
            Route::delete('/{application}', [AdminApplicationController::class, 'destroy'])->middleware('permission:applications.delete|applications.manage');
            Route::post('/{application}/restore', [AdminApplicationController::class, 'restore'])->middleware('permission:applications.delete|applications.manage');
        });

        Route::prefix('interviews')->group(function () {
            Route::get('/', [AdminInterviewController::class, 'index'])->middleware('permission:interviews.view|interviews.manage');
            Route::get('/calendar', [AdminInterviewController::class, 'calendar'])->middleware('permission:interviews.view|interviews.manage');

            Route::prefix('import')->middleware('permission:interviews.import|interviews.bulk|interviews.create|interviews.manage')->group(function () {
                Route::get('/template', [AdminInterviewImportController::class, 'template']);
                Route::post('/preview', [AdminInterviewImportController::class, 'preview']);
                Route::post('/validate', [AdminInterviewImportController::class, 'validateRows']);
                Route::post('/commit', [AdminInterviewImportController::class, 'commit']);
                Route::get('/{token}/failures', [AdminInterviewImportController::class, 'failures']);
                Route::post('/{token}/resend', [AdminInterviewImportController::class, 'resend']);
            });

            Route::post('/bulk', [AdminInterviewController::class, 'bulk'])->middleware('permission:interviews.bulk|interviews.create|interviews.manage');
            Route::post('/', [AdminInterviewController::class, 'store'])->middleware('permission:interviews.create|interviews.manage');
            Route::get('/{interview}', [AdminInterviewController::class, 'show'])->middleware('permission:interviews.view|interviews.manage');
            Route::put('/{interview}', [AdminInterviewController::class, 'update'])->middleware('permission:interviews.edit|interviews.manage');
            Route::post('/{interview}/status', [AdminInterviewController::class, 'updateStatus'])->middleware('permission:interviews.edit|interviews.manage');
            Route::post('/{interview}/resend-invitation', [AdminInterviewController::class, 'resendInvitation'])->middleware('permission:interviews.edit|interviews.manage');
            Route::delete('/{interview}', [AdminInterviewController::class, 'destroy'])->middleware('permission:interviews.delete|interviews.manage');
        });

        Route::prefix('users')->group(function () {
            Route::get('/', [AdminUserController::class, 'index'])->middleware('permission:users.view|admins.manage');
            Route::post('/', [AdminUserController::class, 'store'])->middleware('permission:users.create|admins.manage');
            Route::get('/{user}', [AdminUserController::class, 'show'])->middleware('permission:users.view|admins.manage');
            Route::put('/{user}', [AdminUserController::class, 'update'])->middleware('permission:users.edit|admins.manage');
            Route::post('/{user}/status', [AdminUserController::class, 'updateStatus'])->middleware('permission:users.edit|admins.manage');
            Route::delete('/{user}', [AdminUserController::class, 'destroy'])->middleware('permission:users.delete|admins.manage');
            Route::post('/{user}/restore', [AdminUserController::class, 'restore'])->middleware('permission:users.delete|admins.manage');
        });

        Route::prefix('roles')->group(function () {
            Route::get('/', [AdminRoleController::class, 'index'])->middleware('permission:roles.view');
            Route::post('/', [AdminRoleController::class, 'store'])->middleware('permission:roles.create');
            Route::put('/{role}', [AdminRoleController::class, 'update'])->middleware('permission:roles.edit');
            Route::delete('/{role}', [AdminRoleController::class, 'destroy'])->middleware('permission:roles.delete');
        });

        Route::prefix('permissions')->group(function () {
            Route::get('/', [AdminPermissionController::class, 'index'])->middleware('permission:permissions.view');
            Route::get('/catalog', [AdminPermissionController::class, 'catalog'])->middleware('permission:permissions.view');
            Route::post('/', [AdminPermissionController::class, 'store'])->middleware('permission:permissions.create');
            Route::put('/{permission}', [AdminPermissionController::class, 'update'])->middleware('permission:permissions.edit');
            Route::delete('/{permission}', [AdminPermissionController::class, 'destroy'])->middleware('permission:permissions.delete');
        });

        Route::prefix('communications')->group(function () {
            Route::get('/logs', [AdminCommunicationController::class, 'index'])->middleware('permission:email_logs.view');
            Route::get('/logs/{emailLog}', [AdminCommunicationController::class, 'show'])->middleware('permission:email_logs.view');
            Route::get('/templates', [AdminCommunicationController::class, 'templates'])->middleware('permission:communications.view');
            Route::post('/send', [AdminCommunicationController::class, 'send'])->middleware('permission:communications.send');
            Route::post('/reminders', [AdminCommunicationController::class, 'reminders'])->middleware('permission:email_logs.send|communications.send');
        });

        Route::prefix('email-templates')->group(function () {
            Route::get('/', [AdminEmailTemplateController::class, 'index'])->middleware('permission:email_templates.view|email_templates.manage');
            Route::get('/options', [AdminEmailTemplateController::class, 'options'])->middleware('permission:email_templates.view|email_templates.manage|communications.send');
            Route::post('/', [AdminEmailTemplateController::class, 'store'])->middleware('permission:email_templates.create|email_templates.manage');
            Route::get('/{emailTemplate}', [AdminEmailTemplateController::class, 'show'])->middleware('permission:email_templates.view|email_templates.manage');
            Route::put('/{emailTemplate}', [AdminEmailTemplateController::class, 'update'])->middleware('permission:email_templates.edit|email_templates.manage');
            Route::post('/{emailTemplate}/update', [AdminEmailTemplateController::class, 'update'])->middleware('permission:email_templates.edit|email_templates.manage');
            Route::post('/{emailTemplate}/duplicate', [AdminEmailTemplateController::class, 'duplicate'])->middleware('permission:email_templates.create|email_templates.manage');
            Route::delete('/{emailTemplate}', [AdminEmailTemplateController::class, 'destroy'])->middleware('permission:email_templates.delete|email_templates.manage');
        });

        Route::prefix('reports')->group(function () {
            Route::get('/', [AdminReportController::class, 'overview'])->middleware('permission:reports.view');
            Route::get('/{type}/export', [AdminReportController::class, 'export'])
                ->whereIn('type', ['applications', 'candidates', 'jobs', 'interviews', 'email_logs'])
                ->middleware('permission:reports.export');
        });

        Route::prefix('settings')->group(function () {
            Route::get('/', [AdminSettingsController::class, 'index'])->middleware('permission:settings.view|settings.manage');
            Route::put('/', [AdminSettingsController::class, 'update'])->middleware('permission:settings.edit|settings.manage');
            Route::post('/upload/{key}', [AdminSettingsController::class, 'upload'])->middleware('permission:settings.edit|settings.manage');
            Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->middleware('permission:settings.view|settings.manage');
        });

        Route::prefix('cms')->group(function () {
            Route::get('/pages', [AdminCmsController::class, 'pages'])->middleware('permission:cms.view|cms.manage');
            Route::post('/pages', [AdminCmsController::class, 'storePage'])->middleware('permission:cms.create|cms.manage');
            Route::put('/pages/{page}', [AdminCmsController::class, 'updatePage'])->middleware('permission:cms.edit|cms.manage');
            Route::delete('/pages/{page}', [AdminCmsController::class, 'deletePage'])->middleware('permission:cms.delete|cms.manage');

            Route::get('/posts', [AdminCmsController::class, 'posts'])->middleware('permission:cms.view|cms.manage');
            Route::post('/posts', [AdminCmsController::class, 'storePost'])->middleware('permission:cms.create|cms.manage');
            Route::put('/posts/{post}', [AdminCmsController::class, 'updatePost'])->middleware('permission:cms.edit|cms.manage');
            Route::delete('/posts/{post}', [AdminCmsController::class, 'deletePost'])->middleware('permission:cms.delete|cms.manage');

            Route::get('/faqs', [AdminCmsController::class, 'faqs'])->middleware('permission:cms.view|cms.manage');
            Route::post('/faqs', [AdminCmsController::class, 'storeFaq'])->middleware('permission:cms.create|cms.manage');
            Route::put('/faqs/{faq}', [AdminCmsController::class, 'updateFaq'])->middleware('permission:cms.edit|cms.manage');
            Route::delete('/faqs/{faq}', [AdminCmsController::class, 'deleteFaq'])->middleware('permission:cms.delete|cms.manage');

            Route::get('/sections', [AdminCmsController::class, 'sections'])->middleware('permission:cms.view|cms.manage');
            Route::put('/sections/{section}', [AdminCmsController::class, 'updateSection'])->middleware('permission:cms.edit|cms.manage');

            Route::get('/testimonials', [AdminCmsController::class, 'testimonials'])->middleware('permission:cms.view|cms.manage');
            Route::post('/testimonials', [AdminCmsController::class, 'storeTestimonial'])->middleware('permission:cms.create|cms.manage');
            Route::put('/testimonials/{testimonial}', [AdminCmsController::class, 'updateTestimonial'])->middleware('permission:cms.edit|cms.manage');
            Route::delete('/testimonials/{testimonial}', [AdminCmsController::class, 'deleteTestimonial'])->middleware('permission:cms.delete|cms.manage');

            Route::get('/team', [AdminCmsController::class, 'team'])->middleware('permission:cms.view|cms.manage');
            Route::post('/team', [AdminCmsController::class, 'storeTeam'])->middleware('permission:cms.create|cms.manage');
            Route::put('/team/{member}', [AdminCmsController::class, 'updateTeam'])->middleware('permission:cms.edit|cms.manage');
            Route::delete('/team/{member}', [AdminCmsController::class, 'deleteTeam'])->middleware('permission:cms.delete|cms.manage');

            Route::get('/enquiries', [AdminCmsController::class, 'enquiries'])->middleware('permission:cms.view|cms.manage');
            Route::put('/enquiries/{enquiry}', [AdminCmsController::class, 'updateEnquiry'])->middleware('permission:cms.edit|cms.manage');
            Route::delete('/enquiries/{enquiry}', [AdminCmsController::class, 'deleteEnquiry'])->middleware('permission:cms.delete|cms.manage');

            Route::post('/upload', [AdminCmsController::class, 'upload'])->middleware('permission:cms.create|cms.edit|cms.manage');
        });
    });
});
