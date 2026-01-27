<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Api\MajorController;
use App\Http\Controllers\Api\ProgramController;
use App\Http\Controllers\Api\TeacherController;
use App\Http\Controllers\Api\ClassController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\GenerationController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\API\TeacherDashboardController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

// Homepage - accessible to everyone (including guests)
Route::get('/', function () {
    return redirect('/dashboard');
});

// Role-based Dashboard Routes
Route::middleware(['auth', 'verified'])->group(function () {
    // Main dashboard route - redirects to role-specific dashboard
    Route::get('/dashboard', function () {
        $user = Auth::user();

        return match ($user->role) {
            'admin' => redirect()->route('dashboard.admin'),
            'staff' => redirect()->route('dashboard.staff'),
            'student' => redirect()->route('dashboard.student'),
            'guest' => Inertia::render('Dashboard'),
            'teacher' => redirect()->route('dashboard.teacher'),
            default => redirect('/')->with('error', 'You do not have access to the dashboard.'),
        };
    })->name('dashboard');
});

Route::get('/dashboard/admin', [DashboardController::class, 'admin'])
    ->middleware(['auth', 'admin'])
    ->name('dashboard.admin');

// Staff Dashboard - Full statistics
Route::get('/dashboard/staff', [DashboardController::class, 'staff'])
    ->middleware(['auth', 'staff'])
    ->name('dashboard.staff');

// Student Dashboard - Limited view
Route::get('/dashboard/student', [DashboardController::class, 'student'])
    ->middleware(['auth'])
    ->name('dashboard.student');

// Guest Dashboard - Very limited view
Route::get('/dashboard/guest', [DashboardController::class, 'guest'])
    ->middleware(['auth'])
    ->name('dashboard.guest');

// Profile routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Admin-only routes (Full system control)
Route::middleware(['auth', 'admin'])->group(function () {
    // Staff Management
    Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
    Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
    Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
    Route::get('/staff/{id}/edit', [StaffController::class, 'edit'])->name('staff.edit');
    Route::put('/staff/{id}', [StaffController::class, 'update'])->name('staff.update');
    Route::delete('/staff/{id}', [StaffController::class, 'destroy'])->name('staff.destroy');
});


