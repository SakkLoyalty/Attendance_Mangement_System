<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\Program;
use App\Models\Generation;
use App\Models\Major;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ClassController extends Controller
{
    /**
     * Display a listing of classes.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $majorId = $request->input('major_id');
        $programId = $request->input('program_id');
        $generationId = $request->input('generation_id');
        $yearLevel = $request->input('year_level');
        $status = $request->input('status');
        $perPage = $request->input('per_page', 10);

        $query = ClassModel::with('generation.program.major');

        // Apply search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%")
                    ->orWhere('code', 'ILIKE', "%{$search}%")
                    ->orWhere('room', 'ILIKE', "%{$search}%");
            });
        }

        // Filter by major (through generation and program)
        if ($majorId) {
            $query->whereHas('generation.program', function ($q) use ($majorId) {
                $q->where('major_id', $majorId);
            });
        }

        // Filter by program (through generation)
        if ($programId) {
            $query->whereHas('generation', function ($q) use ($programId) {
                $q->where('program_id', $programId);
            });
        }

        // Filter by generation
        if ($generationId) {
            $query->where('generation_id', $generationId);
        }

        // Filter by year level
        if ($yearLevel !== null && $yearLevel !== '') {
            $query->where('year_level', (int)$yearLevel);
        }

        // Filter by status
        if ($status) {
            $query->where('status', $status);
        }

        $classes = $query->orderBy('start_date', 'desc')->paginate($perPage);

        // Get filter options
        $majors = Major::orderBy('name', 'asc')->get(['id', 'name']);

        // Programs filtered by major if selected
        $programs = Program::query()
            ->when($majorId, function ($q) use ($majorId) {
                $q->where('major_id', $majorId);
            })
            ->with('major:id,name')
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'major_id']);

        // Generations filtered by program if selected
        $generations = Generation::query()
            ->when($programId, function ($q) use ($programId) {
                $q->where('program_id', $programId);
            })
            ->when($majorId && !$programId, function ($q) use ($majorId) {
                $q->whereHas('program', function ($q) use ($majorId) {
                    $q->where('major_id', $majorId);
                });
            })
            ->with('program:id,name,major_id')
            ->orderBy('year', 'desc')
            ->get(['id', 'year', 'generation_number', 'name', 'program_id']);

        // Check if request wants JSON (API) or HTML (Web)
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $classes,
                'majors' => $majors,
                'programs' => $programs,
                'generations' => $generations,
            ], 200);
        }

        // Return Inertia response for web
        return Inertia::render('Classes/Index', [
            'classes' => $classes,
            'majors' => $majors,
            'programs' => $programs,
            'generations' => $generations,
            'filters' => [
                'search' => $search,
                'major_id' => $majorId ? (int)$majorId : null,
                'program_id' => $programId ? (int)$programId : null,
                'generation_id' => $generationId ? (int)$generationId : null,
                'year_level' => $yearLevel !== null && $yearLevel !== '' ? (int)$yearLevel : null,
                'status' => $status,
                'per_page' => (int)$perPage,
            ],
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
                'year_level' => 'required|integer|min:1|max:10',
                'name' => 'required|string|max:255',
                'code' => 'required|string|max:255|unique:classes,code',
                'room' => 'nullable|string|max:255',
                'latitude' => 'required|numeric|between:-90,90',
                'longitude' => 'required|numeric|between:-180,180',
                'radius' => 'nullable|integer|min:10|max:500',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after:start_date',
                'status' => 'required|in:upcoming,active,completed,cancelled',
            ]);

            // Set default radius if not provided
            if (!isset($validated['radius'])) {
                $validated['radius'] = 50;
            }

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
     * Display the specified class.
     */
    public function show(Request $request, string $id)
    {
        $class = ClassModel::with([
            'generation.program.major',
            'schedules' => function ($query) {
                $query->where('status', 'active')
                    ->orderBy('day_of_week')
                    ->orderBy('start_time');
            },
            'schedules.subject',
            'schedules.teacher',
            'enrollments.student' // Load enrollments (GenerationClassStudent) with students
        ])->find($id);

        if (!$class) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Class not found'
                ], 404);
            }
            abort(404);
        }

        // Check if request wants JSON (API) or HTML (Web)
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $class
            ], 200);
        }

        // Return Inertia response for web
        return Inertia::render('Classes/Show', [
            'classData' => $class,
            'enrollmentCount' => $class->enrollments->count(), // Count enrollment records
        ]);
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
                'year_level' => 'required|integer|min:1|max:10',
                'name' => 'required|string|max:255',
                'code' => 'required|string|max:255|unique:classes,code,' . $id,
                'room' => 'nullable|string|max:255',
                'latitude' => 'required|numeric|between:-90,90',
                'longitude' => 'required|numeric|between:-180,180',
                'radius' => 'nullable|integer|min:10|max:500',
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

        // Check if class has enrolled students
        $enrollmentsCount = $class->enrollments()->count();

        if ($enrollmentsCount > 0) {
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => "Cannot delete class. It has {$enrollmentsCount} student enrollment(s)."
                ], 400);
            }

            return redirect()->route('classes.index')
                ->with('error', "Cannot delete class. It has {$enrollmentsCount} student enrollment(s).");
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
     * Get classes by generation (API only).
     */
    public function getByGeneration(string $generationId): JsonResponse
    {
        $generation = Generation::find($generationId);

        if (!$generation) {
            return response()->json([
                'success' => false,
                'message' => 'Generation not found'
            ], 404);
        }

        $classes = ClassModel::where('generation_id', $generationId)
            ->with('generation.program.major')
            ->orderBy('year_level', 'asc')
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
