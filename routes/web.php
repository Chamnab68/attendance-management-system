<?php

use App\Http\Controllers\{AuditController, AuthController, CourseController, DashboardController, LeaveController, ReportController, ScanController, SessionController, StaffController, UserController};
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::post('/language', function (Request $request) {
    $locale = $request->input('locale');
    abort_unless(in_array($locale, ['km', 'en'], true), 422, 'Invalid language.');

    $returnTo = $request->input('return_to', '/');
    $parts = is_string($returnTo) ? parse_url($returnTo) : false;
    abort_unless(
        is_array($parts)
            && isset($parts['path'])
            && str_starts_with($parts['path'], '/')
            && !str_starts_with($parts['path'], '//')
            && !isset($parts['host'])
            && !isset($parts['scheme'])
            && !str_contains($parts['path'], '\\'),
        422,
        'Invalid return path.'
    );

    $request->session()->put('locale', $locale);

    return redirect()->to($returnTo);
});

Route::get('/login', [AuthController::class, 'show'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1'); // brute-force protection
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');

Route::get('/app/{any?}', fn () => view('app'))->where('any', '.*');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::post('/profile/photo', [ProfileController::class, 'update']);
    Route::delete('/profile/photo', [ProfileController::class, 'destroy']);

    // Student
    Route::middleware('role:student')->group(function () {
        Route::get('/scan', [ScanController::class, 'show']);
        Route::post('/scan', [ScanController::class, 'store'])->middleware('throttle:20,1');
    });

    // Leave (everyone requests; lecturer/admin review)
    Route::get('/leaves', [LeaveController::class, 'index']);
    Route::post('/leaves', [LeaveController::class, 'store']);
    Route::post('/leaves/{leave}/review', [LeaveController::class, 'review'])->middleware('role:admin,lecturer,dean,vice_dean');

    // Staff / lecturer / admin check-in
    Route::middleware('role:admin,lecturer,staff,dean,vice_dean')->group(function () {
        Route::get('/staff-attendance', [StaffController::class, 'index']);
        Route::post('/staff-attendance/in', [StaffController::class, 'checkIn']);
        Route::post('/staff-attendance/out', [StaffController::class, 'checkOut']);
    });

    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/courses/next-code', [CourseController::class, 'nextCode'])
        ->middleware('role:admin');
    Route::get('/courses/{course}', [CourseController::class, 'show'])
        ->middleware('role:admin,lecturer,dean,vice_dean');

    Route::middleware('role:admin,lecturer')->group(function () {
        Route::post('/courses/{course}/sessions', [SessionController::class, 'store']);
        Route::get('/sessions/{session}', [SessionController::class, 'show']);
        Route::get('/sessions/{session}/feed', [SessionController::class, 'feed']);
        Route::post('/sessions/{session}/mark', [SessionController::class, 'mark']);
        Route::post('/sessions/{session}/mark-all-present', [SessionController::class, 'markAllPresent']);
        Route::post('/sessions/{session}/close', [SessionController::class, 'close']);
    });

    Route::middleware('role:admin,lecturer,dean,vice_dean')->group(function () {
        Route::get('/reports', [ReportController::class, 'index']);
        Route::get('/reports/export', [ReportController::class, 'export']);
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::get('/users/next-code/{role}', [UserController::class, 'nextCode']);
        Route::post('/users/{user}/reset-device', [UserController::class, 'resetDevice']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);
        Route::post('/courses', [CourseController::class, 'store']);
        Route::delete('/courses/{course}', [CourseController::class, 'destroy']);
        Route::post('/courses/{course}/enroll', [CourseController::class, 'enroll']);
        Route::delete('/courses/{course}/students/{user}', [CourseController::class, 'unenroll']);
        Route::get('/audit', [AuditController::class, 'index']);
    });
});
