<?php

use App\Http\Controllers\Admin\ApplicationController as AdminApplicationController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CandidateController;
use App\Http\Controllers\Admin\CmsController;
use App\Http\Controllers\Admin\CommunicationController;
use App\Http\Controllers\Admin\EmailTemplateController;
use App\Http\Controllers\Admin\InterviewController as AdminInterviewController;
use App\Http\Controllers\Admin\InterviewImportController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('permission:interviews.view|interviews.manage|interviews.create|interviews.edit|interviews.delete|interviews.bulk|interviews.import')->group(function () {
    Route::get('interviews', [AdminInterviewController::class, 'index'])->name('interviews.index');
    Route::get('interviews/calendar', [AdminInterviewController::class, 'calendar'])->name('interviews.calendar');
    Route::get('interviews/import', [InterviewImportController::class, 'index'])
        ->middleware('permission:interviews.import|interviews.bulk|interviews.create|interviews.manage')
        ->name('interviews.import');
    Route::get('interviews/import/template', [InterviewImportController::class, 'template'])
        ->middleware('permission:interviews.import|interviews.bulk|interviews.create|interviews.manage')
        ->name('interviews.import.template');
    Route::post('interviews/import/preview', [InterviewImportController::class, 'preview'])
        ->middleware('permission:interviews.import|interviews.bulk|interviews.create|interviews.manage')
        ->name('interviews.import.preview');
    Route::post('interviews/import/validate', [InterviewImportController::class, 'validateRows'])
        ->middleware('permission:interviews.import|interviews.bulk|interviews.create|interviews.manage')
        ->name('interviews.import.validate');
    Route::post('interviews/import/commit', [InterviewImportController::class, 'commit'])
        ->middleware('permission:interviews.import|interviews.bulk|interviews.create|interviews.manage')
        ->name('interviews.import.commit');
    Route::get('interviews/import/{token}/failures', [InterviewImportController::class, 'failures'])
        ->middleware('permission:interviews.import|interviews.bulk|interviews.create|interviews.manage')
        ->name('interviews.import.failures');
    Route::post('interviews/import/{token}/resend', [InterviewImportController::class, 'resend'])
        ->middleware('permission:interviews.import|interviews.bulk|interviews.create|interviews.manage')
        ->name('interviews.import.resend');
    Route::get('interviews/create', [AdminInterviewController::class, 'create'])
        ->middleware('permission:interviews.create|interviews.manage')
        ->name('interviews.create');
    Route::post('interviews', [AdminInterviewController::class, 'store'])
        ->middleware('permission:interviews.create|interviews.manage')
        ->name('interviews.store');
    Route::post('interviews/bulk', [AdminInterviewController::class, 'bulk'])
        ->middleware('permission:interviews.bulk|interviews.create|interviews.manage')
        ->name('interviews.bulk');
    Route::get('interviews/{interview}', [AdminInterviewController::class, 'show'])
        ->whereNumber('interview')
        ->name('interviews.show');
    Route::get('interviews/{interview}/edit', [AdminInterviewController::class, 'edit'])
        ->whereNumber('interview')
        ->middleware('permission:interviews.edit|interviews.manage')
        ->name('interviews.edit');
    Route::get('interviews/{interview}/reschedule', [AdminInterviewController::class, 'rescheduleForm'])
        ->whereNumber('interview')
        ->middleware('permission:interviews.edit|interviews.manage')
        ->name('interviews.reschedule');
    Route::post('interviews/{interview}/reschedule', [AdminInterviewController::class, 'reschedule'])
        ->whereNumber('interview')
        ->middleware('permission:interviews.edit|interviews.manage')
        ->name('interviews.reschedule.store');
    Route::get('interviews/{interview}/history', [AdminInterviewController::class, 'history'])
        ->whereNumber('interview')
        ->name('interviews.history');
    Route::put('interviews/{interview}', [AdminInterviewController::class, 'update'])
        ->whereNumber('interview')
        ->middleware('permission:interviews.edit|interviews.manage')
        ->name('interviews.update');
    Route::post('interviews/{interview}/status', [AdminInterviewController::class, 'status'])
        ->whereNumber('interview')
        ->middleware('permission:interviews.edit|interviews.manage')
        ->name('interviews.status');
    Route::post('interviews/{interview}/resend-invitation', [AdminInterviewController::class, 'resendInvitation'])
        ->whereNumber('interview')
        ->middleware('permission:interviews.edit|interviews.manage')
        ->name('interviews.resend');
    Route::delete('interviews/{interview}', [AdminInterviewController::class, 'destroy'])
        ->whereNumber('interview')
        ->middleware('permission:interviews.delete|interviews.manage')
        ->name('interviews.destroy');
});

