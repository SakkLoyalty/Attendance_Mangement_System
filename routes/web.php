<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Api\MajorController;
use App\Http\Controllers\Api\ProgramController;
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
});

// Public routes (View only - available to all authenticated users)
Route::middleware('auth')->group(function () {
    // Major routes (view only)
    Route::get('/majors', [MajorController::class, 'index'])->name('majors.index');

    // Program routes (view only)
    Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');
});


require __DIR__ . '/auth.php';

Route::fallback(function () {
    return Inertia::render('NotFound');
});
