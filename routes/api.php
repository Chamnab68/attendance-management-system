<?php

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/login', [ApiController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [ApiController::class, 'me']);
        Route::post('/logout', [ApiController::class, 'logout']);
        Route::get('/dashboard', [ApiController::class, 'dashboard']);

        Route::get('/courses', [ApiController::class, 'courses']);
        Route::get('/courses/next-code', [ApiController::class, 'nextCourseCode'])
            ->middleware('role:admin');
        Route::get('/courses/{course}', [ApiController::class, 'course'])
            ->middleware('role:admin,lecturer,dean,vice_dean');
        Route::post('/courses', [ApiController::class, 'createCourse'])
            ->middleware('role:admin');
        Route::delete('/courses/{course}', [ApiController::class, 'deleteCourse'])
            ->middleware('role:admin');
        Route::post('/courses/{course}/enroll', [ApiController::class, 'enroll'])
            ->middleware('role:admin');

        Route::post('/courses/{course}/sessions', [ApiController::class, 'createSession'])
            ->middleware('role:admin,lecturer');
        Route::get('/sessions/{session}/feed', [ApiController::class, 'sessionFeed'])
            ->middleware('role:admin,lecturer');
        Route::post('/sessions/{session}/mark', [ApiController::class, 'markAttendance'])
            ->middleware('role:admin,lecturer');
        Route::post('/sessions/{session}/mark-all-present', [ApiController::class, 'markAllPresent'])
            ->middleware('role:admin,lecturer');
        Route::post('/sessions/{session}/close', [ApiController::class, 'closeSession'])
            ->middleware('role:admin,lecturer');

        Route::post('/scan/check-in', [ApiController::class, 'checkIn'])
            ->middleware('role:student');

        Route::get('/leaves', [ApiController::class, 'leaves']);
        Route::post('/leaves', [ApiController::class, 'createLeave']);
        Route::post('/leaves/{leave}/review', [ApiController::class, 'reviewLeave'])
            ->middleware('role:admin,lecturer,dean,vice_dean');

        Route::get('/staff-attendance', [ApiController::class, 'staffAttendance'])
            ->middleware('role:admin,lecturer,staff,dean,vice_dean');
        Route::post('/staff-attendance/in', [ApiController::class, 'staffCheckIn'])
            ->middleware('role:admin,lecturer,staff,dean,vice_dean');
        Route::post('/staff-attendance/out', [ApiController::class, 'staffCheckOut'])
            ->middleware('role:admin,lecturer,staff,dean,vice_dean');

        Route::get('/users', [ApiController::class, 'users'])
            ->middleware('role:admin');
        Route::post('/users', [ApiController::class, 'createUser'])
            ->middleware('role:admin');
    });
});
