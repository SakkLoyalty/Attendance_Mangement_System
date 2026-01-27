<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\Attendance;
use App\Models\ClassModel;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Carbon\Carbon;

class TeacherDashboardController extends Controller
{
    /**
     * Display teacher dashboard.
     */
    public function index()
    {
        $userId = Auth::user()->id;
        $teacher = Teacher::where('user_id', $userId)
            ->first();
        if (!$teacher) {
            abort(403, 'Teacher profile not found');
        }

        $today = Carbon::now();
        $todayDay = strtolower($today->format('l'));

        // Get today's schedules
        $todaySchedules = Schedule::with(['teacher', 'class', 'subject'])
            ->where('teacher_id', $teacher->id)
            ->where('day_of_week', $todayDay)
            ->orderBy('start_time')
            ->get();
        // dd($todaySchedules);
        // ->with(['class', 'subject'])
        // ->where('status', 'active')
        // ->get();

        // Get weekly schedule
        $weeklySchedules = $teacher->schedules()
            ->with(['class', 'subject'])
            ->where('status', 'active')
            ->orderByRaw("
                CASE day_of_week
                    WHEN 'monday' THEN 1
                    WHEN 'tuesday' THEN 2
                    WHEN 'wednesday' THEN 3
                    WHEN 'thursday' THEN 4
                    WHEN 'friday' THEN 5
                    WHEN 'saturday' THEN 6
                    WHEN 'sunday' THEN 7
                END
            ")
            ->orderBy('start_time')
            ->get()
            ->groupBy('day_of_week');

        // Get classes count
        $classesCount = $teacher->schedules()
            ->distinct('class_id')
            ->count('class_id');

        // Get students count (all students in classes taught by teacher)
        $classIds = $teacher->schedules()->pluck('class_id')->unique();
        $studentsCount = Student::whereHas('enrollments', function ($query) use ($classIds) {
            $query->whereIn('class_id', $classIds);
        })->count();

        // Get subjects count
        $subjectsCount = $teacher->schedules()
            ->distinct('subject_id')
            ->count('subject_id');

        // Get today's attendance statistics
        $todayAttendanceStats = $this->getTodayAttendanceStats($teacher, $today);

        return Inertia::render('Dashboards/TeacherDashboard', [
            'teacher' => $teacher,
            'todaySchedules' => $todaySchedules,
            'weeklySchedules' => $weeklySchedules,
            'stats' => [
                'classes' => $classesCount,
                'students' => $studentsCount,
                'subjects' => $subjectsCount,
                'todaySchedules' => $todaySchedules->count(),
            ],
            'todayAttendanceStats' => $todayAttendanceStats,
            'serverTime' => $today->format('H:i:s'),
            'serverTimestamp' => $today->timestamp * 1000,
            'todayDate' => $today->format('Y-m-d'),
            'currentDay' => $today->format('l'),
        ]);
    }

    /**
     * View students in a specific class.
     */
    public function viewClassStudents(Request $request, $classId)
    {
        $userId = Auth::user()->id;
        $teacher = Teacher::where('user_id', $userId)
            ->first();

        // Verify teacher teaches this class
        $hasAccess = Schedule::where('teacher_id', $teacher->id)
            ->where('class_id', $classId)
            ->exists();

        if (!$hasAccess) {
            abort(403, 'You do not have access to this class');
        }

        $class = ClassModel::with(['generation.program.major', 'schedules'])
            ->findOrFail($classId);

        $students = Student::whereHas('enrollments', function ($query) use ($classId) {
            $query->where('class_id', $classId);
        })
            ->with([
                'enrollments' => function ($query) use ($classId) {
                    $query->where('class_id', $classId);
                }
            ])
            ->orderBy('name')
            ->get();
        return Inertia::render('Teachers/ShowClassStudents', [
            'teacher' => $teacher,
            'schoolClass' => $class,
            'students' => $students,
        ]);

    }

        /**
     * View student attendance details.
     */
    public function viewStudentAttendance(Request $request, $studentId)
    {
        $userId = Auth::user()->id;
        $teacher = Teacher::where('user_id', $userId)->first();

        if (!$teacher) {
            abort(403, 'Teacher profile not found');
        }

        $student = Student::findOrFail($studentId);

        // Get class IDs that teacher teaches
        $teacherClassIds = $teacher->schedules()->pluck('class_id')->unique();

        // Verify student is in one of teacher's classes
        $hasAccess = $student->enrollments()
            ->whereIn('class_id', $teacherClassIds)
            ->exists();

        if (!$hasAccess) {
            abort(403, 'You do not have access to this student');
        }

        // Get enrollments for classes taught by this teacher
        $enrollments = $student->enrollments()
            ->with([
                'generation.program',
                'class.schedules' => function ($query) use ($teacher) {
                    $query->where('teacher_id', $teacher->id)
                        ->where('status', 'active')
                        ->with(['subject', 'teacher'])
                        ->orderBy('day_of_week')
                        ->orderBy('start_time');
                }
            ])
            ->whereIn('class_id', $teacherClassIds)
            ->get();

        $attendanceHistory = [];
        $today = Carbon::now('Asia/Phnom_Penh');

        foreach ($enrollments as $enrollment) {
            $class = $enrollment->class;

            // Get class date range
            $classStartDate = Carbon::parse($class->start_date);
            $classEndDate = Carbon::parse($class->end_date);

            // Don't go beyond today
            $effectiveEndDate = $classEndDate->greaterThan($today) ? $today->copy() : $classEndDate->copy();

            foreach ($class->schedules as $schedule) {
                // Only process schedules taught by this teacher
                if ($schedule->teacher_id !== $teacher->id) {
                    continue;
                }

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
                        'id' => $teacher->id,
                        'name' => $teacher->name,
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
            $overallStats['attendance_rate'] = round(($attended / $completedRecords->count()) * 100);
        } else {
            $overallStats['attendance_rate'] = 0;
        }

        return Inertia::render('Teachers/StudentAttendance', [
            'teacher' => [
                'id' => $teacher->id,
                'name' => $teacher->name,
                'email' => $teacher->email,
            ],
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
     * Generate all dates for a specific day of week between start and end date.
     */
    private function getScheduleDates($startDate, $endDate, $dayOfWeek)
    {
        $dates = [];
        $dayMap = [
            'monday' => Carbon::MONDAY,
            'tuesday' => Carbon::TUESDAY,
            'wednesday' => Carbon::WEDNESDAY,
            'thursday' => Carbon::THURSDAY,
            'friday' => Carbon::FRIDAY,
            'saturday' => Carbon::SATURDAY,
            'sunday' => Carbon::SUNDAY,
        ];

        $targetDay = $dayMap[strtolower($dayOfWeek)] ?? null;

        if ($targetDay === null) {
            return [];
        }

        $current = $startDate->copy();

        // Move to first occurrence of target day
        if ($current->dayOfWeek !== $targetDay) {
            $current->next($targetDay);
        }

        // Collect all dates
        while ($current->lte($endDate)) {
            $dates[] = $current->copy();
            $current->addWeek();
        }

        return $dates;
    }

    /**
     * View schedule details with attendance.
     */
    public function viewScheduleAttendance(Request $request, $scheduleId)
    {
        $teacher = Auth::user()->teacher;

        $schedule = Schedule::with(['class', 'subject'])
            ->where('teacher_id', $teacher->id)
            ->findOrFail($scheduleId);

        // Get students in this class
        $students = Student::whereHas('enrollments', function ($query) use ($schedule) {
            $query->where('class_id', $schedule->class_id);
        })
            ->with([
                'attendances' => function ($query) use ($scheduleId) {
                    $query->where('schedule_id', $scheduleId)
                        ->orderBy('date', 'desc');
                }
            ])
            ->orderBy('name')
            ->get();

        // Calculate attendance statistics
        $attendanceRecords = Attendance::where('schedule_id', $scheduleId)->get();

        $stats = [
            'total_sessions' => $attendanceRecords->groupBy('date')->count(),
            'total_present' => $attendanceRecords->where('status', 'present')->count(),
            'total_late' => $attendanceRecords->where('status', 'late')->count(),
            'total_missed' => $attendanceRecords->whereIn('status', ['missed', 'absent'])->count(),
            'average_attendance_rate' => 0,
        ];

        $completedSessions = $attendanceRecords->whereIn('status', ['present', 'late', 'missed', 'absent'])->count();
        if ($completedSessions > 0) {
            $stats['average_attendance_rate'] = round((($stats['total_present'] + $stats['total_late']) / $completedSessions) * 100);
        }

        return Inertia::render('Teachers/ScheduleAttendance', [
            'teacher' => $teacher,
            'schedule' => $schedule,
            'students' => $students,
            'stats' => $stats,
        ]);
    }

    /**
     * Get today's attendance statistics.
     */
    private function getTodayAttendanceStats($teacher, $today)
    {
        $todaySchedules = $teacher->schedules()
            ->where('day_of_week', strtolower($today->format('l')))
            ->where('status', 'active')
            ->pluck('id');

        if ($todaySchedules->isEmpty()) {
            return [
                'total' => 0,
                'present' => 0,
                'late' => 0,
                'missed' => 0,
                'pending' => 0,
                'rate' => 0,
            ];
        }

        $attendances = Attendance::whereIn('schedule_id', $todaySchedules)
            ->where('date', $today->format('Y-m-d'))
            ->get();

        $completed = $attendances->whereIn('status', ['present', 'late', 'missed', 'absent'])->count();
        $present = $attendances->where('status', 'present')->count();
        $late = $attendances->where('status', 'late')->count();

        $rate = $completed > 0 ? round((($present + $late) / $completed) * 100) : 0;

        return [
            'total' => $attendances->count(),
            'present' => $present,
            'late' => $late,
            'missed' => $attendances->whereIn('status', ['missed', 'absent'])->count(),
            'pending' => $attendances->where('status', 'pending')->count(),
            'rate' => $rate,
        ];
    }
    /**
 * Display teacher's complete schedule.
 */
public function schedule(Request $request)
{
    $userId = Auth::user()->id;
    $teacher = Teacher::where('user_id', $userId)->first();

    if (!$teacher) {
        abort(403, 'Teacher profile not found');
    }

    // Get all schedules for this teacher
    $schedules = Schedule::where('teacher_id', $teacher->id)
        ->where('status', 'active')
        ->with(['subject', 'class.generation.program'])
        ->orderByRaw("
            CASE day_of_week
                WHEN 'monday' THEN 1
                WHEN 'tuesday' THEN 2
                WHEN 'wednesday' THEN 3
                WHEN 'thursday' THEN 4
                WHEN 'friday' THEN 5
                WHEN 'saturday' THEN 6
                WHEN 'sunday' THEN 7
            END
        ")
        ->orderBy('start_time')
        ->get();

    // Group schedules by day of week
    $schedulesByDay = $schedules->groupBy('day_of_week');

    // Calculate statistics
    $stats = [
        'total_schedules' => $schedules->count(),
        'total_classes' => $schedules->pluck('class_id')->unique()->count(),
        'total_subjects' => $schedules->pluck('subject_id')->unique()->count(),
        'days_teaching' => $schedulesByDay->keys()->count(),
    ];

    // Get unique classes for filter
    $classes = $schedules->pluck('class')->unique('id')->sortBy('name')->values();
    
    // Get unique subjects for filter
    $subjects = $schedules->pluck('subject')->unique('id')->sortBy('name')->values();

    // Calculate total teaching hours per week
    $totalMinutes = 0;
    foreach ($schedules as $schedule) {
        $start = Carbon::parse($schedule->start_time);
        $end = Carbon::parse($schedule->end_time);
        $totalMinutes += $end->diffInMinutes($start);
    }
    $stats['total_hours_per_week'] = round($totalMinutes / 60, 1);

    // Current day
    $today = Carbon::now('Asia/Phnom_Penh');
    $currentDay = strtolower($today->format('l'));
    // dd($start);
    return Inertia::render('Teachers/Schedule', [
        'teacher' => [
            'id' => $teacher->id,
            'name' => $teacher->name,
            'email' => $teacher->email,
        ],
        'schedulesByDay' => $schedulesByDay,
        'allSchedules' => $schedules,
        'statistics' => $stats,
        'classes' => $classes,
        'subjects' => $subjects,
        'currentDay' => $currentDay,
    ]);
}
}