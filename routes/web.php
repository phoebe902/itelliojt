<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\Admin\CollegeController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Coordinator\RequirementController;
use App\Http\Controllers\Coordinator\PlacementController;
use App\Http\Controllers\Coordinator\MonitoringController;
use App\Http\Controllers\Coordinator\ReportController;
use App\Http\Controllers\FacultyController;
use App\Http\Controllers\Supervisor\AttendanceController as SupervisorAttendanceController;
use App\Http\Controllers\Supervisor\EvaluationController as SupervisorEvaluationController;
use App\Http\Controllers\Supervisor\ApplicationController as SupervisorApplicationController;
use App\Http\Controllers\Supervisor\AssignTasksController as SupervisorAssignTasksController;
use App\Http\Controllers\Student\RequirementController as StudentRequirementController;
use App\Http\Controllers\Student\AttendanceController as StudentAttendanceController;
use App\Http\Controllers\Student\CompanyController as StudentCompanyController;
use App\Http\Controllers\Student\TasksController as StudentTasksController;
use App\Http\Controllers\Student\AccomplishmentController as StudentAccomplishmentController;
use App\Http\Controllers\Student\ProgressController as StudentProgressController;
use App\Http\Controllers\Student\NotificationController as StudentNotificationController;
use App\Http\Controllers\Coordinator\NotificationController as CoordinatorNotificationController;
use App\Http\Controllers\ProgressNoteController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\MonitoringReportController;
use App\Http\Controllers\Coordinator\CompletionController;
use App\Http\Controllers\Coordinator\PlanController as CoordinatorPlanController;
use App\Http\Controllers\Student\PlanController as StudentPlanController;
use App\Http\Controllers\Supervisor\RescheduleController as SupervisorRescheduleController;

Route::middleware('auth')->get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::middleware(['auth', 'throttle:60,1'])->get('/search', \App\Http\Controllers\SearchController::class)->name('search');

// Staff-only pages (students and company supervisors have their own menus)
Route::middleware(['auth', 'role:administrator,coordinator,faculty_supervisor'])->group(function () {
    Route::get('/students', [StudentController::class, 'index'])->name('students.index');
    Route::get('/students/{student}', [StudentController::class, 'show'])->whereNumber('student')->name('students.show');
    Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
    Route::get('/companies/{company}', [CompanyController::class, 'show'])->whereNumber('company')->name('companies.show');
    Route::get('/companies/{company}/ratings', [CompanyController::class, 'ratings'])->whereNumber('company')->name('companies.ratings');
});

Route::middleware(['auth', 'role:coordinator,faculty_supervisor'])->post('evaluations/remind', [EvaluationController::class, 'remind'])->name('evaluations.remind');

// Oversight pages: coordinators and faculty, and the administrator (view only)
Route::middleware(['auth', 'role:administrator,coordinator,faculty_supervisor'])->group(function () {
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/analytics/export', [AnalyticsController::class, 'export'])->name('analytics.export');
    Route::get('/evaluations', [EvaluationController::class, 'index'])->name('evaluations.index');
    Route::get('evaluations/{evaluation}/pdf', [EvaluationController::class, 'pdf'])->whereNumber('evaluation')->name('evaluations.pdf');
});


Route::view('/privacy', 'privacy')->name('privacy');

