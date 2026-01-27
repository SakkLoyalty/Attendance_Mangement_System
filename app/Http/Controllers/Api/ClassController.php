<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClassModel;
use App\Models\Program;
use App\Models\Generation;
use App\Models\GenerationClassStudent;
use App\Models\Major;
use App\Models\Schedule;
use App\Models\Student;
use Illuminate\Container\Attributes\DB;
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
    /**
     * Display a listing of the student's enrolled classes.
     */
    public function myClass(Request $request)
    {
        // Get the authenticated user's student record
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $student = Student::where('user_id', $user->id)->first();

        if (!$student) {
            return redirect()->route('home')->with('error', 'Student profile not found');
        }


        // Get ONLY the class IDs this student is enrolled in
        // IMPORTANT: Table name is 'generation_class_student' (SINGULAR)
        $enrolledClassIds = GenerationClassStudent::where('student_id', $student->id)
            ->pluck('class_id')
            ->toArray();

        // If student is not enrolled in any classes
        if (empty($enrolledClassIds)) {
            return Inertia::render('Student/Classes/Index', [
                'classes' => [
                    'data' => [],
                    'total' => 0,
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 10,
                    'from' => null,
                    'to' => null,
                    'links' => [],
                ],
                'student' => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'email' => $student->email,
                    'student_id' => $student->student_id,
                ],
                'filters' => $request->only(['search', 'status', 'per_page']),
            ]);
        }

        // Build query - ONLY for classes this student is enrolled in
        $query = ClassModel::whereIn('id', $enrolledClassIds)
            ->with([
                'generation.program.major',
                'schedules.subject',
                'schedules.teacher',
            ]);

        // Apply search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('room', 'like', "%{$search}%");
            });
        }

        // Apply status filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Get pagination limit
        $perPage = $request->input('per_page', 6);

        // Paginate results
        $classes = $query->orderBy('start_date', 'desc')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        // Add attendance stats for each class - ONLY for this student
        $classes->getCollection()->transform(function ($class) use ($student) {
            $class->attendance_stats = $this->getAttendanceStats($class->id, $student->id);
            return $class;
        });
        // dd($classes);        // Return Inertia response for web
        return Inertia::render('MyClass/Index', [
            'classes' => $classes,
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'student_id' => $student->student_id,
            ],
            'filters' => $request->only(['search', 'status', 'per_page']),
        ]);
    }

    /**
     * Display the specified class.
     */
    public function showClass(Request $request, $id)
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $student = Student::where('user_id', $user->id)->first();

        if (!$student) {
            return redirect()->route('home')->with('error', 'Student profile not found');
        }
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $student = Student::where('user_id', $user->id)->first();

        if (!$student) {
            return redirect()->route('home')->with('error', 'Student profile not found');
        }


        // Check if this student is enrolled in this specific class
        // IMPORTANT: Table name is 'generation_class_student' (SINGULAR)
        $isEnrolled = GenerationClassStudent::where('student_id', $student->id)
            ->where('class_id', $id)
            ->exists();

        if (!$isEnrolled) {
            return Inertia::render('Error', [
                'status' => 403,
                'message' => 'You are not enrolled in this class.',
            ]);
        }

        // Get the class with all related data
        $class = ClassModel::with([
            'generation.program.major',
            'schedules' => function ($query) {
                $query->with(['subject', 'teacher'])
                    // ->orderByRaw("FIELD(day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday')")
                    ->orderBy('start_time');
            },
        ])->findOrFail($id);

        // Get attendance statistics - ONLY for this student
        $attendanceStats = $this->getAttendanceStats($class->id, $student->id);

        // Get recent attendance records - ONLY for this student (last 10)
        $recentAttendances = Attendance::where('student_id', $student->id)
            ->whereHas('schedule', function ($q) use ($class) {
                $q->where('class_id', $class->id);
            })
            ->with(['schedule.subject', 'schedule.teacher'])
            ->orderBy('date', 'desc')
            ->orderBy('check_in_time', 'desc')
            ->take(10)
            ->get();

        // Calculate class progress
        $classProgress = 0;
        if ($class->start_date && $class->end_date) {
            $today = now();
            $startDate = \Carbon\Carbon::parse($class->start_date);
            $endDate = \Carbon\Carbon::parse($class->end_date);

            if ($today->lt($startDate)) {
                $classProgress = 0;
            } elseif ($today->gt($endDate)) {
                $classProgress = 100;
            } else {
                $totalDays = $startDate->diffInDays($endDate) + 1;
                $elapsedDays = $startDate->diffInDays($today) + 1;
                $classProgress = $totalDays > 0 ? round(($elapsedDays / $totalDays) * 100) : 0;
            }
        }

        // Return Inertia response for web
        return Inertia::render('MyClass/Show', [
            'classData' => $class,
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'student_id' => $student->student_id,
            ],
            'attendanceStats' => $attendanceStats,
            'recentAttendances' => $recentAttendances,
            'classProgress' => $classProgress,
        ]);
    }

    /**
     * Get attendance statistics for a specific student in a specific class.
     */
    private function getAttendanceStats($classId, $studentId)
    {
        // Get all schedule IDs for this class
        $scheduleIds = Schedule::where('class_id', $classId)->pluck('id');

        if ($scheduleIds->isEmpty()) {
            return [
                'present' => 0,
                'late' => 0,
                'absent' => 0,
                'excused' => 0,
                'total' => 0,
            ];
        }

        // Get ONLY this student's attendance records for these schedules
        $attendances = Attendance::where('student_id', $studentId)
            ->whereIn('schedule_id', $scheduleIds)
            ->get();

        return [
            'present' => $attendances->where('status', 'present')->count(),
            'late' => $attendances->where('status', 'late')->count(),
            'absent' => $attendances->where('status', 'absent')->count(),
            'excused' => $attendances->where('status', 'excused')->count(),
            'total' => $attendances->count(),
        ];
    }
}
