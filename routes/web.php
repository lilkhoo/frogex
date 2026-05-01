<?php

use App\Http\Controllers\Activity\ActivityController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\ProjectAdminController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\Attendance\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Project\ProjectDashboardController;
use App\Http\Controllers\Project\ProjectMemberController;
use App\Http\Controllers\Project\ProjectSettingController;
use App\Http\Controllers\ProjectContextController;
use App\Http\Controllers\Request\ManualRequestController;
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

            /* Activities */
            Route::get('/activities', [ActivityController::class, 'index'])->name('activities.index');
            Route::get('/activities/create', [ActivityController::class, 'create'])->name('activities.create');
            Route::post('/activities', [ActivityController::class, 'store'])->name('activities.store');
            Route::get('/activities/{activity}', [ActivityController::class, 'show'])->name('activities.show');
            Route::patch('/activities/{activity}', [ActivityController::class, 'update'])->name('activities.update');
            Route::patch('/activities/{activity}/progress', [ActivityController::class, 'updateProgress'])->name('activities.progress');
            Route::post('/activities/{activity}/files', [ActivityController::class, 'uploadFile'])->name('activities.files.store');
            Route::delete('/activities/{activity}/files/{file}', [ActivityController::class, 'deleteFile'])->name('activities.files.destroy');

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
        Route::get('/files/activity/{file}', [FileController::class, 'activity'])->name('files.activity');
        Route::get('/files/request/{file}', [FileController::class, 'request'])->name('files.request');
    });
});
