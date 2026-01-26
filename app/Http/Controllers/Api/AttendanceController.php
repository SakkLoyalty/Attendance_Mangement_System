<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\Schedule;
use App\Models\ClassModel;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use Inertia\Inertia;

class AttendanceController extends Controller
{
    /**
     * Display attendance listing (Web).
     * Lists attendance grouped by class with filters.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $majorId = $request->input('major_id');
        $programId = $request->input('program_id');
        $generationId = $request->input('generation_id');
        $classId = $request->input('class_id');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $perPage = $request->input('per_page', 10);

        // Base query for classes with attendance data
        $query = ClassModel::with([
            'generation.program.major',
            'schedules' => function ($q) use ($startDate, $endDate) {
                $q->where('status', 'active');

                // Only filter day_of_week when user selects exact same day (optional logic)
                if ($startDate && $endDate && $startDate === $endDate) {
                    $dayOfWeek = strtolower(Carbon::parse($startDate)->format('l'));
                    $q->where('day_of_week', $dayOfWeek);
                }
            }
        ]);

        // Apply search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%")
                    ->orWhere('code', 'ILIKE', "%{$search}%")
                    ->orWhere('room', 'ILIKE', "%{$search}%");
            });
        }

        // Filter by major
        if ($majorId) {
            $query->whereHas('generation.program', function ($q) use ($majorId) {
                $q->where('major_id', $majorId);
            });
        }

        // Filter by program
        if ($programId) {
            $query->whereHas('generation', function ($q) use ($programId) {
                $q->where('program_id', $programId);
            });
        }

        // Filter by generation
        if ($generationId) {
            $query->where('generation_id', $generationId);
        }

        // Filter by specific class
        if ($classId) {
            $query->where('id', $classId);
        }

        // Only get active classes
        $query->where('status', 'active');

        $classes = $query->orderBy('name', 'asc')->paginate($perPage);

        // Get attendance stats for each class
        $classesWithStats = $classes->getCollection()->map(function ($class) use ($startDate, $endDate) {
            $scheduleIds = $class->schedules->pluck('id');

            $attendanceQuery = Attendance::whereIn('schedule_id', $scheduleIds);

            if ($startDate && $endDate) {
                $attendanceQuery->whereBetween('date', [$startDate, $endDate]);
            } elseif ($startDate) {
                $attendanceQuery->whereDate('date', $startDate);
            } else {
                $attendanceQuery->whereDate('date', Carbon::today());
            }

            $attendances = $attendanceQuery->get();

            $class->attendance_stats = [
                'total_enrolled' => $class->enrollments()->count(),
                'total_present' => $attendances->where('status', 'present')->count(),
                'total_late' => $attendances->where('status', 'late')->count(),
                'total_absent' => $attendances->where('status', 'absent')->count(),
                'total_marked' => $attendances->count(),
            ];

            return $class;
        });

        $classes->setCollection($classesWithStats);

        // Get filter options
        $majors = \App\Models\Major::orderBy('name', 'asc')->get(['id', 'name']);

        $programs = \App\Models\Program::query()
            ->when($majorId, function ($q) use ($majorId) {
                $q->where('major_id', $majorId);
            })
            ->with('major:id,name')
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'major_id']);

        $generations = \App\Models\Generation::query()
            ->when($programId, function ($q) use ($programId) {
                $q->where('program_id', $programId);
            })
            ->when($majorId && !$programId, function ($q) use ($majorId) {
                $q->whereHas('program', function ($q) use ($majorId) {
                    $q->where('major_id', $majorId);
                });
            })
            ->where('status', 'active')
            ->with('program:id,name,major_id')
            ->orderBy('year', 'desc')
            ->get(['id', 'year', 'generation_number', 'name', 'program_id']);

        $classList = ClassModel::query()
            ->when($generationId, function ($q) use ($generationId) {
                $q->where('generation_id', $generationId);
            })
            ->when($programId && !$generationId, function ($q) use ($programId) {
                $q->whereHas('generation', function ($q) use ($programId) {
                    $q->where('program_id', $programId);
                });
            })
            ->where('status', 'active')
            ->with('generation.program')
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'code', 'generation_id']);

        // Check if request wants JSON (API) or HTML (Web)
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $classes,
                'majors' => $majors,
                'programs' => $programs,
                'generations' => $generations,
                'classes' => $classList,
            ], 200);
        }

        // Return Inertia response for web
        return Inertia::render('Attendances/Index', [
            'classes' => $classes,
            'majors' => $majors,
            'programs' => $programs,
            'generations' => $generations,
            'classList' => $classList,
            'filters' => [
                'search' => $search,
                'major_id' => $majorId ? (int) $majorId : null,
                'program_id' => $programId ? (int) $programId : null,
                'generation_id' => $generationId ? (int) $generationId : null,
                'class_id' => $classId ? (int) $classId : null,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'per_page' => (int) $perPage,
            ],
        ]);
    }

    /**
     * Show attendance detail for a specific class (Web).
     * Shows weekly schedule organized by day. Click on schedule to see students.
     */
    // public function show(Request $request, string $classId)
    // {
    //     $startDate = $request->input('start_date', Carbon::today()->format('Y-m-d'));
    //     $endDate = $request->input('end_date', Carbon::today()->format('Y-m-d'));
    //     $scheduleId = $request->input('schedule_id'); // Optional: to show specific schedule

