<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\ClassModel;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    /**
     * Display a listing of schedules.
     */
    public function index(): JsonResponse
    {
        $schedules = Schedule::with(['class.program', 'teacher'])->get();
        
        return response()->json([
            'success' => true,
            'data' => $schedules
        ], 200);
    }

    /**
     * Store a newly created schedule.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'class_id' => 'required|exists:classes,id',
                'teacher_id' => 'required|exists:teachers,id',
                'day_of_week' => ['required', Rule::in(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'])],
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i|after:start_time',
                'late_tolerance' => 'nullable|integer|min:0|max:60', // minutes
            ]);

            // Set default late tolerance if not provided
            if (!isset($validated['late_tolerance'])) {
                $validated['late_tolerance'] = 15; // default 15 minutes
            }

            $schedule = Schedule::create($validated);
            $schedule->load(['class.program', 'teacher']);

            return response()->json([
                'success' => true,
                'message' => 'Schedule created successfully',
                'data' => $schedule
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }
    }

    /**
     * Display the specified schedule.
     */
    public function show(string $id): JsonResponse
    {
        $schedule = Schedule::with(['class.program.major', 'teacher', 'attendances'])->find($id);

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
     * Update the specified schedule.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $schedule = Schedule::find($id);

        if (!$schedule) {
            return response()->json([
                'success' => false,
                'message' => 'Schedule not found'
            ], 404);
        }

        try {
            $validated = $request->validate([
                'class_id' => 'required|exists:classes,id',
                'teacher_id' => 'required|exists:teachers,id',
                'day_of_week' => ['required', Rule::in(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'])],
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i|after:start_time',
                'late_tolerance' => 'nullable|integer|min:0|max:60',
            ]);

            $schedule->update($validated);
            $schedule->load(['class.program', 'teacher']);

            return response()->json([
                'success' => true,
                'message' => 'Schedule updated successfully',
                'data' => $schedule
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }
    }

    /**
     * Remove the specified schedule.
     */
    public function destroy(string $id): JsonResponse
    {
        $schedule = Schedule::find($id);

        if (!$schedule) {
            return response()->json([
                'success' => false,
                'message' => 'Schedule not found'
            ], 404);
        }

        $schedule->delete();

        return response()->json([
            'success' => true,
            'message' => 'Schedule deleted successfully'
        ], 200);
    }

    /**
     * Get schedules by class.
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
                            ->with('teacher')
                            ->get();

        return response()->json([
            'success' => true,
            'data' => $schedules
        ], 200);
    }
}