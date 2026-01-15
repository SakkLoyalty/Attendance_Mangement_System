<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\ClassModel;
use App\Models\Teacher;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ScheduleController extends Controller
{
    /**
     * Display a listing of schedules.
     */
    public function index()
    {
        $schedules = Schedule::with(['class.generation.program', 'subject', 'teacher'])->get();

        // Check if request wants JSON (API) or HTML (Web)
        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $schedules
            ], 200);
        }

        // Return Inertia response for web
        return Inertia::render('Schedules/Index', [
            'schedules' => $schedules,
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
                'subject_id' => 'nullable|exists:subjects,id',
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
                'subject_id' => 'nullable|exists:subjects,id',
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
}
