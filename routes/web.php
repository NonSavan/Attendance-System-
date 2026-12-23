<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CheckinController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MakeUpClassController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ReferenceController;
use App\Http\Controllers\TeachingNoteController;
use Illuminate\Support\Facades\Route;

$allRoles = 'role:Admin,Lecturer,Student';
$staffRoles = 'role:Admin,Lecturer';

// ---------------------------------------------------------------------------
// Authentication
// ---------------------------------------------------------------------------
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->middleware($allRoles)->name('logout');

// ---------------------------------------------------------------------------
// Pages (Inertia + Vue)
// ---------------------------------------------------------------------------
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware($staffRoles)->name('dashboard');
Route::get('/my-classes', [PageController::class, 'myClasses'])->middleware('role:Lecturer')->name('my-classes');
Route::get('/make-up-classes', [PageController::class, 'makeUpClasses'])->middleware($staffRoles)->name('make-up-classes');
Route::get('/teaching-notes', [PageController::class, 'teachingNotes'])->middleware('role:Lecturer')->name('teaching-notes');
Route::get('/attendance', [PageController::class, 'attendance'])->middleware($staffRoles)->name('attendance');
Route::get('/history', [PageController::class, 'history'])->middleware($staffRoles)->name('history');
Route::get('/admin', [PageController::class, 'admin'])->middleware('role:Admin')->name('admin');
Route::get('/my-attendance', [PageController::class, 'myAttendance'])->middleware('role:Student')->name('my-attendance');
Route::get('/checkin/{token?}', [CheckinController::class, 'page'])->middleware('role:Student')->name('checkin');
Route::get('/profile', [PageController::class, 'profile'])->middleware($allRoles)->name('profile');

// ---------------------------------------------------------------------------
// JSON API (session cookie + CSRF protected)
// ---------------------------------------------------------------------------
Route::prefix('api')->group(function () use ($allRoles, $staffRoles) {
    // Auth
    Route::post('/auth/login', [AuthController::class, 'login'])->name('api.auth.login');

    Route::middleware($allRoles)->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('api.auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
        Route::post('/auth/change-password', [AuthController::class, 'changePassword'])->name('api.auth.change-password');

        // Student self-service attendance view (also usable by staff with student_id)
        Route::get('/attendance/student', [AttendanceController::class, 'student'])->name('api.attendance.student');
        Route::post('/attendance/student', [AttendanceController::class, 'student'])->name('api.attendance.student.post');
    });

    // Reference data
    Route::middleware($staffRoles)->group(function () {
        Route::get('/majors', [ReferenceController::class, 'majors']);
        Route::get('/academic-years', [ReferenceController::class, 'academicYears']);
        Route::get('/semesters', [ReferenceController::class, 'semesters']);
        Route::get('/classes', [ReferenceController::class, 'classes']);
        Route::get('/subjects', [ReferenceController::class, 'subjects']);
        Route::get('/rooms', [ReferenceController::class, 'rooms']);
        Route::get('/lecturers', [ReferenceController::class, 'lecturers']);
        Route::get('/students', [ReferenceController::class, 'students']);
        Route::get('/assignments', [ReferenceController::class, 'assignments']);

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'data'])->name('api.dashboard');

        // Attendance
        Route::get('/attendance/sheet', [AttendanceController::class, 'sheet']);
        Route::post('/attendance/save', [AttendanceController::class, 'save']);
        Route::post('/attendance/update', [AttendanceController::class, 'update']);
        Route::get('/attendance/history', [AttendanceController::class, 'history']);
        Route::get('/attendance/report', [AttendanceController::class, 'report']);
        Route::get('/attendance/audit', [AttendanceController::class, 'audit']);

        // Lecturer QR check-in management
        Route::post('/checkin/start', [CheckinController::class, 'start']);
        Route::get('/checkin/requests', [CheckinController::class, 'requests']);
        Route::post('/checkin/decide', [CheckinController::class, 'decide']);
        Route::post('/checkin/approve-all', [CheckinController::class, 'approveAll']);
        Route::post('/checkin/update-duration', [CheckinController::class, 'updateDuration']);
        Route::post('/checkin/close', [CheckinController::class, 'close']);

        // Make-up classes (view for both staff roles)
        Route::get('/makeup-classes', [MakeUpClassController::class, 'index'])->name('api.makeup-classes.index');
    });

    // Teacher-only modules
    Route::middleware('role:Lecturer')->group(function () {
        Route::get('/my-classes', [ReferenceController::class, 'myClasses'])->name('api.my-classes.index');
        Route::get('/my-classes/{id}', [ReferenceController::class, 'myClass'])->whereNumber('id')->name('api.my-classes.show');
        Route::get('/makeup-classes/availability', [MakeUpClassController::class, 'availability'])->name('api.makeup-classes.availability');
        Route::post('/makeup-classes', [MakeUpClassController::class, 'store'])->name('api.makeup-classes.store');
        Route::get('/teaching-notes', [TeachingNoteController::class, 'index'])->name('api.teaching-notes.index');
        Route::post('/teaching-notes', [TeachingNoteController::class, 'store'])->name('api.teaching-notes.store');
        Route::match(['put', 'patch'], '/teaching-notes/{id}', [TeachingNoteController::class, 'update'])->whereNumber('id')->name('api.teaching-notes.update');
        Route::delete('/teaching-notes/{id}', [TeachingNoteController::class, 'destroy'])->whereNumber('id')->name('api.teaching-notes.destroy');
    });

    // Student check-in actions
    Route::middleware($allRoles)->group(function () {
        Route::get('/checkin/session', [CheckinController::class, 'session']);
        Route::post('/checkin/submit', [CheckinController::class, 'submit']);
    });

    // Administration (Admin only)
    Route::middleware('role:Admin')->prefix('admin')->group(function () {
        Route::get('/{entity}', [AdminController::class, 'list']);
        Route::get('/{entity}/{id}', [AdminController::class, 'show'])->whereNumber('id');
        Route::post('/{entity}', [AdminController::class, 'store']);
        Route::match(['put', 'patch'], '/{entity}/{id}', [AdminController::class, 'update'])->whereNumber('id');
        Route::post('/{entity}/{id}/deactivate', [AdminController::class, 'deactivate'])->whereNumber('id');
        Route::delete('/{entity}/{id}', [AdminController::class, 'destroy'])->whereNumber('id');
    });

    // Make-up class approval (Admin only)
    Route::middleware('role:Admin')->group(function () {
        Route::post('/makeup-classes/{id}/decide', [MakeUpClassController::class, 'decide'])
            ->whereNumber('id')
            ->name('api.makeup-classes.decide');
    });

    // Backup (Admin only)
    Route::middleware('role:Admin')->prefix('backup')->group(function () {
        Route::get('/info', [BackupController::class, 'info']);
        Route::post('/run', [BackupController::class, 'run']);
        Route::get('/download/{id}', [BackupController::class, 'download'])->whereNumber('id')->name('api.backup.download');
    });
});
