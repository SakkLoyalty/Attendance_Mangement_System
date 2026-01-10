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

// Major Routes
Route::prefix('majors')->group(function () {
    // Route::get('/', [MajorController::class, 'index']);
    // Route::post('/', [MajorController::class, 'store']);
    // Route::get('/{id}', [MajorController::class, 'show']);
    // Route::put('/{id}', [MajorController::class, 'update']);
    // Route::delete('/{id}', [MajorController::class, 'destroy']);
    
    // Get programs by major
    Route::get('/{id}/programs', [ProgramController::class, 'getByMajor']);
});

// Program Routes
Route::prefix('programs')->group(function () {
    Route::get('/', [ProgramController::class, 'index']);
    Route::post('/', [ProgramController::class, 'store']);
    Route::get('/{id}', [ProgramController::class, 'show']);
    Route::put('/{id}', [ProgramController::class, 'update']);
    Route::delete('/{id}', [ProgramController::class, 'destroy']);
    
    // Get classes by program
    Route::get('/{id}/classes', [ClassController::class, 'getByProgram']);
});

// Teacher Routes
Route::prefix('teachers')->group(function () {
    Route::get('/', [TeacherController::class, 'index']);
    Route::post('/', [TeacherController::class, 'store']);
    Route::get('/{id}', [TeacherController::class, 'show']);
    Route::put('/{id}', [TeacherController::class, 'update']);
    Route::delete('/{id}', [TeacherController::class, 'destroy']);
});

// Class Routes
Route::prefix('classes')->group(function () {
    Route::get('/', [ClassController::class, 'index']);
    Route::post('/', [ClassController::class, 'store']);
    Route::get('/{id}', [ClassController::class, 'show']);
    Route::put('/{id}', [ClassController::class, 'update']);
    Route::delete('/{id}', [ClassController::class, 'destroy']);
    
    // Get schedules by class
    Route::get('/{id}/schedules', [ScheduleController::class, 'getByClass']);
});

// Schedule Routes
Route::prefix('schedules')->group(function () {
    Route::get('/', [ScheduleController::class, 'index']);
    Route::post('/', [ScheduleController::class, 'store']);
    Route::get('/{id}', [ScheduleController::class, 'show']);
    Route::put('/{id}', [ScheduleController::class, 'update']);
    Route::delete('/{id}', [ScheduleController::class, 'destroy']);
});

// Student Routes
Route::prefix('students')->group(function () {
    Route::get('/', [StudentController::class, 'index']);
    Route::post('/', [StudentController::class, 'store']);
    Route::get('/{id}', [StudentController::class, 'show']);
    Route::put('/{id}', [StudentController::class, 'update']);
    Route::delete('/{id}', [StudentController::class, 'destroy']);
    
    // Get student's classes
    Route::get('/{id}/classes', [StudentController::class, 'getClasses']);
    
    // Get student's attendance history
    Route::get('/{id}/attendances', [StudentController::class, 'getAttendances']);
    
    // Reset student password
    Route::post('/{id}/reset-password', [StudentController::class, 'resetPassword']);
});

// Enrollment Routes
Route::prefix('enrollments')->group(function () {
    Route::post('/enroll', [EnrollmentController::class, 'enroll']);
    Route::post('/unenroll', [EnrollmentController::class, 'unenroll']);
    Route::post('/bulk-enroll', [EnrollmentController::class, 'bulkEnroll']);
    Route::post('/bulk-unenroll', [EnrollmentController::class, 'bulkUnenroll']);
});

// Get students by class
Route::get('classes/{id}/students', [EnrollmentController::class, 'getClassStudents']);

// Attendance Routes
Route::prefix('attendances')->group(function () {
    Route::post('/mark', [AttendanceController::class, 'markAttendance']);
    Route::get('/', [AttendanceController::class, 'index']);
    Route::delete('/{id}', [AttendanceController::class, 'destroy']);
    
    // Get attendance by schedule
    Route::get('/schedule/{id}', [AttendanceController::class, 'getBySchedule']);
    
    // Get attendance by class
    Route::get('/class/{id}', [AttendanceController::class, 'getByClass']);
    
    // Get student attendance statistics
    Route::get('/student/{id}/stats', [AttendanceController::class, 'getStudentStats']);
});

/*
|--------------------------------------------------------------------------
| Alternative: Using apiResource (shorthand)
|--------------------------------------------------------------------------
| You can replace the above with:
|
| Route::apiResource('majors', MajorController::class);
| Route::apiResource('programs', ProgramController::class);
| Route::apiResource('teachers', TeacherController::class);
| Route::apiResource('classes', ClassController::class);
| Route::apiResource('schedules', ScheduleController::class);
*/