Route::middleware('permission:candidates.view|candidates.create|candidates.edit|candidates.delete|candidates.export|candidates.notes|candidates.import|candidates.manage')->group(function () {
    Route::get('candidates/create', [CandidateController::class, 'create'])
        ->middleware('permission:candidates.create|candidates.manage')
        ->name('candidates.create');
    Route::post('candidates', [CandidateController::class, 'store'])
        ->middleware('permission:candidates.create|candidates.manage')
        ->name('candidates.store');
    Route::get('candidates/import', [CandidateController::class, 'import'])
        ->middleware('permission:candidates.import|candidates.create|candidates.manage')
        ->name('candidates.import');
    Route::get('candidates/import/template', [CandidateController::class, 'importTemplate'])
        ->middleware('permission:candidates.import|candidates.create|candidates.manage')
        ->name('candidates.import.template');
    Route::post('candidates/import/preview', [CandidateController::class, 'importPreview'])
        ->middleware('permission:candidates.import|candidates.create|candidates.manage')
        ->name('candidates.import.preview');
    Route::post('candidates/import/commit', [CandidateController::class, 'importCommit'])
        ->middleware('permission:candidates.import|candidates.create|candidates.manage')
        ->name('candidates.import.commit');
    Route::get('candidates/export', [CandidateController::class, 'export'])
        ->middleware('permission:candidates.view|candidates.export|candidates.manage')
        ->name('candidates.export');
    Route::get('candidates/{candidate}/edit', [CandidateController::class, 'edit'])
        ->whereNumber('candidate')
        ->middleware('permission:candidates.edit|candidates.manage')
        ->name('candidates.edit');
    Route::put('candidates/{candidate}', [CandidateController::class, 'update'])
        ->whereNumber('candidate')
        ->middleware('permission:candidates.edit|candidates.manage')
        ->name('candidates.update');
    Route::delete('candidates/{candidate}', [CandidateController::class, 'destroy'])
        ->whereNumber('candidate')
        ->middleware('permission:candidates.delete|candidates.manage')
        ->name('candidates.destroy');
    Route::post('candidates/{candidate}/cv', [CandidateController::class, 'uploadCv'])
        ->whereNumber('candidate')
        ->middleware('permission:candidates.edit|candidates.manage')
        ->name('candidates.cv.upload');
    Route::post('candidates/{candidate}/avatar', [CandidateController::class, 'uploadAvatar'])
        ->whereNumber('candidate')
        ->middleware('permission:candidates.edit|candidates.manage')
        ->name('candidates.avatar.upload');
    Route::delete('candidates/{candidate}/notes/{note}', [CandidateController::class, 'destroyNote'])
        ->whereNumber(['candidate', 'note'])
        ->middleware('permission:candidates.notes|candidates.manage')
        ->name('candidates.notes.destroy');
});

Route::middleware('permission:applications.view|applications.create|applications.edit|applications.delete|applications.manage|email_logs.send|communications.send|interviews.bulk|interviews.create|interviews.manage')->group(function () {
    Route::get('applications/create', [AdminApplicationController::class, 'create'])
        ->middleware('permission:applications.create|applications.manage')
        ->name('applications.create');
    Route::post('applications', [AdminApplicationController::class, 'store'])
        ->middleware('permission:applications.create|applications.manage')
        ->name('applications.store');
    Route::post('applications/bulk-reminders', [AdminApplicationController::class, 'bulkReminders'])
        ->middleware('permission:email_logs.send|communications.send|applications.edit|applications.manage')
        ->name('applications.bulk-reminders');
    Route::post('applications/bulk-interviews', [AdminApplicationController::class, 'bulkInterviews'])
        ->middleware('permission:interviews.bulk|interviews.create|interviews.manage')
        ->name('applications.bulk-interviews');
    Route::get('applications/{application}/edit', [AdminApplicationController::class, 'edit'])
        ->whereNumber('application')
        ->middleware('permission:applications.edit|applications.manage')
        ->name('applications.edit');
    Route::put('applications/{application}', [AdminApplicationController::class, 'update'])
        ->whereNumber('application')
        ->middleware('permission:applications.edit|applications.manage')
        ->name('applications.update');
    Route::delete('applications/{application}', [AdminApplicationController::class, 'destroy'])
        ->whereNumber('application')
        ->middleware('permission:applications.delete|applications.manage')
        ->name('applications.destroy');
    Route::post('applications/{application}/restore', [AdminApplicationController::class, 'restore'])
        ->whereNumber('application')
        ->middleware('permission:applications.delete|applications.manage')
        ->name('applications.restore');
});

Route::get('users/{user}', [UserController::class, 'show'])
    ->whereNumber('user')
    ->middleware('permission:users.view')
    ->name('users.show');

Route::middleware('permission:email_logs.view|email_logs.send|communications.view|communications.send')->group(function () {
    Route::get('email-logs', [CommunicationController::class, 'logs'])
        ->middleware('permission:email_logs.view')
        ->name('email-logs.index');
    Route::get('email-logs/{emailLog}', [CommunicationController::class, 'show'])
        ->whereNumber('emailLog')
        ->middleware('permission:email_logs.view')
        ->name('email-logs.show');
    Route::post('email-logs/{emailLog}/resend', [CommunicationController::class, 'resend'])
        ->whereNumber('emailLog')
        ->middleware('permission:email_logs.send')
        ->name('email-logs.resend');
    Route::get('communications', [CommunicationController::class, 'index'])
        ->middleware('permission:communications.view')
        ->name('communications.index');
    Route::post('communications/send', [CommunicationController::class, 'send'])
        ->middleware('permission:communications.send')
        ->name('communications.send');
    Route::post('communications/reminders', [CommunicationController::class, 'reminders'])
        ->middleware('permission:email_logs.send|communications.send')
        ->name('communications.reminders');
});