    //     $class = ClassModel::with([
    //         'generation.program.major',
    //         'schedules' => function ($q) {
    //             $q->where('status', 'active')
    //                 ->orderByRaw("CASE day_of_week 
    //                     WHEN 'monday' THEN 1 
    //                     WHEN 'tuesday' THEN 2 
    //                     WHEN 'wednesday' THEN 3 
    //                     WHEN 'thursday' THEN 4 
    //                     WHEN 'friday' THEN 5 
    //                     WHEN 'saturday' THEN 6 
    //                     WHEN 'sunday' THEN 7 
    //                     END")
    //                 ->orderBy('start_time');
    //         },
    //         'schedules.subject',
    //         'schedules.teacher',
    //     ])->findOrFail($classId);

    //     // If specific schedule is selected, get attendance for that schedule only
    //     if ($scheduleId) {
    //         $schedule = $class->schedules->where('id', $scheduleId)->first();

    //         if (!$schedule) {
    //             abort(404, 'Schedule not found');
    //         }

    //         // Get all enrolled students with their attendance for this specific schedule
    //         $students = $class->enrollments()->with('student')->get()->map(function ($enrollment) use ($scheduleId, $startDate, $endDate) {
    //             $student = $enrollment->student;

    //             // Get attendance for this specific schedule on selected date
    //             $attendance = Attendance::where('student_id', $student->id)
    //                 ->where('schedule_id', $scheduleId)
    //                 ->whereBetween('date', [$startDate, $endDate])
    //                 ->orderBy('date', 'desc')
    //                 ->first();

    //             $student->attendance = $attendance;
    //             $student->has_attended = $attendance !== null;

    //             return $student;
    //         });

    //         // Get statistics for this schedule
    //         $attendances = Attendance::where('schedule_id', $scheduleId)
    //             ->whereBetween('date', [$startDate, $endDate])
    //             ->get();


    //         $stats = [
    //             'total_students' => $students->count(),
    //             'students_attended' => $students->where('has_attended', true)->count(),
    //             'students_not_attended' => $students->where('has_attended', false)->count(),
    //             'total_present' => $attendances->where('status', 'present')->count(),
    //             'total_late' => $attendances->where('status', 'late')->count(),
    //             'total_absent' => $attendances->where('status', 'absent')->count(),
    //         ];

    //         $selectedSchedule = $schedule;
    //     } else {
    //         // No specific schedule selected - show overall stats
    //         $students = collect();

    //         // Get overall attendance statistics for the selected date
    //         $scheduleIds = $class->schedules->pluck('id');
    //         $attendances = Attendance::where('schedule_id', $scheduleId)
    //             ->whereBetween('date', [$startDate, $endDate])
    //             ->get();

    //         // Count unique students who have marked attendance
    //         $uniqueStudentIds = $attendances->pluck('student_id')->unique();
    //         $totalEnrolled = $class->enrollments()->count();

    //         $stats = [
    //             'total_students' => $totalEnrolled,
    //             'students_attended' => $uniqueStudentIds->count(),
    //             'students_not_attended' => $totalEnrolled - $uniqueStudentIds->count(),
    //             'total_present' => $attendances->where('status', 'present')->count(),
    //             'total_late' => $attendances->where('status', 'late')->count(),
    //             'total_absent' => $attendances->where('status', 'absent')->count(),
    //         ];

    //         $selectedSchedule = null;
    //     }

    //     // Organize schedules by day
    //     $schedulesByDay = $class->schedules->groupBy('day_of_week');

    //     // Check if request wants JSON (API) or HTML (Web)
    //     if ($request->expectsJson()) {
    //         return response()->json([
    //             'success' => true,
    //             'data' => [
    //                 'class' => $class,
    //                 'students' => $students,
    //                 'statistics' => $stats,
    //                 'startDate' => $startDate,
    //                 'endDate' => $endDate,
    //                 'selected_schedule' => $selectedSchedule,
    //                 'schedules_by_day' => $schedulesByDay,
    //             ]
    //         ], 200);
    //     }

    //     return Inertia::render('Attendances/Show', [
    //         'classData' => $class,
    //         'students' => $students,
    //         'statistics' => $stats,
    //         'startDate' => $startDate,
    //         'endDate' => $endDate,
    //         'selectedSchedule' => $selectedSchedule,
    //         'schedulesByDay' => $schedulesByDay,
    //     ]);
    // }

    /**
     * Mark attendance for a student (API).
     */
    public function markAttendance(Request $request)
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
            if (!$student->isEnrolledIn($class->id)) {
                return back()->with('error', 'Student is not enrolled in this class');
            }

