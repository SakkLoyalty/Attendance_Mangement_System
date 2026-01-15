<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\Program;
use App\Models\Generation;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ClassController extends Controller
{
    /**
     * Display a listing of classes.
     */
    public function index()
    {
        $classes = ClassModel::with('generation.program.major')->get();

        // Check if request wants JSON (API) or HTML (Web)
        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $classes
            ], 200);
        }

        // Return Inertia response for web
        return Inertia::render('Classes/Index', [
            'classes' => $classes,
        ]);
    }

    /**
     * Show the form for creating a new class.
     */
    public function create()
    {
        $generations = Generation::with('program.major')
            ->where('status', 'active')
            ->orderBy('year', 'desc')
            ->get();

        return Inertia::render('Classes/Create', [
            'generations' => $generations,
        ]);
    }

    /**
     * Store a newly created class.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'generation_id' => 'required|exists:generations,id',
                'name' => 'required|string|max:255',
                'code' => 'required|string|max:255|unique:classes,code',
                'room' => 'nullable|string|max:255',
                'latitude' => 'required|numeric|between:-90,90',
                'longitude' => 'required|numeric|between:-180,180',
                'start_date' => 'required|date|after_or_equal:today',
                'end_date' => 'required|date|after:start_date',
                'status' => 'required|in:upcoming,active,completed,cancelled',
            ]);

            $class = ClassModel::create($validated);
            $class->load('generation.program.major');

            // Check if request wants JSON (API) or HTML (Web)
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Class created successfully',
                    'data' => $class
                ], 201);
            }

            return redirect()->route('classes.index')
                ->with('success', 'Class created successfully');
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $e->errors()
                ], 422);
            }
            throw $e;
        }
    }

    /**
     * Display the specified class (API only).
     */
    public function show(string $id): JsonResponse
    {
        $class = ClassModel::with(['program.major', 'schedules', 'enrollments.student'])->find($id);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $class
        ], 200);
    }

    /**
     * Show the form for editing the specified class.
     */
    public function edit(string $id)
    {
        $class = ClassModel::with('generation.program.major')->findOrFail($id);
        $generations = Generation::with('program.major')
            ->where('status', 'active')
            ->orderBy('year', 'desc')
            ->get();

        return Inertia::render('Classes/Edit', [
            'classData' => $class,
            'generations' => $generations,
        ]);
    }

    /**
     * Update the specified class.
     */
    public function update(Request $request, string $id)
    {
        $class = ClassModel::find($id);

        if (!$class) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Class not found'
                ], 404);
            }
            abort(404);
        }

        try {
            $validated = $request->validate([
                'generation_id' => 'required|exists:generations,id',
                'name' => 'required|string|max:255',
                'code' => 'required|string|max:255|unique:classes,code,' . $id,
                'room' => 'nullable|string|max:255',
                'latitude' => 'required|numeric|between:-90,90',
                'longitude' => 'required|numeric|between:-180,180',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after:start_date',
                'status' => 'required|in:upcoming,active,completed,cancelled',
            ]);

            $class->update($validated);
            $class->load('generation.program.major');

            // Check if request wants JSON (API) or HTML (Web)
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Class updated successfully',
                    'data' => $class
                ], 200);
            }

            return redirect()->route('classes.index')
                ->with('success', 'Class updated successfully');
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $e->errors()
                ], 422);
            }
            throw $e;
        }
    }

    /**
     * Remove the specified class.
     */
    public function destroy(string $id)
    {
        $class = ClassModel::find($id);

        if (!$class) {
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Class not found'
                ], 404);
            }
            abort(404);
        }

        $class->delete();

        // Check if request wants JSON (API) or HTML (Web)
        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Class deleted successfully'
            ], 200);
        }

        return redirect()->route('classes.index')
            ->with('success', 'Class deleted successfully');
    }

    /**
     * Get classes by program (API only).
     */
    public function getByProgram(string $programId): JsonResponse
    {
        $program = Program::find($programId);

        if (!$program) {
            return response()->json([
                'success' => false,
                'message' => 'Program not found'
            ], 404);
        }

        $classes = ClassModel::where('program_id', $programId)
            ->with('program.major')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $classes
        ], 200);
    }

    /**
     * Validate GPS location for attendance (API only).
     */
    public function validateLocation(Request $request, string $id): JsonResponse
    {
        $class = ClassModel::find($id);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found'
            ], 404);
        }

        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        // Calculate distance using Haversine formula
        $earthRadius = 6371000; // meters
        $latFrom = deg2rad($class->latitude);
        $lonFrom = deg2rad($class->longitude);
        $latTo = deg2rad($validated['latitude']);
        $lonTo = deg2rad($validated['longitude']);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $a = sin($latDelta / 2) * sin($latDelta / 2) +
            cos($latFrom) * cos($latTo) *
            sin($lonDelta / 2) * sin($lonDelta / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = $earthRadius * $c;

        // Use radius from class or default 50m
        $allowedRadius = $class->radius ?? 50;
        $isWithinRange = $distance <= $allowedRadius;

        return response()->json([
            'success' => true,
            'data' => [
                'distance' => round($distance, 2),
                'allowed_radius' => $allowedRadius,
                'is_within_range' => $isWithinRange,
                'class_location' => [
                    'latitude' => $class->latitude,
                    'longitude' => $class->longitude,
                ],
                'user_location' => [
                    'latitude' => $validated['latitude'],
                    'longitude' => $validated['longitude'],
                ]
            ]
        ], 200);
    }
}
