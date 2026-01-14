<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\Schedule;
use App\Models\ClassModel;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    /**
     * Mark attendance for a student.
     */
    public function markAttendance(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'student_id' => 'required|exists:students,id',
                'schedule_id' => 'required|exists:schedules,id',
                'latitude' => 'required|numeric|between:-90,90',
                'longitude' => 'required|numeric|between:-180,180',
                'notes' => 'nullable|string',
            ]);

            $student = Student::find($validated['student_id']);
            $schedule = Schedule::with(['class', 'teacher'])->find($validated['schedule_id']);
            $class = $schedule->class;

            // Check if student is enrolled in this class
            if (!$student->classes()->where('class_id', $class->id)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Student is not enrolled in this class'
                ], 403);
            }

            $today = Carbon::today();
            $currentTime = Carbon::now();
            $currentDayOfWeek = strtolower($currentTime->format('l'));

            // Check if today matches the schedule day
            if ($schedule->day_of_week !== $currentDayOfWeek) {
                return response()->json([
                    'success' => false,
                    'message' => 'This class is not scheduled for today',
                    'data' => [
                        'scheduled_day' => $schedule->day_of_week,
                        'current_day' => $currentDayOfWeek
                    ]
                ], 400);
            }

            // Check if already marked attendance for today
            $existingAttendance = Attendance::where('schedule_id', $validated['schedule_id'])
                ->where('student_id', $validated['student_id'])
                ->where('date', $today)
                ->first();

            if ($existingAttendance) {
                return response()->json([
                    'success' => false,
                    'message' => 'Attendance already marked for today',
                    'data' => $existingAttendance
                ], 409);
            }

            // Calculate distance from class location
            $distance = $this->calculateDistance(
                $validated['latitude'],
                $validated['longitude'],
                $class->latitude,
                $class->longitude
            );

            // Check if location is valid (within class radius)
            $isValidLocation = $distance <= $class->radius;

            // Parse schedule times
            $scheduleStart = Carbon::parse($schedule->start_time);
            $scheduleEnd = Carbon::parse($schedule->end_time);
            $lateThreshold = $scheduleStart->copy()->addMinutes($schedule->late_tolerance);

            // Determine status (present, late, or absent)
            $status = 'absent';
            if ($isValidLocation) {
                if ($currentTime->lte($lateThreshold)) {
                    $status = 'present';
                } elseif ($currentTime->lte($scheduleEnd)) {
                    $status = 'late';
                }
            }

            // Create attendance record
            $attendance = Attendance::create([
                'schedule_id' => $validated['schedule_id'],
                'student_id' => $validated['student_id'],
                'date' => $today,
                'check_in_time' => $currentTime->format('H:i:s'),
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'status' => $status,
                'is_valid_location' => $isValidLocation,
                'distance_from_class' => $distance,
                'notes' => $validated['notes'] ?? null,
            ]);

            $attendance->load(['schedule.class.program', 'schedule.teacher', 'student.user']);

            return response()->json([
                'success' => true,
                'message' => 'Attendance marked successfully',
                'data' => [
                    'attendance' => $attendance,
                    'validation' => [
                        'is_valid_location' => $isValidLocation,
                        'distance_from_class' => round($distance, 2) . ' meters',
                        'allowed_radius' => $class->radius . ' meters',
                        'status' => $status,
                        'check_in_time' => $currentTime->format('H:i:s'),
                        'schedule_start' => $scheduleStart->format('H:i:s'),
                        'late_threshold' => $lateThreshold->format('H:i:s'),
                    ]
                ]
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
     * Get all attendance records.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Attendance::with(['schedule.class', 'schedule.teacher', 'student.user']);

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->dateRange($request->start_date, $request->end_date);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->byStatus($request->status);
        }

        // Filter by student
        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        // Filter by class
        if ($request->has('class_id')) {
            $query->whereHas('schedule', function ($q) use ($request) {
                $q->where('class_id', $request->class_id);
            });
        }

        $attendances = $query->orderBy('date', 'desc')
            ->orderBy('check_in_time', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $attendances,
            'total' => $attendances->count()
        ], 200);
    }

    /**
     * Get attendance by schedule.
     */
    public function getBySchedule(string $scheduleId, Request $request): JsonResponse
    {
        $schedule = Schedule::with(['class.program.major', 'teacher'])->find($scheduleId);

        if (!$schedule) {
            return response()->json([
                'success' => false,
                'message' => 'Schedule not found'
            ], 404);
        }

        $query = Attendance::where('schedule_id', $scheduleId)
            ->with(['student.user']);

        // Filter by date
        if ($request->has('date')) {
            $query->where('date', $request->date);
        }

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->dateRange($request->start_date, $request->end_date);
        }

        $attendances = $query->orderBy('date', 'desc')->get();

        // Calculate statistics
        $stats = [
            'total_records' => $attendances->count(),
            'present' => $attendances->where('status', 'present')->count(),
            'late' => $attendances->where('status', 'late')->count(),
            'absent' => $attendances->where('status', 'absent')->count(),
            'valid_location' => $attendances->where('is_valid_location', true)->count(),
            'invalid_location' => $attendances->where('is_valid_location', false)->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'schedule' => $schedule,
                'attendances' => $attendances,
                'statistics' => $stats
            ]
        ], 200);
    }

    /**
     * Get attendance by class.
     */
    public function getByClass(string $classId, Request $request): JsonResponse
    {
        $class = ClassModel::with(['program.major', 'schedules'])->find($classId);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found'
            ], 404);
        }

        $scheduleIds = $class->schedules->pluck('id');

        $query = Attendance::whereIn('schedule_id', $scheduleIds)
            ->with(['schedule.teacher', 'student.user']);

        // Filter by date
        if ($request->has('date')) {
            $query->where('date', $request->date);
        }

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->dateRange($request->start_date, $request->end_date);
        }

        $attendances = $query->orderBy('date', 'desc')->get();

        // Calculate statistics
        $stats = [
            'total_records' => $attendances->count(),
            'present' => $attendances->where('status', 'present')->count(),
            'late' => $attendances->where('status', 'late')->count(),
            'absent' => $attendances->where('status', 'absent')->count(),
            'valid_location' => $attendances->where('is_valid_location', true)->count(),
            'invalid_location' => $attendances->where('is_valid_location', false)->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'class' => $class,
                'attendances' => $attendances,
                'statistics' => $stats
            ]
        ], 200);
    }

    /**
     * Get attendance statistics for a student.
     */
    public function getStudentStats(string $studentId, Request $request): JsonResponse
    {
        $student = Student::with(['user', 'program'])->find($studentId);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found'
            ], 404);
        }

        $query = Attendance::where('student_id', $studentId);

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->dateRange($request->start_date, $request->end_date);
        }

        $attendances = $query->get();

        $stats = [
            'total_attendance' => $attendances->count(),
            'present' => $attendances->where('status', 'present')->count(),
            'late' => $attendances->where('status', 'late')->count(),
            'absent' => $attendances->where('status', 'absent')->count(),
            'valid_location' => $attendances->where('is_valid_location', true)->count(),
            'invalid_location' => $attendances->where('is_valid_location', false)->count(),
        ];

        // Calculate percentages
        if ($stats['total_attendance'] > 0) {
            $stats['present_percentage'] = round(($stats['present'] / $stats['total_attendance']) * 100, 2);
            $stats['late_percentage'] = round(($stats['late'] / $stats['total_attendance']) * 100, 2);
            $stats['absent_percentage'] = round(($stats['absent'] / $stats['total_attendance']) * 100, 2);
        } else {
            $stats['present_percentage'] = 0;
            $stats['late_percentage'] = 0;
            $stats['absent_percentage'] = 0;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'student' => $student,
                'statistics' => $stats
            ]
        ], 200);
    }

    /**
     * Delete an attendance record.
     */
    public function destroy(string $id): JsonResponse
    {
        $attendance = Attendance::find($id);

        if (!$attendance) {
            return response()->json([
                'success' => false,
                'message' => 'Attendance record not found'
            ], 404);
        }

        $attendance->delete();

        return response()->json([
            'success' => true,
            'message' => 'Attendance record deleted successfully'
        ], 200);
    }

    /**
     * Calculate distance between two coordinates using Haversine formula.
     * Returns distance in meters.
     */
    private function calculateDistance($lat1, $lon1, $lat2, $lon2): float
    {
        $earthRadius = 6371000; // Earth's radius in meters

        $lat1 = deg2rad($lat1);
        $lon1 = deg2rad($lon1);
        $lat2 = deg2rad($lat2);
        $lon2 = deg2rad($lon2);

        $deltaLat = $lat2 - $lat1;
        $deltaLon = $lon2 - $lon1;

        $a = sin($deltaLat / 2) * sin($deltaLat / 2) +
            cos($lat1) * cos($lat2) *
            sin($deltaLon / 2) * sin($deltaLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        $distance = $earthRadius * $c;

        return round($distance, 2);
    }
}
