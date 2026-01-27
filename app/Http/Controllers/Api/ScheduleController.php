<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\ClassModel;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Subject;
use App\Models\Major;
use App\Models\Program;
use App\Models\Generation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ScheduleController extends Controller
{
    /**
     * Display a listing of schedules.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $majorId = $request->input('major_id');
        $programId = $request->input('program_id');
        $generationId = $request->input('generation_id');
        $classId = $request->input('class_id');
        $yearLevel = $request->input('year_level');
        $dayOfWeek = $request->input('day_of_week');
        $status = $request->input('status');
        $perPage = $request->input('per_page', 10);

        $query = Schedule::with(['class.generation.program.major', 'subject', 'teacher']);

        // Apply search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('class', function ($q) use ($search) {
                    $q->where('name', 'ILIKE', "%{$search}%")
                        ->orWhere('code', 'ILIKE', "%{$search}%");
                })
                    ->orWhereHas('subject', function ($q) use ($search) {
                        $q->where('name', 'ILIKE', "%{$search}%")
                            ->orWhere('code', 'ILIKE', "%{$search}%");
                    })
                    ->orWhereHas('teacher', function ($q) use ($search) {
                        $q->where('name', 'ILIKE', "%{$search}%");
                    });
            });
        }

        // Filter by major (through class -> generation -> program)
        if ($majorId) {
            $query->whereHas('class.generation.program', function ($q) use ($majorId) {
                $q->where('major_id', $majorId);
            });
        }

        // Filter by program (through class -> generation)
        if ($programId) {
            $query->whereHas('class.generation', function ($q) use ($programId) {
                $q->where('program_id', $programId);
            });
        }

        // Filter by generation
        if ($generationId) {
            $query->whereHas('class', function ($q) use ($generationId) {
                $q->where('generation_id', $generationId);
            });
        }

        // Filter by class
        if ($classId) {
            $query->where('class_id', $classId);
        }

        // Filter by year level
        if ($yearLevel !== null && $yearLevel !== '') {
            $query->whereHas('class', function ($q) use ($yearLevel) {
                $q->where('year_level', (int)$yearLevel);
            });
        }

        // Filter by day of week
        if ($dayOfWeek) {
            $query->where('day_of_week', $dayOfWeek);
        }

        // Filter by status
        if ($status) {
            $query->where('status', $status);
        }

        $schedules = $query->orderBy('day_of_week')->orderBy('start_time')->paginate($perPage);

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

        // Classes filtered by generation if selected
        $classes = ClassModel::query()
            ->when($generationId, function ($q) use ($generationId) {
                $q->where('generation_id', $generationId);
            })
            ->when($programId && !$generationId, function ($q) use ($programId) {
                $q->whereHas('generation', function ($q) use ($programId) {
                    $q->where('program_id', $programId);
                });
            })
            ->when($majorId && !$programId && !$generationId, function ($q) use ($majorId) {
                $q->whereHas('generation.program', function ($q) use ($majorId) {
                    $q->where('major_id', $majorId);
                });
            })
            ->with('generation.program')
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'code', 'generation_id', 'year_level']);

        // Check if request wants JSON (API) or HTML (Web)
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $schedules,
                'majors' => $majors,
                'programs' => $programs,
                'generations' => $generations,
                'classes' => $classes,
            ], 200);
        }

        // Return Inertia response for web
        return Inertia::render('Schedules/Index', [
            'schedules' => $schedules,
            'majors' => $majors,
            'programs' => $programs,
            'generations' => $generations,
            'classes' => $classes,
            'filters' => [
                'search' => $search,
                'major_id' => $majorId ? (int)$majorId : null,
                'program_id' => $programId ? (int)$programId : null,
                'generation_id' => $generationId ? (int)$generationId : null,
                'class_id' => $classId ? (int)$classId : null,
                'year_level' => $yearLevel !== null && $yearLevel !== '' ? (int)$yearLevel : null,
                'day_of_week' => $dayOfWeek,
                'status' => $status,
                'per_page' => (int)$perPage,
            ],
        ]);
    }

    /**
     * Show the form for creating a new schedule.
     */
    public function create()
    {
        $classes = ClassModel::with('generation.program')->get();
        $teachers = Teacher::all();
        $subjects = Subject::with('program')->get();

        return Inertia::render('Schedules/Create', [
            'classes' => $classes,
            'teachers' => $teachers,
            'subjects' => $subjects,
        ]);
    }

    /**
     * Store a newly created schedule.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'class_id' => 'required|exists:classes,id',
                'subject_id' => 'required|exists:subjects,id', // Now required
                'teacher_id' => 'required|exists:teachers,id',
                'day_of_week' => 'required|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i|after:start_time',
                'late_tolerance' => 'required|integer|min:0|max:60',
                'status' => 'required|in:active,inactive',
            ]);

            $schedule = Schedule::create($validated);
            $schedule->load(['class.generation.program', 'subject', 'teacher']);

            // Check if request wants JSON (API) or HTML (Web)
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Schedule created successfully',
                    'data' => $schedule
                ], 201);
            }

            return redirect()->route('schedules.index')
                ->with('success', 'Schedule created successfully');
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
     * Display the specified schedule (API only).
     */
    public function show(string $id): JsonResponse
    {
        $schedule = Schedule::with(['class.generation.program', 'subject', 'teacher', 'attendances'])->find($id);

        if (!$schedule) {
            return response()->json([
                'success' => false,
                'message' => 'Schedule not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $schedule
        ], 200);
    }

    /**
     * Show the form for editing the specified schedule.
     */
    public function edit(string $id)
    {
        $schedule = Schedule::with(['class.generation.program', 'subject', 'teacher'])->findOrFail($id);
        $classes = ClassModel::with('generation.program')->get();
        $teachers = Teacher::all();
        $subjects = Subject::with('program')->get();

        return Inertia::render('Schedules/Edit', [
            'schedule' => $schedule,
            'classes' => $classes,
            'teachers' => $teachers,
            'subjects' => $subjects,
        ]);
    }

    /**
     * Update the specified schedule.
     */
    public function update(Request $request, string $id)
    {
        $schedule = Schedule::find($id);

        if (!$schedule) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Schedule not found'
                ], 404);
            }
            abort(404);
        }

        try {
            $validated = $request->validate([
                'class_id' => 'required|exists:classes,id',
                'subject_id' => 'required|exists:subjects,id', // Now required
                'teacher_id' => 'required|exists:teachers,id',
                'day_of_week' => 'required|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i|after:start_time',
                'late_tolerance' => 'required|integer|min:0|max:60',
                'status' => 'required|in:active,inactive',
            ]);

            $schedule->update($validated);
            $schedule->load(['class.generation.program', 'subject', 'teacher']);

            // Check if request wants JSON (API) or HTML (Web)
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Schedule updated successfully',
                    'data' => $schedule
                ], 200);
            }

            return redirect()->route('schedules.index')
                ->with('success', 'Schedule updated successfully');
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
     * Remove the specified schedule.
     */
    public function destroy(string $id)
    {
        $schedule = Schedule::find($id);

        if (!$schedule) {
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Schedule not found'
                ], 404);
            }
            abort(404);
        }

        $schedule->delete();

        // Check if request wants JSON (API) or HTML (Web)
        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Schedule deleted successfully'
            ], 200);
        }

        return redirect()->route('schedules.index')
            ->with('success', 'Schedule deleted successfully');
    }

    /**
     * Get schedules by class (API only).
     */
    public function getByClass(string $classId): JsonResponse
    {
        $class = ClassModel::find($classId);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found'
            ], 404);
        }

        $schedules = Schedule::where('class_id', $classId)
            ->with(['class.generation.program', 'subject', 'teacher'])
            ->where('status', 'active')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $schedules
        ], 200);
    }

    /**
     * Get schedules by teacher (API only).
     */
    public function getByTeacher(string $teacherId): JsonResponse
    {
        $teacher = Teacher::find($teacherId);

        if (!$teacher) {
            return response()->json([
                'success' => false,
                'message' => 'Teacher not found'
            ], 404);
        }

        $schedules = Schedule::where('teacher_id', $teacherId)
            ->with(['class.generation.program', 'subject', 'teacher'])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $schedules
        ], 200);
    }

    /**
     * Get schedules by day of week (API only).
     */
    public function getByDay(string $day): JsonResponse
    {
        $validDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

        if (!in_array($day, $validDays)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid day of week'
            ], 400);
        }

        $schedules = Schedule::where('day_of_week', $day)
            ->with(['class.generation.program', 'subject', 'teacher'])
            ->where('status', 'active')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $schedules
        ], 200);
    }

    /**
     * Check if schedule is active now (API only).
     */
    public function checkActive(string $id): JsonResponse
    {
        $schedule = Schedule::find($id);

        if (!$schedule) {
            return response()->json([
                'success' => false,
                'message' => 'Schedule not found'
            ], 404);
        }

        $currentDay = strtolower(now()->format('l'));
        $currentTime = now()->format('H:i');

        $isActive = $schedule->status === 'active' &&
            $schedule->day_of_week === $currentDay &&
            $currentTime >= $schedule->start_time &&
            $currentTime <= $schedule->end_time;

        return response()->json([
            'success' => true,
            'data' => [
                'schedule_id' => $schedule->id,
                'is_active' => $isActive,
                'current_day' => $currentDay,
                'current_time' => $currentTime,
                'schedule_day' => $schedule->day_of_week,
                'schedule_time' => $schedule->start_time . ' - ' . $schedule->end_time,
            ]
        ], 200);
    }


    /**
     * Get today's schedules for a specific student (API only).
     */
    public function getByStudentDaily(string $studentId): JsonResponse
    {
        $student = Student::find($studentId);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found'
            ], 404);
        }

        $today = strtolower(Carbon::now()->format('l')); // e.g., 'monday'

        // Get all class IDs that the student is enrolled in
        $classIds = $student->classes()->pluck('classes.id');

        if ($classIds->isEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'Student is not enrolled in any classes',
                'data' => []
            ], 200);
        }

        // Get today's schedules for those classes
        $schedules = Schedule::whereIn('class_id', $classIds)
            ->where('day_of_week', $today)
            ->where('status', 'active')
            ->with(['class.generation.program', 'subject', 'teacher'])
            ->orderBy('start_time')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'student' => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'student_id' => $student->student_id,
                ],
                'date' => Carbon::now()->format('Y-m-d'),
                'day' => ucfirst($today),
                'schedules' => $schedules
            ]
        ], 200);
    }
    /**
     * Get all schedules for a specific student (API only).
     */
    public function getByStudent(string $studentId): JsonResponse
    {
        $student = Student::find($studentId);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found'
            ], 404);
        }

        // Get all class IDs that the student is enrolled in
        $classIds = $student->classes()->pluck('classes.id');

        if ($classIds->isEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'Student is not enrolled in any classes',
                'data' => []
            ], 200);
        }

        // Get all schedules for those classes
        $schedules = Schedule::whereIn('class_id', $classIds)
            ->where('status', 'active')
            ->with(['class.generation.program', 'subject', 'teacher'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        // Group by day of week
        $groupedSchedules = $schedules->groupBy('day_of_week');

        return response()->json([
            'success' => true,
            'data' => [
                'student' => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'student_id' => $student->student_id,
                ],
                'schedules_by_day' => $groupedSchedules,
                'total_schedules' => $schedules->count()
            ]
        ], 200);
    }

    /**
     * Get schedules for a student by specific day (API only).
     */
    public function getByStudentAndDay(string $studentId, string $day): JsonResponse
    {
        $validDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $day = strtolower($day);

        if (!in_array($day, $validDays)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid day of week'
            ], 400);
        }

        $student = Student::find($studentId);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found'
            ], 404);
        }

        // Get all class IDs that the student is enrolled in
        $classIds = $student->classes()->pluck('classes.id');

        if ($classIds->isEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'Student is not enrolled in any classes',
                'data' => []
            ], 200);
        }

        // Get schedules for the specified day
        $schedules = Schedule::whereIn('class_id', $classIds)
            ->where('day_of_week', $day)
            ->where('status', 'active')
            ->with(['class.generation.program', 'subject', 'teacher'])
            ->orderBy('start_time')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'student' => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'student_id' => $student->student_id,
                ],
                'day' => ucfirst($day),
                'schedules' => $schedules
            ]
        ], 200);
    }
}
