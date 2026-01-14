<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\MajorController;
use App\Http\Controllers\Api\ProgramController;
use App\Http\Controllers\Api\TeacherController;
use App\Http\Controllers\Api\ClassController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\EnrollmentController;
use App\Http\Controllers\Api\AttendanceController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public API routes (Read-only - require authentication)
Route::middleware('auth:sanctum')->group(function () {
    // Major Routes (Read only)
    Route::get('/majors', [MajorController::class, 'index']);
    Route::get('/majors/{id}', [MajorController::class, 'show']);

    // Program Routes (Read only)
    Route::get('/programs', [ProgramController::class, 'index']);
    Route::get('/programs/{id}', [ProgramController::class, 'show']);
    Route::get('/majors/{id}/programs', [ProgramController::class, 'getByMajor']);

    // Teacher Routes (Read only)
    Route::get('/teachers', [TeacherController::class, 'index']);
    Route::get('/teachers/{id}', [TeacherController::class, 'show']);

    // Class Routes (Read only)
    Route::get('/classes', [ClassController::class, 'index']);
    Route::get('/classes/{id}', [ClassController::class, 'show']);
    Route::get('/programs/{id}/classes', [ClassController::class, 'getByProgram']);

    // Schedule Routes (Read only)
    Route::get('/schedules', [ScheduleController::class, 'index']);
    Route::get('/schedules/{id}', [ScheduleController::class, 'show']);
    Route::get('/classes/{id}/schedules', [ScheduleController::class, 'getByClass']);

    // Student Routes (Read only for own data)
    Route::get('/students/{id}/classes', [StudentController::class, 'getClasses']);
    Route::get('/students/{id}/attendances', [StudentController::class, 'getAttendances']);

    // Attendance Routes (Students can mark their own attendance)
    Route::post('/attendances/mark', [AttendanceController::class, 'markAttendance']);
    Route::get('/attendances/student/{id}/stats', [AttendanceController::class, 'getStudentStats']);
});

// Staff-only API routes (Create, Update, Delete)
Route::middleware(['auth:sanctum', 'staff'])->group(function () {
    // Major Routes (Staff only)
    Route::post('/majors', [MajorController::class, 'store']);
    Route::put('/majors/{id}', [MajorController::class, 'update']);
    Route::delete('/majors/{id}', [MajorController::class, 'destroy']);

    // Program Routes (Staff only)
    Route::post('/programs', [ProgramController::class, 'store']);
    Route::put('/programs/{id}', [ProgramController::class, 'update']);
    Route::delete('/programs/{id}', [ProgramController::class, 'destroy']);

    // Teacher Routes (Staff only)
    Route::post('/teachers', [TeacherController::class, 'store']);
    Route::put('/teachers/{id}', [TeacherController::class, 'update']);
    Route::delete('/teachers/{id}', [TeacherController::class, 'destroy']);

    // Class Routes (Staff only)
    Route::post('/classes', [ClassController::class, 'store']);
    Route::put('/classes/{id}', [ClassController::class, 'update']);
    Route::delete('/classes/{id}', [ClassController::class, 'destroy']);

    // Schedule Routes (Staff only)
    Route::post('/schedules', [ScheduleController::class, 'store']);
    Route::put('/schedules/{id}', [ScheduleController::class, 'update']);
    Route::delete('/schedules/{id}', [ScheduleController::class, 'destroy']);

    // Student Routes (Staff only)
    Route::get('/students', [StudentController::class, 'index']);
    Route::post('/students', [StudentController::class, 'store']);
    Route::get('/students/{id}', [StudentController::class, 'show']);
    Route::put('/students/{id}', [StudentController::class, 'update']);
    Route::delete('/students/{id}', [StudentController::class, 'destroy']);
    Route::post('/students/{id}/reset-password', [StudentController::class, 'resetPassword']);

    // Enrollment Routes (Staff only)
    Route::post('/enrollments/enroll', [EnrollmentController::class, 'enroll']);
    Route::post('/enrollments/unenroll', [EnrollmentController::class, 'unenroll']);
    Route::post('/enrollments/bulk-enroll', [EnrollmentController::class, 'bulkEnroll']);
    Route::post('/enrollments/bulk-unenroll', [EnrollmentController::class, 'bulkUnenroll']);
    Route::get('/classes/{id}/students', [EnrollmentController::class, 'getClassStudents']);

    // Attendance Routes (Staff only - for viewing and management)
    Route::get('/attendances', [AttendanceController::class, 'index']);
    Route::get('/attendances/schedule/{id}', [AttendanceController::class, 'getBySchedule']);
    Route::get('/attendances/class/{id}', [AttendanceController::class, 'getByClass']);
    Route::delete('/attendances/{id}', [AttendanceController::class, 'destroy']);
});
