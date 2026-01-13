<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Api\MajorController;
use App\Http\Controllers\Api\ProgramController;
use App\Http\Controllers\Api\TeacherController;
use App\Http\Controllers\Api\ClassController;
use App\Http\Controllers\Api\ScheduleController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Staff-only routes (Create, Update, Delete)
Route::middleware(['auth', 'staff'])->group(function () {
    // Major routes (staff only)
    Route::get('/majors/create', [MajorController::class, 'create'])->name('majors.create');
    Route::post('/majors', [MajorController::class, 'store'])->name('majors.store');
    Route::get('/majors/{id}/edit', [MajorController::class, 'edit'])->name('majors.edit');
    Route::put('/majors/{id}', [MajorController::class, 'update'])->name('majors.update');
    Route::delete('/majors/{id}', [MajorController::class, 'destroy'])->name('majors.destroy');

    // Program routes (staff only)
    Route::get('/programs/create', [ProgramController::class, 'create'])->name('programs.create');
    Route::post('/programs', [ProgramController::class, 'store'])->name('programs.store');
    Route::get('/programs/{id}/edit', [ProgramController::class, 'edit'])->name('programs.edit');
    Route::put('/programs/{id}', [ProgramController::class, 'update'])->name('programs.update');
    Route::delete('/programs/{id}', [ProgramController::class, 'destroy'])->name('programs.destroy');

    // Teacher routes (staff only)
    Route::get('/teachers/create', [TeacherController::class, 'create'])->name('teachers.create');
    Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store');
    Route::get('/teachers/{id}/edit', [TeacherController::class, 'edit'])->name('teachers.edit');
    Route::put('/teachers/{id}', [TeacherController::class, 'update'])->name('teachers.update');
    Route::delete('/teachers/{id}', [TeacherController::class, 'destroy'])->name('teachers.destroy');

    // Class routes (staff only)
    Route::get('/classes/create', [ClassController::class, 'create'])->name('classes.create');
    Route::post('/classes', [ClassController::class, 'store'])->name('classes.store');
    Route::get('/classes/{id}/edit', [ClassController::class, 'edit'])->name('classes.edit');
    Route::put('/classes/{id}', [ClassController::class, 'update'])->name('classes.update');
    Route::delete('/classes/{id}', [ClassController::class, 'destroy'])->name('classes.destroy');

    // Schedule routes (staff only)
    Route::get('/schedules/create', [ScheduleController::class, 'create'])->name('schedules.create');
    Route::post('/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
    Route::get('/schedules/{id}/edit', [ScheduleController::class, 'edit'])->name('schedules.edit');
    Route::put('/schedules/{id}', [ScheduleController::class, 'update'])->name('schedules.update');
    Route::delete('/schedules/{id}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');
});

// Public routes (View only - available to all authenticated users)
Route::middleware('auth')->group(function () {
    // Major routes (view only)
    Route::get('/majors', [MajorController::class, 'index'])->name('majors.index');

    // Program routes (view only)
    Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');

    // Teacher routes (view only)
    Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index');

    // Class routes (view only)
    Route::get('/classes', [ClassController::class, 'index'])->name('classes.index');

    // Schedule routes (view only)
    Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
});

// API-only routes
Route::middleware('auth:sanctum')->group(function () {
    // Get schedules by class
    Route::get('/api/classes/{classId}/schedules', [ScheduleController::class, 'getByClass']);

    // Get schedules by teacher
    Route::get('/api/teachers/{teacherId}/schedules', [ScheduleController::class, 'getByTeacher']);

    // Get schedules by day
    Route::get('/api/schedules/day/{day}', [ScheduleController::class, 'getByDay']);

    // Check if schedule is currently active
    Route::get('/api/schedules/{id}/check-active', [ScheduleController::class, 'checkActive']);
});


require __DIR__ . '/auth.php';

Route::fallback(function () {
    return Inertia::render('NotFound');
});