// Email verification (the link is signed; people are not signed in yet when they click it)
Route::get('/email/verify/{id}/{hash}', [\App\Http\Controllers\EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:12,1'])->whereNumber('id')->name('verification.verify');
Route::post('/email/resend', [\App\Http\Controllers\EmailVerificationController::class, 'resend'])
    ->middleware('throttle:3,1')->name('verification.resend');

// Every signed-in user can change their own password
Route::middleware('auth')->group(function () {
    Route::get('/account/password', [\App\Http\Controllers\AccountController::class, 'password'])->name('account.password');
    Route::put('/account/password', [\App\Http\Controllers\AccountController::class, 'updatePassword'])->name('account.password.update');
    Route::put('/account/email-preferences', [\App\Http\Controllers\AccountController::class, 'updateEmailPreferences'])->name('account.email.update');
});

// Uploaded documents: served privately, only to people allowed to see them
Route::middleware('auth')->get('/files/{kind}/{id}', [\App\Http\Controllers\FileController::class, 'show'])->whereNumber('id')->name('files.show');

// Logos for printed reports: the university's (set by the administrator) and each college's (set by its coordinator)
Route::middleware('auth')->group(function () {
    Route::get('/branding/school-logo', [\App\Http\Controllers\BrandingController::class, 'schoolLogo'])->name('branding.school-logo');
    Route::get('/branding/college-logo/{college}', [\App\Http\Controllers\BrandingController::class, 'collegeLogo'])->whereNumber('college')->name('branding.college-logo');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:6,1')->name('login.store');

    Route::get('/forgot-password', [\App\Http\Controllers\PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1')->name('register.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
Route::middleware(['auth', 'role:coordinator,faculty_supervisor'])->group(function () {
    Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule.index');
    Route::post('/schedule', [ScheduleController::class, 'store'])->name('schedule.store');
    Route::put('/schedule/{event}', [ScheduleController::class, 'update'])->whereNumber('event')->name('schedule.update');
    Route::delete('/schedule/{event}', [ScheduleController::class, 'destroy'])->whereNumber('event')->name('schedule.destroy');
});

Route::middleware(['auth', 'role:administrator'])->group(function () {

    Route::prefix('admin')->name('admin.')->group(function () {
        // Users
        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('users', [AdminUserController::class, 'store'])->name('users.store');
        Route::patch('users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::put('users/{user}', [AdminUserController::class, 'save'])->name('users.save');
        Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

        // Holidays
        Route::get('holidays', [\App\Http\Controllers\Admin\HolidayController::class, 'index'])->name('holidays.index');
        Route::post('holidays', [\App\Http\Controllers\Admin\HolidayController::class, 'store'])->name('holidays.store');
        Route::post('holidays/standard', [\App\Http\Controllers\Admin\HolidayController::class, 'seed'])->name('holidays.seed');
        Route::delete('holidays/{holiday}', [\App\Http\Controllers\Admin\HolidayController::class, 'destroy'])->name('holidays.destroy');

        // Colleges
        Route::get('colleges', [CollegeController::class, 'index'])->name('colleges.index');
        Route::post('colleges', [CollegeController::class, 'store'])->name('colleges.store');
        Route::put('colleges/{college}', [CollegeController::class, 'update'])->name('colleges.update');
        Route::delete('colleges/{college}', [CollegeController::class, 'destroy'])->name('colleges.destroy');

        // Programs
        Route::get('programs', [ProgramController::class, 'index'])->name('programs.index');
        Route::post('programs', [ProgramController::class, 'store'])->name('programs.store');
        Route::put('programs/{program}', [ProgramController::class, 'update'])->name('programs.update');
        Route::delete('programs/{program}', [ProgramController::class, 'destroy'])->name('programs.destroy');

        // Eligible students (CSV import)
        Route::get('students/import', [\App\Http\Controllers\Admin\StudentImportController::class, 'index'])->name('students.import');
        Route::post('students/import', [\App\Http\Controllers\Admin\StudentImportController::class, 'store'])->name('students.import.store');
        Route::get('students/import/template', [\App\Http\Controllers\Admin\StudentImportController::class, 'template'])->name('students.import.template');

        // System settings
        // Audit trail
        Route::get('audit', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('audit/export', [AuditLogController::class, 'export'])->name('audit.export');

        // Backup and restore
        Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('backups', [BackupController::class, 'store'])->name('backups.store');
        Route::get('backups/{file}', [BackupController::class, 'download'])->name('backups.download');
        Route::post('backups/{file}/restore', [BackupController::class, 'restore'])->name('backups.restore');
        Route::delete('backups/{file}', [BackupController::class, 'destroy'])->name('backups.destroy');

        Route::post('settings/school-logo', [\App\Http\Controllers\BrandingController::class, 'storeSchoolLogo'])->name('settings.school-logo.store');
        Route::delete('settings/school-logo', [\App\Http\Controllers\BrandingController::class, 'destroySchoolLogo'])->name('settings.school-logo.destroy');
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('settings/test-email', [SettingController::class, 'testEmail'])->name('settings.test-email');
        Route::post('settings/send-reminders', [SettingController::class, 'sendReminders'])->name('settings.send-reminders');
    });

    Route::get('companies/create', [CompanyController::class, 'create'])->name('companies.create');
    Route::post('companies', [CompanyController::class, 'store'])->name('companies.store');
    Route::get('companies/{company}/edit', [CompanyController::class, 'edit'])->name('companies.edit');
    Route::put('companies/{company}', [CompanyController::class, 'update'])->name('companies.update');
    Route::delete('companies/{company}', [CompanyController::class, 'destroy'])->name('companies.destroy');
});
// Coordinator: read AND write
Route::middleware(['auth', 'role:coordinator'])->group(function () {
    // The requirement list (before / during / after OJT) is set up by the OJT coordinator
    Route::post('requirements', [RequirementController::class, 'store'])->name('requirements.store');
    Route::put('requirements/phase-deadline', [RequirementController::class, 'phaseDeadline'])->name('requirements.phase-deadline');
    Route::put('requirements/{requirement}', [RequirementController::class, 'update'])->name('requirements.update');
    Route::delete('requirements/{requirement}', [RequirementController::class, 'destroy'])->name('requirements.destroy');
    Route::post('requirements/record', [RequirementController::class, 'record'])->name('requirements.record');
    Route::patch('requirement-submissions/{submission}', [RequirementController::class, 'review'])->name('requirements.review');

    Route::get('notifications', [CoordinatorNotificationController::class, 'index'])->name('coordinator.notifications.index');

    // Risk indicator settings (coordinator only)
    Route::get('risk-settings', [\App\Http\Controllers\Coordinator\RiskSettingController::class, 'edit'])->name('risk-settings.edit');
    Route::put('risk-settings', [\App\Http\Controllers\Coordinator\RiskSettingController::class, 'update'])->name('risk-settings.update');

    // Evaluation form (sections and rows the company supervisor rates): each coordinator can customise it
    Route::get('evaluation-form', [\App\Http\Controllers\Admin\EvaluationFormController::class, 'edit'])->name('evaluation-form.edit');
    Route::put('evaluation-form', [\App\Http\Controllers\Admin\EvaluationFormController::class, 'update'])->name('evaluation-form.update');
    Route::post('evaluation-form/reset', [\App\Http\Controllers\Admin\EvaluationFormController::class, 'reset'])->name('evaluation-form.reset');


    // College profile (logo for accomplishment reports)
    Route::get('college/profile', [\App\Http\Controllers\BrandingController::class, 'collegeProfile'])->name('college.profile');
    Route::post('college/profile/logo', [\App\Http\Controllers\BrandingController::class, 'storeCollegeLogo'])->name('college.profile.logo.store');
    Route::delete('college/profile/logo', [\App\Http\Controllers\BrandingController::class, 'destroyCollegeLogo'])->name('college.profile.logo.destroy');

    // My college: partner companies and faculty supervisors
    Route::get('college/faculty', [\App\Http\Controllers\Coordinator\FacultyManagementController::class, 'index'])->name('college.faculty.index');
    Route::patch('college/faculty/{user}', [\App\Http\Controllers\Coordinator\FacultyManagementController::class, 'status'])->name('college.faculty.status');
    Route::put('college/faculty/{user}/companies', [\App\Http\Controllers\Coordinator\FacultyManagementController::class, 'companies'])->name('college.faculty.companies');
    Route::post('college/faculty/{user}/students', [\App\Http\Controllers\Coordinator\FacultyManagementController::class, 'assign'])->name('college.faculty.assign');
    Route::delete('college/faculty/{user}/students/{student}', [\App\Http\Controllers\Coordinator\FacultyManagementController::class, 'release'])->name('college.faculty.release');

    Route::post('placements', [PlacementController::class, 'store'])->name('placements.store');
    Route::patch('placements/{placement}', [PlacementController::class, 'update'])->name('placements.update');

    Route::patch('monitoring/{student}/risk', [MonitoringController::class, 'updateRisk'])->name('monitoring.risk');
    Route::patch('plans/{plan}', [CoordinatorPlanController::class, 'decide'])->name('plans.decide');
    Route::patch('plans/{plan}/close', [CoordinatorPlanController::class, 'close'])->name('plans.close');
    Route::post('plans/{plan}/require', [CoordinatorPlanController::class, 'requireAction'])->name('plans.require');
    Route::patch('plan-items/{item}/confirm', [CoordinatorPlanController::class, 'confirm'])->name('plans.items.confirm');
    Route::post('completion/{student}/complete', [CompletionController::class, 'complete'])->name('completion.complete');
    Route::patch('completion/{student}/reopen', [CompletionController::class, 'reopen'])->name('completion.reopen');
});

// Pages faculty supervisors may also open (view only)
Route::middleware(['auth', 'role:coordinator,faculty_supervisor,administrator'])->group(function () {
    Route::get('reports/{report}/download', [ReportController::class, 'download'])->name('reports.download');
});

Route::middleware(['auth', 'role:coordinator,administrator'])->group(function () {
    Route::get('completion', [CompletionController::class, 'index'])->name('completion.index');
});

Route::middleware(['auth', 'role:coordinator,faculty_supervisor,administrator'])->group(function () {
    Route::get('requirements', [RequirementController::class, 'index'])->name('requirements.index');
    Route::get('placements', [PlacementController::class, 'index'])->name('placements.index');
    Route::get('monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
    Route::get('plans', [CoordinatorPlanController::class, 'index'])->name('plans.index');
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('applications', [\App\Http\Controllers\Coordinator\ApplicationController::class, 'index'])->name('applications.index');
});

// Students (only coordinators and administrators may change records)
Route::middleware(['auth', 'role:coordinator,administrator'])->group(function () {
Route::get('students/export', [StudentController::class, 'export'])->name('students.export');
Route::post('students/{student}/account', [\App\Http\Controllers\StudentAccountController::class, 'store'])->whereNumber('student')->name('students.account.store');
Route::post('students/bulk', [StudentController::class, 'bulk'])->name('students.bulk');
Route::get('students/create', [StudentController::class, 'create'])->name('students.create');
Route::post('students', [StudentController::class, 'store'])->name('students.store');
Route::get('students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
Route::put('students/{student}', [StudentController::class, 'update'])->name('students.update');
Route::delete('students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
});

// Notification inbox for roles without their own inbox page
Route::middleware(['auth', 'role:faculty_supervisor,company_supervisor,administrator'])->group(function () {
    Route::get('inbox', [\App\Http\Controllers\InboxController::class, 'index'])->name('inbox.index');
    Route::post('inbox/read', [\App\Http\Controllers\InboxController::class, 'markRead'])->name('inbox.read');
});

// Monitoring reports: faculty write their own, everyone in oversight can read
Route::middleware(['auth', 'role:faculty_supervisor,coordinator,administrator'])->group(function () {
    Route::get('monitoring-reports', [MonitoringReportController::class, 'index'])->name('monitoring-reports.index');
});
Route::middleware(['auth', 'role:faculty_supervisor'])->post('monitoring-reports', [MonitoringReportController::class, 'store'])->name('monitoring-reports.store');
Route::middleware(['auth', 'role:faculty_supervisor'])->delete('monitoring-reports/{report}', [MonitoringReportController::class, 'destroy'])->name('monitoring-reports.destroy');

// Faculty Supervisor
Route::middleware(['auth', 'role:faculty_supervisor'])->prefix('faculty')->name('faculty.')->group(function () {
    Route::get('students', [FacultyController::class, 'index'])->name('students.index');
    Route::get('students/{student}', [StudentController::class, 'show'])->name('students.show');
});

// Progress notes: supervisors (own students only), coordinators and administrators
Route::middleware(['auth', 'role:faculty_supervisor,coordinator,administrator'])->group(function () {
    Route::post('students/{student}/notes', [ProgressNoteController::class, 'store'])->name('notes.store');
    Route::patch('notes/{note}/resolve', [ProgressNoteController::class, 'resolve'])->name('notes.resolve');
    Route::delete('notes/{note}', [ProgressNoteController::class, 'destroy'])->name('notes.destroy');
});

// Student / intern module
Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('requirements', [StudentRequirementController::class, 'index'])->name('requirements.index');
    Route::post('requirements/{requirement}', [StudentRequirementController::class, 'store'])->name('requirements.store');

    Route::get('attendance', [StudentAttendanceController::class, 'index'])->name('attendance.index');
    Route::get('attendance/dtr', [StudentAttendanceController::class, 'dtr'])->name('attendance.dtr');
    Route::get('attendance/dtr/preview', [StudentAttendanceController::class, 'dtrPreview'])->name('attendance.dtr.preview');
    Route::post('attendance/rest-days', [\App\Http\Controllers\Student\RestDayController::class, 'store'])->name('restdays.store');
    Route::delete('attendance/rest-days/{restDay}', [\App\Http\Controllers\Student\RestDayController::class, 'destroy'])->name('restdays.destroy');
    Route::post('attendance/clock', [StudentAttendanceController::class, 'clock'])->name('attendance.clock');
    Route::post('attendance/corrections', [\App\Http\Controllers\Student\AttendanceCorrectionController::class, 'store'])->name('attendance.corrections.store');

    Route::get('companies', [StudentCompanyController::class, 'index'])->name('companies.index');
    Route::post('companies/{company}/apply', [StudentCompanyController::class, 'apply'])->name('companies.apply');

    Route::get('tasks', [StudentTasksController::class, 'index'])->name('tasks.index');
    Route::post('tasks/{task}/submit', [StudentTasksController::class, 'submit'])->name('tasks.submit');
    Route::post('tasks/{task}/reschedule', [StudentTasksController::class, 'reschedule'])->name('tasks.reschedule');

    Route::get('plan', [StudentPlanController::class, 'index'])->name('plan.index');
    Route::post('plan', [StudentPlanController::class, 'store'])->name('plan.store');
    Route::post('plan/{plan}/abandon', [StudentPlanController::class, 'abandon'])->name('plan.abandon');
    Route::post('plan/items/{item}/done', [StudentPlanController::class, 'done'])->name('plan.items.done');

    Route::get('accomplishment', [StudentAccomplishmentController::class, 'index'])->name('accomplishment.index');
    Route::get('progress', [StudentProgressController::class, 'index'])->name('progress.index');
    Route::post('progress/catch-up', [StudentProgressController::class, 'catchUp'])->name('progress.catchup');

    Route::post('company-rating', [\App\Http\Controllers\Student\CompanyRatingController::class, 'store'])->name('company-rating.store');
    Route::get('evaluations', [\App\Http\Controllers\Student\EvaluationController::class, 'index'])->name('evaluations.index');
    Route::get('evaluations/{evaluation}/pdf', [\App\Http\Controllers\Student\EvaluationController::class, 'pdf'])->whereNumber('evaluation')->name('evaluations.pdf');

    Route::get('notifications', [StudentNotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read', [StudentNotificationController::class, 'markRead'])->name('notifications.read');
});

// Company supervisor module
Route::middleware(['auth', 'role:company_supervisor'])->prefix('supervisor')->name('supervisor.')->group(function () {
    Route::get('company', [\App\Http\Controllers\Supervisor\CompanyProfileController::class, 'edit'])->name('company.edit');
    Route::put('company', [\App\Http\Controllers\Supervisor\CompanyProfileController::class, 'update'])->name('company.update');
    Route::get('interns/{student}', [\App\Http\Controllers\Supervisor\InternController::class, 'show'])->whereNumber('student')->name('interns.show');
    Route::get('start-dates', [\App\Http\Controllers\Supervisor\StartController::class, 'index'])->name('starts.index');
    Route::post('start-dates/{student}', [\App\Http\Controllers\Supervisor\StartController::class, 'store'])->whereNumber('student')->name('starts.store');
    Route::get('rest-days', [\App\Http\Controllers\Supervisor\RestDayController::class, 'index'])->name('restdays.index');
    Route::patch('rest-days/{restDay}', [\App\Http\Controllers\Supervisor\RestDayController::class, 'decide'])->name('restdays.decide');
    Route::get('reschedules', [SupervisorRescheduleController::class, 'index'])->name('reschedules.index');
    Route::patch('reschedules/{reschedule}', [SupervisorRescheduleController::class, 'decide'])->name('reschedules.decide');
    Route::patch('catch-up-plans/{plan}', [\App\Http\Controllers\Supervisor\CatchupPlanController::class, 'decide'])->name('catchups.decide');
    Route::get('corrections', [\App\Http\Controllers\Supervisor\CorrectionController::class, 'index'])->name('corrections.index');
    Route::patch('corrections/{correction}', [\App\Http\Controllers\Supervisor\CorrectionController::class, 'decide'])->name('corrections.decide');
    Route::get('attendance', [SupervisorAttendanceController::class, 'index'])->name('attendance.index');
    Route::post('attendance/verify', [SupervisorAttendanceController::class, 'verify'])->name('attendance.verify');
    Route::post('attendance/{log}/reset', [SupervisorAttendanceController::class, 'reset'])->name('attendance.reset');
    Route::post('attendance/{log}/flag', [SupervisorAttendanceController::class, 'flag'])->name('attendance.flag');

    Route::get('evaluations', [SupervisorEvaluationController::class, 'index'])->name('evaluations.index');
    Route::post('evaluations/{student}', [SupervisorEvaluationController::class, 'save'])->name('evaluations.save');
    Route::get('evaluations/{student}/pdf', [SupervisorEvaluationController::class, 'pdf'])->name('evaluations.pdf');
    Route::post('evaluations/{student}/sign', [SupervisorEvaluationController::class, 'sign'])->middleware('throttle:6,1')->name('evaluations.sign');

    Route::get('applications', [SupervisorApplicationController::class, 'index'])->name('applications.index');
    Route::post('applications/{application}', [SupervisorApplicationController::class, 'decide'])->name('applications.decide');

    Route::get('assign', [SupervisorAssignTasksController::class, 'index'])->name('assigntasks.index');
    Route::post('assign/{student}', [SupervisorAssignTasksController::class, 'store'])->name('assigntasks.store');
    Route::post('assign/tasks/{task}/review', [SupervisorAssignTasksController::class, 'review'])->name('assigntasks.review');
    Route::post('assign/tasks/{task}/fixed', [SupervisorAssignTasksController::class, 'fixed'])->name('assigntasks.fixed');
    Route::delete('assign/tasks/{task}', [SupervisorAssignTasksController::class, 'destroy'])->name('assigntasks.destroy');
});
