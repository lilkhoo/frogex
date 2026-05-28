<?php

use App\Http\Controllers\Activity\ActivityController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\ProjectAdminController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\Attendance\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DailyTask\DailyTaskController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Project\ProjectDashboardController;
use App\Http\Controllers\Project\ProjectMemberController;
use App\Http\Controllers\Project\ProjectProgressController;
use App\Http\Controllers\Project\ProjectSettingController;
use App\Http\Controllers\ProjectContextController;
use App\Http\Controllers\Request\ManualRequestController;
use App\Http\Controllers\Sales\DailyEntryController;
use App\Http\Controllers\Sales\SalesDashboardController;
use App\Http\Controllers\Sales\SalesTargetController;
use App\Http\Controllers\Team\TeamController;
use Illuminate\Support\Facades\Route;

/* ───────── Public ───────── */

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

/* ───────── Authenticated ───────── */

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    /* Dashboard root: auto-route ke dashboard sesuai konteks */
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    /* Profile */
    Route::get('/me/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/me/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/me/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    /* Notifications */
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    /* Switch project context */
    Route::get('/switch-project/{project}', [ProjectContextController::class, 'switch'])->name('project.switch');

    /* Project-scoped routes */
    Route::prefix('projects/{project}')
        ->middleware('project.access')
        ->group(function () {

            Route::get('/dashboard', [ProjectDashboardController::class, 'show'])->name('project.dashboard');

            /* Attendance */
            Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
            Route::get('/attendance/check-in', [AttendanceController::class, 'checkInForm'])->name('attendance.checkin.form');
            Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])->name('attendance.checkin');
            Route::get('/attendance/check-out', [AttendanceController::class, 'checkOutForm'])->name('attendance.checkout.form');
            Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])->name('attendance.checkout');

            /* BRD FR-003: Break attendance (endpoint baru, terpisah dari check-in/out lama) */
            Route::post('/attendance/break-in',  [AttendanceController::class, 'breakIn'])->name('attendance.breakin');
            Route::post('/attendance/break-out', [AttendanceController::class, 'breakOut'])->name('attendance.breakout');

            /* BRD FR-001: progress proyek (computed on-the-fly) */
            Route::get('/progress', [ProjectProgressController::class, 'show'])->name('project.progress');

            /* Activities */
            Route::get('/activities', [ActivityController::class, 'index'])->name('activities.index');
            Route::get('/activities/create', [ActivityController::class, 'create'])->name('activities.create');
            Route::post('/activities', [ActivityController::class, 'store'])->name('activities.store');
            Route::get('/activities/{activity}', [ActivityController::class, 'show'])->name('activities.show');
            Route::patch('/activities/{activity}', [ActivityController::class, 'update'])->name('activities.update');
            Route::patch('/activities/{activity}/progress', [ActivityController::class, 'updateProgress'])->name('activities.progress');
            Route::post('/activities/{activity}/files', [ActivityController::class, 'uploadFile'])->name('activities.files.store');
            /* BRD FR-004: attach via link (endpoint baru) */
            Route::post('/activities/{activity}/links', [ActivityController::class, 'attachLink'])->name('activities.links.store');
            Route::delete('/activities/{activity}/files/{file}', [ActivityController::class, 'deleteFile'])->name('activities.files.destroy');

            /* Subtask checklist (pengganti slider progress manual) */
            Route::post('/activities/{activity}/tasks',                 [ActivityController::class, 'storeTask'])->name('activities.tasks.store');
            Route::patch('/activities/{activity}/tasks/{task}',         [ActivityController::class, 'updateTask'])->name('activities.tasks.update');
            Route::patch('/activities/{activity}/tasks/{task}/toggle',  [ActivityController::class, 'toggleTask'])->name('activities.tasks.toggle');
            Route::delete('/activities/{activity}/tasks/{task}',        [ActivityController::class, 'destroyTask'])->name('activities.tasks.destroy');

            /* Manual requests */
            Route::get('/requests', [ManualRequestController::class, 'index'])->name('requests.index');
            Route::get('/requests/create', [ManualRequestController::class, 'create'])->name('requests.create');
            Route::post('/requests', [ManualRequestController::class, 'store'])->name('requests.store');
            Route::get('/requests/{req}', [ManualRequestController::class, 'show'])->name('requests.show');

            /* Approval — supervisor / admin_proyek (super_admin auto-pass via middleware) */
            Route::middleware('role.in.project:supervisor,admin_proyek')->group(function () {
                Route::patch('/requests/{req}/approve', [ManualRequestController::class, 'approve'])->name('requests.approve');
                Route::patch('/requests/{req}/reject', [ManualRequestController::class, 'reject'])->name('requests.reject');
            });

            /* Project member management — admin_proyek */
            Route::middleware('role.in.project:admin_proyek')->group(function () {
                Route::get('/members', [ProjectMemberController::class, 'index'])->name('project.members.index');
                Route::post('/members', [ProjectMemberController::class, 'store'])->name('project.members.store');
                Route::patch('/members/{member}', [ProjectMemberController::class, 'update'])->name('project.members.update');
                Route::delete('/members/{member}', [ProjectMemberController::class, 'destroy'])->name('project.members.destroy');
                Route::patch('/settings', [ProjectSettingController::class, 'update'])->name('project.settings.update');
            });

            /* =====  Sales Target & KPI Achievement (modul flowchart) ===== */

            // Dashboard (semua role di project)
            Route::get('/sales/dashboard', [SalesDashboardController::class, 'show'])->name('sales.dashboard');

            // Team path: input harian
            Route::get('/sales/daily',  [DailyEntryController::class, 'index'])->name('sales.daily.index');
            Route::post('/sales/daily', [DailyEntryController::class, 'store'])->name('sales.daily.store');

            // Admin path: kelola target per-karyawan (bulk per periode bulan-tahun)
            Route::middleware('role.in.project:admin_proyek,supervisor')->group(function () {
                Route::get('/sales/targets',                                          [SalesTargetController::class, 'index'])->name('sales.target.index');
                Route::get('/sales/targets/create',                                   [SalesTargetController::class, 'create'])->name('sales.target.create');
                Route::post('/sales/targets',                                         [SalesTargetController::class, 'store'])->name('sales.target.store');
                Route::get('/sales/targets/{year}/{month}/edit',                      [SalesTargetController::class, 'edit'])->name('sales.target.edit')->whereNumber(['year', 'month']);
                Route::patch('/sales/targets/{year}/{month}',                         [SalesTargetController::class, 'update'])->name('sales.target.update')->whereNumber(['year', 'month']);
                Route::delete('/sales/targets/{year}/{month}',                        [SalesTargetController::class, 'destroy'])->name('sales.target.destroy')->whereNumber(['year', 'month']);
                Route::post('/sales/targets/{year}/{month}/breakdown',                [SalesTargetController::class, 'breakdown'])->name('sales.target.breakdown')->whereNumber(['year', 'month']);
                Route::post('/sales/targets/{year}/{month}/publish',                  [SalesTargetController::class, 'publish'])->name('sales.target.publish')->whereNumber(['year', 'month']);
            });

            /* ===== Daily Tasks (personal per user per project, renew daily) ===== */
            Route::get('/tasks/daily',                                            [DailyTaskController::class, 'index'])->name('daily-tasks.index');
            Route::post('/tasks/daily',                                           [DailyTaskController::class, 'store'])->name('daily-tasks.store');
            Route::patch('/tasks/daily/{daily_task}',                             [DailyTaskController::class, 'update'])->name('daily-tasks.update');
            Route::patch('/tasks/daily/{daily_task}/toggle',                      [DailyTaskController::class, 'toggle'])->name('daily-tasks.toggle');
            Route::delete('/tasks/daily/{daily_task}',                            [DailyTaskController::class, 'destroy'])->name('daily-tasks.destroy');

            /* Attachment per Daily Task (file + link) */
            Route::post('/tasks/daily/{daily_task}/files',                        [DailyTaskController::class, 'uploadFile'])->name('daily-tasks.files.store');
            Route::post('/tasks/daily/{daily_task}/links',                        [DailyTaskController::class, 'attachLink'])->name('daily-tasks.links.store');
            Route::delete('/tasks/daily/{daily_task}/files/{file}',               [DailyTaskController::class, 'deleteFile'])->name('daily-tasks.files.destroy');

            /* ===== Export .xls =====
             * - attendance & daily-tasks: semua role di project (karyawan scope-down ke dirinya
             *   sendiri di controller, manager/admin lihat seluruh tim).
             * - sales: hanya supervisor/admin_proyek (super_admin auto-pass via middleware).
             */
            Route::get('/export/attendance',  [ExportController::class, 'attendance'])->name('export.attendance');
            Route::get('/export/daily-tasks', [ExportController::class, 'dailyTasks'])->name('export.daily-tasks');
            Route::middleware('role.in.project:admin_proyek,supervisor')
                ->get('/export/sales',        [ExportController::class, 'salesHistory'])->name('export.sales');
        });

    /* BRD FR-002: Manager — "Tim Saya" (terpisah dari project context) */
    Route::prefix('me/team')->name('team.')->group(function () {
        Route::get('/',          [TeamController::class, 'summary'])->name('summary');
        Route::get('/requests',  [TeamController::class, 'requests'])->name('requests');
        Route::patch('/requests/{req}/approve', [TeamController::class, 'approve'])->name('requests.approve');
        Route::patch('/requests/{req}/reject',  [TeamController::class, 'reject'])->name('requests.reject');
    });

    /* Admin (Super Admin only) */
    Route::middleware('super.admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::resource('projects', ProjectAdminController::class)->except(['show']);
        Route::resource('users', UserAdminController::class);
        Route::patch('users/{user}/toggle-active', [UserAdminController::class, 'toggleActive'])->name('users.toggle-active');
    });

    /* Signed file URLs */
    Route::middleware('signed')->group(function () {
        Route::get('/files/attendance/{file}', [FileController::class, 'attendance'])->name('files.attendance');
        Route::get('/files/activity/{file}',   [FileController::class, 'activity'])->name('files.activity');
        Route::get('/files/request/{file}',    [FileController::class, 'request'])->name('files.request');
        Route::get('/files/daily-task/{file}', [FileController::class, 'dailyTask'])->name('files.daily-task');
    });
});