            $today = Carbon::today();
            $currentTime = Carbon::now();// Use Server time zone : 00z
            $currentDayOfWeek = strtolower($currentTime->format('l'));

            // Check if today matches the schedule day
            if ($schedule->day_of_week !== $currentDayOfWeek) {
                return back()->with('error', 'This class is not scheduled for today');
            }

            // Check if already marked attendance for today
            $existingAttendance = Attendance::where('schedule_id', $validated['schedule_id'])
                ->where('student_id', $validated['student_id'])
                ->where('date', $today)
                ->first();

            if ($existingAttendance) {
                return back()->with('error', 'Attendance already marked for today');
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
            $scheduleStart = Carbon::parse($schedule->start_time, 'Asia/Phnom_Penh');
            $scheduleEnd = Carbon::parse($schedule->end_time, 'Asia/Phnom_Penh');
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

            $statusText = $status === 'present' ? 'present' : ($status === 'late' ? 'late' : 'absent');

            return back()->with('success', "Attendance marked as {$statusText} at {$currentTime->format('h:i A')}");

        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }
    }

    /**
     * Get attendance by schedule (API).
     */
    public function getBySchedule(string $scheduleId, Request $request): JsonResponse
    {
        $schedule = Schedule::with(['class.generation.program.major', 'teacher'])->find($scheduleId);

        if (!$schedule) {
            return response()->json([
                'success' => false,
                'message' => 'Schedule not found'
            ], 404);
        }

        $query = Attendance::where('schedule_id', $scheduleId)
            ->with(['student']);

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
     * Get attendance by class (API).
     */
    public function getByClass(string $classId, Request $request): JsonResponse
    {
        $class = ClassModel::with(['generation.program.major', 'schedules'])->find($classId);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found'
            ], 404);
        }

        $scheduleIds = $class->schedules->pluck('id');

        $query = Attendance::whereIn('schedule_id', $scheduleIds)
            ->with(['schedule.teacher', 'student']);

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
     * Get attendance statistics for a student (API).
     */
    public function getStudentStats(string $studentId, Request $request): JsonResponse
    {
        $student = Student::with(['enrollments.generation.program'])->find($studentId);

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
     * Delete an attendance record (API).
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

    /**
     * Get attendance data for the authenticated student.
     */
    public function attendance(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 401);
            }
            return redirect()->route('login');
        }
        $today = Carbon::now('Asia/Phnom_Penh');
        $currentDayOfWeek = strtolower($today->format('l'));
        $todayDate = $today->toDateString();

        // Get student with enrollments and today's schedules
        $student = Student::where('user_id', $user->id)
            ->with([
                'user',
                'enrollments.generation.program',
                'enrollments.class' => function ($query) use ($currentDayOfWeek) {
                    $query->with([
                        'schedules' => function ($q) use ($currentDayOfWeek) {
                            $q->where('day_of_week', $currentDayOfWeek)
                                ->where('status', 'active')
                                ->with(['subject', 'teacher'])
                                ->orderBy('start_time');
                        }
                    ]);
                }
            ])
            ->first();

        if (!$student) {
            return redirect()->route('home')->with('error', 'Student profile not found');
        }

        // Collect today's schedules with attendance status
        $todaySchedules = collect();
        foreach ($student->enrollments as $enrollment) {
            foreach ($enrollment->class->schedules as $schedule) {
                // Add class and generation info
                $schedule->class_info = $enrollment->class->only(['id', 'name', 'code', 'room', 'latitude', 'longitude', 'radius']);
                $schedule->generation_info = $enrollment->generation->only(['id', 'name', 'year']);


                // Check if attendance already marked for today
                $attendance = Attendance::where('student_id', operator: $student->id)
                    ->where('schedule_id', $schedule->id)
                    ->where('date', $todayDate)
                    ->first();



                // Only get the fields you need from attendance
                $schedule->attendance = $attendance ? $attendance->only([
                    'id',
                    'status',
                    'check_in_time',
                    'date',
                    'latitude',
                    'longitude',
                    'distance_from_class',
                    'is_valid_location'
                ]) : null;

                $todaySchedules->push($schedule);
            }
        }


        return Inertia::render('Students/Attendance', [
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'student_id' => $student->student_id,
            ],
            'todaySchedules' => $todaySchedules,
            'serverTime' => Carbon::now('Asia/Phnom_Penh')->toIso8601String(),
            'serverTimestamp' => Carbon::now('Asia/Phnom_Penh')->timestamp * 1000, // JavaScript timestamp
            'todayDate' => $todayDate,
            'currentDay' => ucfirst($currentDayOfWeek),
        ]);
    }
    /**
     * Get attendance history for the authenticated student.
     */
    public function attendanceHistory(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $student = Student::where('user_id', $user->id)->first();

        if (!$student) {
            return redirect()->route('home')->with('error', 'Student profile not found');
        }

        // Get all enrolled classes with schedules
        $enrollments = $student->enrollments()
            ->with([
                'generation.program',
                'class.schedules' => function ($query) {
                    $query->where('status', 'active')
                        ->with(['subject', 'teacher'])
                        ->orderBy('day_of_week')
                        ->orderBy('start_time');
                }
            ])
            ->get();

        $attendanceHistory = [];
        $today = Carbon::now();

        foreach ($enrollments as $enrollment) {
            $class = $enrollment->class;

            // Get class date range
            $classStartDate = Carbon::parse($class->start_date);
            $classEndDate = Carbon::parse($class->end_date);

            // Don't go beyond today
            $effectiveEndDate = $classEndDate->greaterThan($today) ? $today->copy() : $classEndDate->copy();

            foreach ($class->schedules as $schedule) {
                // Get all dates this schedule should occur from class start to today
                $scheduleDates = $this->getScheduleDates(
                    $classStartDate,
                    $effectiveEndDate,
                    $schedule->day_of_week
                );

                // Skip if no dates for this schedule
                if (empty($scheduleDates)) {
                    continue;
                }

                // Get all attendance records for this schedule
                $attendanceRecords = Attendance::where('student_id', $student->id)
                    ->where('schedule_id', $schedule->id)
                    ->whereBetween('date', [$classStartDate->toDateString(), $effectiveEndDate->toDateString()])
                    ->get()
                    ->keyBy(function ($item) {
                        return $item->date instanceof Carbon ? $item->date->toDateString() : $item->date;
                    });

                $scheduleHistory = [];

                foreach ($scheduleDates as $date) {
                    $dateString = $date->toDateString();
                    $attendance = $attendanceRecords->get($dateString);

                    // Determine status
                    if ($attendance && $attendance->status != 'absent') {
                        // Has attendance record
                        $status = $attendance->status;
                        $checkInTime = $attendance->check_in_time;
                        $isValidLocation = $attendance->is_valid_location;
                        $distance = $attendance->distance_from_class;
                    } else {
                        // No attendance record
                        if ($date->isToday()) {
                            // Today - check if time has passed
                            $scheduleEndTime = Carbon::parse($schedule->end_time);
                            $todayScheduleEnd = Carbon::today('Asia/Phnom_Penh')->setTimeFrom($scheduleEndTime);

                            if (Carbon::now('Asia/Phnom_Penh')->greaterThan($todayScheduleEnd)) {
                                // Time has passed, mark as missed
                                $status = 'missed';
                            } else {
                                // Still time to attend
                                $status = 'pending';
                            }
                        } elseif ($date->isFuture()) {
                            // Future date
                            $status = 'pending';
                        } else {
                            // Past date with no record = missed
                            $status = 'missed';
                        }

                        $checkInTime = null;
                        $isValidLocation = null;
                        $distance = null;
                    }

                    $scheduleHistory[] = [
                        'date' => $dateString,
                        'day_name' => $date->format('l'),
                        'formatted_date' => $date->format('M d, Y'),
                        'status' => $status,
                        'check_in_time' => $checkInTime,
                        'is_valid_location' => $isValidLocation,
                        'distance' => $distance,
                        'is_today' => $date->isToday(),
                        'is_future' => $date->isFuture(),
                        'is_past' => $date->isPast(),
                    ];
                }

                // Calculate statistics
                $stats = [
                    'total' => count($scheduleHistory),
                    'present' => collect($scheduleHistory)->where('status', 'present')->count(),
                    'late' => collect($scheduleHistory)->where('status', 'late')->count(),
                    'missed' => collect($scheduleHistory)->where('status', 'missed')->count(),
                    'pending' => collect($scheduleHistory)->where('status', 'pending')->count(),
                ];

                $attendanceHistory[] = [
                    'schedule' => [
                        'id' => $schedule->id,
                        'day_of_week' => $schedule->day_of_week,
                        'start_time' => $schedule->start_time,
                        'end_time' => $schedule->end_time,
                        'late_tolerance' => $schedule->late_tolerance,
                    ],
                    'subject' => [
                        'id' => $schedule->subject->id,
                        'name' => $schedule->subject->name,
                        'code' => $schedule->subject->code,
                    ],
                    'teacher' => [
                        'id' => $schedule->teacher->id,
                        'name' => $schedule->teacher->name,
                    ],
                    'class' => [
                        'id' => $class->id,
                        'name' => $class->name,
                        'code' => $class->code,
                        'room' => $class->room,
                        'start_date' => $class->start_date->format('M d, Y'),
                        'end_date' => $class->end_date->format('M d, Y'),
                    ],
                    'generation' => [
                        'name' => $enrollment->generation->name,
                        'year' => $enrollment->generation->year,
                    ],
                    'records' => $scheduleHistory,
                    'statistics' => $stats,
                ];
            }
        }

        // Calculate overall statistics
        $allRecords = collect($attendanceHistory)->pluck('records')->flatten(1);

        // Only count completed sessions (not pending) for attendance rate
        $completedRecords = $allRecords->whereNotIn('status', ['pending']);

        $overallStats = [
            'total_sessions' => $allRecords->count(),
            'completed_sessions' => $completedRecords->count(),
            'present' => $allRecords->where('status', 'present')->count(),
            'late' => $allRecords->where('status', 'late')->count(),
            'missed' => $allRecords->where('status', 'missed')->count(),
            'pending' => $allRecords->where('status', 'pending')->count(),
        ];

        // Calculate attendance rate (excluding pending)
        if ($completedRecords->count() > 0) {
            $attended = $overallStats['present'] + $overallStats['late'];
            $overallStats['attendance_rate'] = round(($attended / $completedRecords->count()) * 100, 2);
        } else {
            $overallStats['attendance_rate'] = 0;

        }

        return Inertia::render('Students/AttendanceHistory', [
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'student_id' => $student->student_id,
            ],
            'attendanceHistory' => $attendanceHistory,
            'overallStatistics' => $overallStats,
        ]);
    }

    /**
     * Get all dates a schedule should occur between start and end dates
     */
    private function getScheduleDates($startDate, $endDate, $dayOfWeek)
    {
        $dates = [];
        $dayMapping = [
            'monday' => Carbon::MONDAY,
            'tuesday' => Carbon::TUESDAY,
            'wednesday' => Carbon::WEDNESDAY,
            'thursday' => Carbon::THURSDAY,
            'friday' => Carbon::FRIDAY,
            'saturday' => Carbon::SATURDAY,
            'sunday' => Carbon::SUNDAY,
        ];

        $targetDay = $dayMapping[strtolower($dayOfWeek)];
        $current = $startDate->copy();

        // Move to first occurrence of the target day
        while ($current->dayOfWeek !== $targetDay && $current->lte($endDate)) {
            $current->addDay();
        }

        // If we went past end date, return empty
        if ($current->greaterThan($endDate)) {
            return $dates;
        }

        // Collect all occurrences
        while ($current->lte($endDate)) {
            $dates[] = $current->copy();
            $current->addWeek();
        }

        return $dates;
    }


    /**
     * Get attendance history for the authenticated teacher.
     */
    public function teacherAttendanceHistory(Request $request)
{
    $user = $request->user();

    if (!$user) {
        return redirect()->route('login');
    }

    $teacher = Teacher::where('user_id', $user->id)->first();

    if (!$teacher) {
        return redirect()->route('home')->with('error', 'Teacher profile not found');
    }

    // Get all schedules taught by this teacher
    $schedules = Schedule::where('teacher_id', $teacher->id)
        ->where('status', 'active')
        ->with(['subject', 'class.generation.program'])
        ->orderBy('day_of_week')
        ->orderBy('start_time')
        ->get();

    $attendanceHistory = [];
    $today = Carbon::now('Asia/Phnom_Penh');

    foreach ($schedules as $schedule) {
        $class = $schedule->class;

        // Get class date range
        $classStartDate = Carbon::parse($class->start_date)->setTimezone('Asia/Phnom_Penh');
        $classEndDate = Carbon::parse($class->end_date)->setTimezone('Asia/Phnom_Penh');

        // Check if class period has ended
        $isClassCompleted = $classEndDate->lessThan($today);

        // Don't go beyond today for ongoing classes
        $effectiveEndDate = $classEndDate->greaterThan($today) ? $today->copy() : $classEndDate->copy();

        // Get all dates this schedule should occur from class start to effective end
        $scheduleDates = $this->getScheduleDates(
            $classStartDate,
            $effectiveEndDate,
            $schedule->day_of_week
        );

        // Skip if no dates for this schedule
        if (empty($scheduleDates)) {
            continue;
        }

        // Get total enrolled students
        $totalStudents = $class->enrollments()->count();

        // Get all STUDENT attendance records for this schedule (for statistics)
        $studentAttendanceRecords = Attendance::where('schedule_id', $schedule->id)
            ->whereBetween('date', [$classStartDate->toDateString(), $effectiveEndDate->toDateString()])
            ->get()
            ->groupBy(function ($item) {
                return $item->date instanceof Carbon ? $item->date->toDateString() : $item->date;
            });

        // Get all TEACHER attendance records for this schedule (for status determination)
        $teacherAttendanceRecords = \App\Models\TeacherAttendance::where('schedule_id', $schedule->id)
            ->where('teacher_id', $teacher->id)
            ->whereBetween('date', [$classStartDate->toDateString(), $effectiveEndDate->toDateString()])
            ->get()
            ->keyBy(function ($item) {
                return $item->date instanceof Carbon ? $item->date->toDateString() : $item->date;
            });

        $scheduleHistory = [];

        foreach ($scheduleDates as $date) {
            $date->setTimezone('Asia/Phnom_Penh');
            $dateString = $date->toDateString();
            
            // Get student attendance for statistics
            $dateAttendances = $studentAttendanceRecords->get($dateString, collect());

            // Calculate student stats for this date
            $present = $dateAttendances->where('status', 'present')->count();
            $late = $dateAttendances->where('status', 'late')->count();
            $absent = $dateAttendances->whereIn('status', ['absent', 'missed'])->count();
            $totalMarked = $dateAttendances->count();

            // Check if teacher has checked in for this date
            $teacherAttendance = $teacherAttendanceRecords->get($dateString);
            $teacherCheckedIn = $teacherAttendance !== null;

            // Determine overall status based on TEACHER attendance
            if ($date->isFuture()) {
                $status = 'pending';
            } elseif ($date->isToday()) {
                // Check if time has passed
                $scheduleEndTime = Carbon::parse($schedule->end_time)->setTimezone('Asia/Phnom_Penh');
                $todayScheduleEnd = $date->copy()->setTimeFrom($scheduleEndTime);

                if (Carbon::now('Asia/Phnom_Penh')->greaterThan($todayScheduleEnd)) {
                    // Time has passed - check if teacher checked in
                    $status = $teacherCheckedIn ? 'completed' : 'incomplete';
                } else {
                    // Class is in progress
                    $status = $teacherCheckedIn ? 'completed' : 'in_progress';
                }
            } else {
                // Past date - check if teacher checked in
                $status = $teacherCheckedIn ? 'completed' : 'incomplete';
            }

            $scheduleHistory[] = [
                'date' => $dateString,
                'day_name' => $date->format('l'),
                'formatted_date' => $date->format('M d, Y'),
                'status' => $status,
                'teacher_checked_in' => $teacherCheckedIn,
                'teacher_check_in_time' => $teacherAttendance ? $teacherAttendance->check_in_time : null,
                'teacher_status' => $teacherAttendance ? $teacherAttendance->status : null,
                'total_students' => $totalStudents,
                'total_marked' => $totalMarked,
                'present' => $present,
                'late' => $late,
                'absent' => $absent,
                'pending' => $totalStudents - $totalMarked,
                'is_today' => $date->isToday(),
                'is_future' => $date->isFuture(),
                'is_past' => $date->isPast(),
            ];
        }

        // Calculate statistics
        $allRecords = collect($scheduleHistory);
        $completedRecords = $allRecords->whereIn('status', ['completed', 'incomplete']);

        $stats = [
            'total' => count($scheduleHistory),
            'completed' => $allRecords->where('status', 'completed')->count(),
            'incomplete' => $allRecords->where('status', 'incomplete')->count(),
            'pending' => $allRecords->whereIn('status', ['pending', 'in_progress'])->count(),
            'in_progress' => $allRecords->where('status', 'in_progress')->count(),
            'total_present' => $allRecords->sum('present'),
            'total_late' => $allRecords->sum('late'),
            'total_absent' => $allRecords->sum('absent'),
            'teacher_attended' => $allRecords->where('teacher_checked_in', true)->count(),
            'teacher_missed' => $allRecords->where('teacher_checked_in', false)->where('status', 'incomplete')->count(),
        ];

        // Create unique identifier for class+subject+schedule combination
        $uniqueKey = $class->id . '-' . $schedule->subject_id . '-' . $schedule->id;

        $attendanceHistory[] = [
            'unique_key' => $uniqueKey,
            'schedule' => $schedule,
            'subject' => $schedule->subject,
            'teacher' => $teacher,
            'class' => $class,
            'class_period' => [
                'start_date' => $classStartDate->toDateString(),
                'end_date' => $classEndDate->toDateString(),
                'is_completed' => $isClassCompleted,
                'is_ongoing' => !$isClassCompleted,
            ],
            'records' => $scheduleHistory,
            'statistics' => $stats,
        ];
    }

    // Calculate overall statistics
    $allRecords = collect($attendanceHistory)->pluck('records')->flatten(1);
    $completedRecords = $allRecords->whereIn('status', ['completed', 'incomplete']);
    
    $overallStats = [
        'total_sessions' => $allRecords->count(),
        'completed_sessions' => $allRecords->where('status', 'completed')->count(),
        'incomplete_sessions' => $allRecords->where('status', 'incomplete')->count(),
        'pending_sessions' => $allRecords->whereIn('status', ['pending', 'in_progress'])->count(),
        'in_progress_sessions' => $allRecords->where('status', 'in_progress')->count(),
        'total_present' => $allRecords->sum('present'),
        'total_late' => $allRecords->sum('late'),
        'total_absent' => $allRecords->sum('absent'),
        'teacher_attended' => $allRecords->where('teacher_checked_in', true)->count(),
        'teacher_missed' => $allRecords->where('teacher_checked_in', false)->where('status', 'incomplete')->count(),
    ];

    // Calculate completion rate based on teacher attendance
    if ($completedRecords->count() > 0) {
        $overallStats['completion_rate'] = round(($allRecords->where('status', 'completed')->count() / $completedRecords->count()) * 100);
    } else {
        $overallStats['completion_rate'] = 0;
    }

    return Inertia::render('Teachers/AttendanceHistory', [
        'teacher' => [
            'id' => $teacher->id,
            'name' => $teacher->name,
            'email' => $teacher->email,
        ],
        'attendanceHistory' => $attendanceHistory,
        'overallStatistics' => $overallStats,
    ]);
}
    /**
     * Teacher check-in for their own attendance.
     */
    public function teacherCheckIn(Request $request)
    {
        try {
            $validated = $request->validate([
                'schedule_id' => 'required|exists:schedules,id',
                'latitude' => 'required|numeric|between:-90,90',
                'longitude' => 'required|numeric|between:-180,180',
                'notes' => 'nullable|string',
            ]);

            $user = $request->user();
            $teacher = Teacher::where('user_id', $user->id)->first();

            if (!$teacher) {
                return back()->with('error', 'Teacher profile not found');
            }

            $schedule = Schedule::with(['class'])->find($validated['schedule_id']);

            // Verify this schedule belongs to this teacher
            if ($schedule->teacher_id !== $teacher->id) {
                return back()->with('error', 'This schedule does not belong to you');
            }

            $class = $schedule->class;
            $today = Carbon::today();
            $currentTime = Carbon::now();
            $currentDayOfWeek = strtolower($currentTime->format('l'));

            // Check if today matches the schedule day
            if ($schedule->day_of_week !== $currentDayOfWeek) {
                return back()->with('error', 'This class is not scheduled for today');
            }

            // Check if already checked in for today
            $existingAttendance = TeacherAttendance::where('schedule_id', $validated['schedule_id'])
                ->where('teacher_id', $teacher->id)
                ->where('date', $today)
                ->first();

            if ($existingAttendance) {
                return back()->with('error', 'You have already checked in for this class today');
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
            $scheduleStart = Carbon::parse($schedule->start_time, 'Asia/Phnom_Penh');
            $scheduleEnd = Carbon::parse($schedule->end_time, 'Asia/Phnom_Penh');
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
            $attendance = TeacherAttendance::create([
                'schedule_id' => $validated['schedule_id'],
                'teacher_id' => $teacher->id,
                'date' => $today,
                'check_in_time' => $currentTime->format('H:i:s'),
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'status' => $status,
                'is_valid_location' => $isValidLocation,
                'distance_from_class' => $distance,
                'notes' => $validated['notes'] ?? null,
            ]);

            $statusText = $status === 'present' ? 'present' : ($status === 'late' ? 'late' : 'absent');

            return back()->with('success', "Check-in successful! Marked as {$statusText} at {$currentTime->format('h:i A')}");

        } catch (\Exception $e) {
            return back()->with('error', 'Failed to check in: ' . $e->getMessage());
        }
    }

    /**
     * Get attendance data for the authenticated teacher (updated to include teacher's own attendance).
     */
    public function teacherAttendance(Request $request)
    {
        
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $teacher = Teacher::where('user_id', $user->id)->first();

        if (!$teacher) {
            return redirect()->route('home')->with('error', 'Teacher profile not found');
        }

        $today = Carbon::now('Asia/Phnom_Penh');
        $currentDayOfWeek = strtolower($today->format('l'));
        $todayDate = $today->toDateString();

        // Get today's schedules for this teacher
        $todaySchedules = Schedule::where('teacher_id', $teacher->id)
            ->where('day_of_week', $currentDayOfWeek)
            ->where('status', 'active')
            ->with(['subject', 'class', 'teacher'])
            ->orderBy('start_time')
            ->get();

        // For each schedule, get attendance statistics AND teacher's own attendance
        $todaySchedules = $todaySchedules->map(function ($schedule) use ($todayDate, $teacher) {
            // Get class info
            $schedule->class_info = $schedule->class->only(['id', 'name', 'code', 'room', 'latitude', 'longitude', 'radius']);

            // Get enrolled students count
            $totalStudents = $schedule->class->enrollments()->count();

            // Get student attendance records for today
            $attendances = Attendance::where('schedule_id', $schedule->id)
                ->where('date', $todayDate)
                ->get();

            // Calculate statistics
            $schedule->attendance_stats = [
                'total_students' => $totalStudents,
                'total_marked' => $attendances->count(),
                'present' => $attendances->where('status', 'present')->count(),
                'late' => $attendances->where('status', 'late')->count(),
                'absent' => $attendances->whereIn('status', ['absent', 'missed'])->count(),
                'pending' => $totalStudents - $attendances->count(),
            ];

            // Get teacher's own attendance for this schedule
            $teacherAttendance = TeacherAttendance::where('schedule_id', $schedule->id)
                ->where('teacher_id', $teacher->id)
                ->where('date', $todayDate)
                ->first();

            $schedule->teacher_attendance = $teacherAttendance ? $teacherAttendance : null;

            return $schedule;
        });
        // dd($todaySchedules);
        return Inertia::render('Teachers/Attendance', [
            'teacher' => $teacher,
            'todaySchedules' => $todaySchedules,
            'serverTime' => Carbon::now('Asia/Phnom_Penh')->toIso8601String(),
            'serverTimestamp' => Carbon::now('Asia/Phnom_Penh')->timestamp * 1000,
            'todayDate' => $todayDate,
            'currentDay' => ucfirst($currentDayOfWeek),
        ]);
    }

    /**
     * Show attendance detail for a specific class (Web).
     */
    /**
     * Show attendance detail for a specific class (Web).
     * Shows weekly schedule organized by day. Click on schedule to see students.
     */
    public function show(Request $request)
    {
        $classId = request('class');
        $scheduleId = request('schedule_id');
        $startDate = request('start_date', Carbon::today()->format('Y-m-d'));
        $endDate = request('end_date', Carbon::today()->format('Y-m-d'));

        $class = ClassModel::with([
            'generation.program.major',
            'schedules' => function ($q) {
                $q->where('status', 'active')
                    ->orderByRaw("CASE day_of_week 
                    WHEN 'monday' THEN 1 
                    WHEN 'tuesday' THEN 2 
                    WHEN 'wednesday' THEN 3 
                    WHEN 'thursday' THEN 4 
                    WHEN 'friday' THEN 5 
                    WHEN 'saturday' THEN 6 
                    WHEN 'sunday' THEN 7 
                    END")
                    ->orderBy('start_time');
            },
            'schedules.subject',
            'schedules.teacher',
        ])->findOrFail($classId);

        // If specific schedule is selected, get attendance for that schedule only
        if ($scheduleId) {
            $schedule = $class->schedules->where('id', $scheduleId)->first();

            if (!$schedule) {
                abort(404, 'Schedule not found');
            }

            // Get all enrolled students with their attendance for this specific schedule
            $students = $class->enrollments()
                ->with('student')
                ->get()
                ->map(function ($enrollment) use ($scheduleId, $startDate, $endDate) {
                    $student = $enrollment->student;

                    // Get attendance for this specific schedule on selected date
                    $attendance = Attendance::where('student_id', $student->id)
                        ->where('schedule_id', $scheduleId)
                        ->whereBetween('date', [$startDate, $endDate])
                        ->orderBy('date', 'desc')
                        ->first();

                    $student->attendance = $attendance;
                    $student->has_attended = $attendance !== null;

                    return $student;
                })
                ->sortBy('name')
                ->values();

            // Get statistics for this schedule
            $attendances = Attendance::where('schedule_id', $scheduleId)
                ->whereBetween('date', [$startDate, $endDate])
                ->get();

            $stats = [
                'total_students' => $students->count(),
                'students_attended' => $students->where('has_attended', true)->count(),
                'students_not_attended' => $students->where('has_attended', false)->count(),
                'total_present' => $attendances->where('status', 'present')->count(),
                'total_late' => $attendances->where('status', 'late')->count(),
                'total_absent' => $attendances->whereIn('status', ['absent', 'missed'])->count(),
            ];

            $selectedSchedule = [
                'id' => $schedule->id,
                'day_of_week' => $schedule->day_of_week,
                'start_time' => $schedule->start_time,
                'end_time' => $schedule->end_time,
                'late_tolerance' => $schedule->late_tolerance,
                'subject' => [
                    'id' => $schedule->subject->id,
                    'name' => $schedule->subject->name,
                    'code' => $schedule->subject->code,
                ],
                'teacher' => [
                    'id' => $schedule->teacher->id,
                    'name' => $schedule->teacher->name,
                ],
            ];
        } else {
            // No specific schedule selected - show overall stats
            $students = collect();

            // Get overall attendance statistics for the selected date
            $scheduleIds = $class->schedules->pluck('id');
            $attendances = Attendance::whereIn('schedule_id', $scheduleIds)
                ->whereBetween('date', [$startDate, $endDate])
                ->get();

            // Count unique students who have marked attendance
            $uniqueStudentIds = $attendances->pluck('student_id')->unique();
            $totalEnrolled = $class->enrollments()->count();

            $stats = [
                'total_students' => $totalEnrolled,
                'students_attended' => $uniqueStudentIds->count(),
                'students_not_attended' => $totalEnrolled - $uniqueStudentIds->count(),
                'total_present' => $attendances->where('status', 'present')->count(),
                'total_late' => $attendances->where('status', 'late')->count(),
                'total_absent' => $attendances->whereIn('status', ['absent', 'missed'])->count(),
            ];

            $selectedSchedule = null;
        }

        // Organize schedules by day
        $schedulesByDay = $class->schedules->groupBy('day_of_week');

        // Check if request wants JSON (API) or HTML (Web)
        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'class' => $class,
                    'students' => $students,
                    'statistics' => $stats,
                    'startDate' => $startDate,
                    'endDate' => $endDate,
                    'selected_schedule' => $selectedSchedule,
                    'schedules_by_day' => $schedulesByDay,
                ]
            ], 200);
        }
        return Inertia::render('Teachers/AttendanceShow', [
            'classData' => $class,
            'students' => $students,
            'statistics' => $stats,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'selectedSchedule' => $selectedSchedule,
            'schedulesByDay' => $schedulesByDay,
        ]);
    }
}