// Staff routes (Admin and Staff can access - Create, Update, Delete academic data)
Route::middleware(['auth', 'staff'])->group(function () {
    // Major routes
    Route::get('/majors', [MajorController::class, 'index'])->name('majors.index');
    Route::get('/majors/create', [MajorController::class, 'create'])->name('majors.create');
    Route::post('/majors', [MajorController::class, 'store'])->name('majors.store');
    Route::get('/majors/{id}/edit', [MajorController::class, 'edit'])->name('majors.edit');
    Route::put('/majors/{id}', [MajorController::class, 'update'])->name('majors.update');
    Route::delete('/majors/{id}', [MajorController::class, 'destroy'])->name('majors.destroy');

    // Program routes
    Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');
    Route::get('/programs/create', [ProgramController::class, 'create'])->name('programs.create');
    Route::post('/programs', [ProgramController::class, 'store'])->name('programs.store');
    Route::get('/programs/{id}/edit', [ProgramController::class, 'edit'])->name('programs.edit');
    Route::put('/programs/{id}', [ProgramController::class, 'update'])->name('programs.update');
    Route::delete('/programs/{id}', [ProgramController::class, 'destroy'])->name('programs.destroy');

    // Subject routes
    Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
    Route::get('/subjects/create', [SubjectController::class, 'create'])->name('subjects.create');
    Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
    Route::get('/subjects/{id}/edit', [SubjectController::class, 'edit'])->name('subjects.edit');
    Route::put('/subjects/{id}', [SubjectController::class, 'update'])->name('subjects.update');
    Route::delete('/subjects/{id}', [SubjectController::class, 'destroy'])->name('subjects.destroy');

    // Generation routes
    Route::get('/generations', [GenerationController::class, 'index'])->name('generations.index');
    Route::get('/generations/create', [GenerationController::class, 'create'])->name('generations.create');
    Route::post('/generations', [GenerationController::class, 'store'])->name('generations.store');
    Route::get('/generations/{id}/edit', [GenerationController::class, 'edit'])->name('generations.edit');
    Route::put('/generations/{id}', [GenerationController::class, 'update'])->name('generations.update');
    Route::delete('/generations/{id}', [GenerationController::class, 'destroy'])->name('generations.destroy');

    // Class routes
    Route::get('/classes', [ClassController::class, 'index'])->name('classes.index');
    Route::get('/classes/create', [ClassController::class, 'create'])->name('classes.create');
    Route::post('/classes', [ClassController::class, 'store'])->name('classes.store');
    Route::get('/classes/{id}/show', [ClassController::class, 'show'])->name('classes.show');
    Route::get('/classes/{id}/edit', [ClassController::class, 'edit'])->name('classes.edit');
    Route::put('/classes/{id}', [ClassController::class, 'update'])->name('classes.update');
    Route::delete('/classes/{id}', [ClassController::class, 'destroy'])->name('classes.destroy');

    // Teacher routes
    Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index');
    Route::get('/teachers/create', [TeacherController::class, 'create'])->name('teachers.create');
    Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store');
    Route::get('/teachers/{id}/edit', [TeacherController::class, 'edit'])->name('teachers.edit');
    Route::put('/teachers/{id}', [TeacherController::class, 'update'])->name('teachers.update');
    Route::delete('/teachers/{id}', [TeacherController::class, 'destroy'])->name('teachers.destroy');

    // Schedule routes
    Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
    Route::get('/schedules/create', [ScheduleController::class, 'create'])->name('schedules.create');
    Route::post('/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
    Route::get('/schedules/{id}/edit', [ScheduleController::class, 'edit'])->name('schedules.edit');
    Route::put('/schedules/{id}', [ScheduleController::class, 'update'])->name('schedules.update');
    Route::delete('/schedules/{id}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');

    // Student routes
    Route::get('/students', [StudentController::class, 'index'])->name('students.index');
    Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
    Route::post('/students', [StudentController::class, 'store'])->name('students.store');
    Route::get('/students/{id}/edit', [StudentController::class, 'edit'])->name('students.edit');
    Route::put('/students/{id}', [StudentController::class, 'update'])->name('students.update');
    Route::delete('/students/{id}', [StudentController::class, 'destroy'])->name('students.destroy');

    // Student enrollment routes
    Route::get('/students/{id}/enrollments', [StudentController::class, 'manageEnrollments'])->name('students.enrollments');
    Route::post('/students/{id}/enroll', [StudentController::class, 'enroll'])->name('students.enroll');
    Route::delete('/students/{id}/unenroll', [StudentController::class, 'unenroll'])->name('students.unenroll');

    // Attendance routes (Web Interface)
    Route::get('/attendances', [AttendanceController::class, 'index'])->name('attendances.index');
    Route::get('/attendances/{id}', [AttendanceController::class, 'show'])->name('attendances.show');
});

// Student-specific routes (View only)
Route::middleware(['auth', 'student'])->group(function () {
    // Students can only view their own schedule and class information
    Route::get('/my-attendance', [AttendanceController::class, 'attendance'])->name('student.attendance');
    Route::get('/my-attendance/history', [AttendanceController::class, 'attendanceHistory'])->name('student.attendance.history');
    Route::post('/my-attendance/mark', [AttendanceController::class, 'markAttendance'])->name('attendance.markAttendance');
    Route::get('/my-schedule', [ScheduleController::class, 'mySchedule'])->name('students.my-schedule');
    Route::get('/my-class', [ClassController::class, 'myclass'])->name('students.my-class');
    Route::get('/my-class/{id}', [ClassController::class, 'showClass'])->name('student.my-classes.show');
});

// Teacher routes
Route::get('/dashboard/teacher', [TeacherDashboardController::class, 'index'])->name('dashboard.teacher');
Route::middleware(['auth', 'teacher'])->group(function (): void {
    Route::get('/class/{classId}/students', [TeacherDashboardController::class, 'viewClassStudents'])->name('teacher.class.students');
    Route::get('/student/{studentId}/attendance', [TeacherDashboardController::class, 'viewStudentAttendance'])->name('teacher.student.attendance');
    Route::get('/schedule/{scheduleId}/attendance', [TeacherDashboardController::class, 'viewScheduleAttendance'])->name('teacher.schedule.attendance');

    Route::get('/schedule', [TeacherDashboardController::class, 'schedule'])->name('teacher.schedule');

    Route::get('/attendance', [AttendanceController::class, 'teacherAttendance'])->name('teacher.attendance');
    Route::get('/attendance/show', [AttendanceController::class, 'show'])->name('teacher.studentAttendance.show');
    Route::post('/attendance/check-in', [AttendanceController::class, 'teacherCheckIn'])->name('teacher.attendance.checkIn');
    Route::get('/attendance/history', [AttendanceController::class, 'teacherAttendanceHistory'])->name('teacher.teaching.history');
});

// API-only routes
Route::middleware('auth:sanctum')->group(function () {
    // Get generations by program
    Route::get('/programs/{programId}/generations', [GenerationController::class, 'getByProgram']);

    // Get subjects by program
    Route::get('/programs/{programId}/subjects', [SubjectController::class, 'getByProgram']);

    // Get schedules by class
    Route::get('/classes/{classId}/schedules', [ScheduleController::class, 'getByClass']);

    // Get schedules by teacher
    Route::get('/teachers/{teacherId}/schedules', [ScheduleController::class, 'getByTeacher']);

    // Get schedules by day
    Route::get('/schedules/day/{day}', [ScheduleController::class, 'getByDay']);

    // Check if schedule is currently active
    Route::get('/schedules/{id}/check-active', [ScheduleController::class, 'checkActive']);

    // Get students by program
    Route::get('/programs/{programId}/students', [StudentController::class, 'getByProgram']);

    // Get all staff (for dropdowns, etc.)
    Route::get('/api/staff', [StaffController::class, 'getStaff']);

    // Attendance API routes
    Route::post('/api/attendance/mark', [AttendanceController::class, 'markAttendance']);
    Route::get('/api/attendance/schedule/{scheduleId}', [AttendanceController::class, 'getBySchedule']);
    Route::get('/api/attendance/class/{classId}', [AttendanceController::class, 'getByClass']);
    Route::get('/api/attendance/student/{studentId}/stats', [AttendanceController::class, 'getStudentStats']);
    Route::delete('/api/attendance/{id}', [AttendanceController::class, 'destroy']);
});


require __DIR__ . '/auth.php';

Route::fallback(function () {
    return Inertia::render('NotFound');
});