Route::middleware('permission:email_templates.view|email_templates.create|email_templates.edit|email_templates.delete|email_templates.manage')->group(function () {
    Route::get('email-templates', [EmailTemplateController::class, 'index'])
        ->middleware('permission:email_templates.view|email_templates.manage')
        ->name('email-templates.index');
    Route::get('email-templates/create', [EmailTemplateController::class, 'create'])
        ->middleware('permission:email_templates.create|email_templates.manage')
        ->name('email-templates.create');
    Route::post('email-templates', [EmailTemplateController::class, 'store'])
        ->middleware('permission:email_templates.create|email_templates.manage')
        ->name('email-templates.store');
    Route::get('email-templates/{emailTemplate}', [EmailTemplateController::class, 'show'])
        ->whereNumber('emailTemplate')
        ->middleware('permission:email_templates.view|email_templates.manage')
        ->name('email-templates.show');
    Route::get('email-templates/{emailTemplate}/edit', [EmailTemplateController::class, 'edit'])
        ->whereNumber('emailTemplate')
        ->middleware('permission:email_templates.edit|email_templates.manage')
        ->name('email-templates.edit');
    Route::put('email-templates/{emailTemplate}', [EmailTemplateController::class, 'update'])
        ->whereNumber('emailTemplate')
        ->middleware('permission:email_templates.edit|email_templates.manage')
        ->name('email-templates.update');
    Route::post('email-templates/{emailTemplate}/duplicate', [EmailTemplateController::class, 'duplicate'])
        ->whereNumber('emailTemplate')
        ->middleware('permission:email_templates.create|email_templates.manage')
        ->name('email-templates.duplicate');
    Route::delete('email-templates/{emailTemplate}', [EmailTemplateController::class, 'destroy'])
        ->whereNumber('emailTemplate')
        ->middleware('permission:email_templates.delete|email_templates.manage')
        ->name('email-templates.destroy');
});

Route::get('reports', [ReportController::class, 'index'])
    ->middleware('permission:reports.view')
    ->name('reports.index');
Route::get('reports/{type}/export', [ReportController::class, 'export'])
    ->whereIn('type', ['applications', 'candidates', 'jobs', 'interviews', 'email_logs'])
    ->middleware('permission:reports.export')
    ->name('reports.export');

Route::get('settings', [SettingsController::class, 'index'])
    ->middleware('permission:settings.view|settings.manage')
    ->name('settings.index');
Route::put('settings', [SettingsController::class, 'update'])
    ->middleware('permission:settings.edit|settings.manage')
    ->name('settings.update');
Route::post('settings/upload/{key}', [SettingsController::class, 'upload'])
    ->whereIn('key', ['logo', 'favicon'])
    ->middleware('permission:settings.edit|settings.manage')
    ->name('settings.upload');

Route::get('audit-logs', [AuditLogController::class, 'index'])
    ->middleware('permission:settings.view|settings.manage')
    ->name('audit-logs.index');
Route::get('audit-logs/{auditLog}', [AuditLogController::class, 'show'])
    ->whereNumber('auditLog')
    ->middleware('permission:settings.view|settings.manage')
    ->name('audit-logs.show');

Route::middleware('permission:cms.view|cms.create|cms.edit|cms.delete|cms.manage')->group(function () {
    Route::get('cms', [CmsController::class, 'index'])
        ->middleware('permission:cms.view|cms.manage')
        ->name('cms.index');
    Route::post('cms/upload', [CmsController::class, 'upload'])
        ->middleware('permission:cms.create|cms.edit|cms.manage')
        ->name('cms.upload');
    Route::get('cms/{section}', [CmsController::class, 'section'])
        ->whereIn('section', ['pages', 'posts', 'faqs', 'sections', 'testimonials', 'team', 'enquiries'])
        ->middleware('permission:cms.view|cms.manage')
        ->name('cms.section');
    Route::post('cms/{section}', [CmsController::class, 'store'])
        ->whereIn('section', ['pages', 'posts', 'faqs', 'testimonials', 'team'])
        ->middleware('permission:cms.create|cms.manage')
        ->name('cms.store');
    Route::put('cms/{section}/{record}', [CmsController::class, 'update'])
        ->whereIn('section', ['pages', 'posts', 'faqs', 'sections', 'testimonials', 'team', 'enquiries'])
        ->whereNumber('record')
        ->middleware('permission:cms.edit|cms.manage')
        ->name('cms.update');
    Route::delete('cms/{section}/{record}', [CmsController::class, 'destroy'])
        ->whereIn('section', ['pages', 'posts', 'faqs', 'testimonials', 'team', 'enquiries'])
        ->whereNumber('record')
        ->middleware('permission:cms.delete|cms.manage')
        ->name('cms.destroy');
});
