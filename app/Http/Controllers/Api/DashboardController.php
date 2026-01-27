<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClassModel;
use App\Models\Generation;
use App\Models\Major;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DashboardController extends Controller
{
    /**
     * Admin Dashboard - Full access to all statistics
     */
    public function admin()
    {
        return $this->getAllStats('Dashboards/AdminDashboard');
    }

    /**
     * Staff Dashboard - Full access to all statistics
     */
    public function staff()
    {
        return $this->getAllStats('Dashboards/StaffDashboard');
    }

    /**
     * Student Dashboard - Limited statistics
     */
    public function student()
    {
        $user = Auth::user();

        // Get student record
        $student = Student::where('user_id', $user->id)->first();

        if (! $student) {
            return Inertia::render('Dashboards/StudentDashboard', [
                'message' => 'Student profile not found. Please contact administration.',
            ]);
        }

        // Limited stats for students
        $stats = [
            'myAttendance' => [
                'total' => Attendance::where('student_id', $student->id)->count(),
                'present' => Attendance::where('student_id', $student->id)->where('status', 'present')->count(),
                'late' => Attendance::where('student_id', $student->id)->where('status', 'late')->count(),
                'absent' => Attendance::where('student_id', $student->id)->where('status', 'absent')->count(),
            ],
            'todayAttendance' => Attendance::where('student_id', $student->id)
                ->whereDate('date', Carbon::today())
                ->first(),
            'upcomingSchedules' => Schedule::whereHas('class.students', function ($query) use ($student) {
                $query->where('students.id', $student->id);
            })
                ->where('status', 'active')
                ->with(['subject', 'teacher', 'class'])
                ->limit(5)
                ->get(),
        ];

        return Inertia::render('Dashboards/StudentDashboard', [
            'stats' => $stats,
            'student' => $student,
        ]);
    }

    /**
     * Guest Dashboard - Very limited access
     */
    public function guest()
    {
        return Inertia::render('Dashboard', [
            'message' => 'Welcome! Your account has limited access. Please contact administration for full access.',
        ]);
    }

    /**
     * Get all statistics (for admin and staff)
     */
    private function getAllStats($view)
    {
        // Users Statistics
        $totalUsers = User::count();
        $usersByRole = [
            'admin' => User::where('role', 'admin')->count(),
            'staff' => User::where('role', 'staff')->count(),
            'student' => User::where('role', 'student')->count(),
            'guest' => User::where('role', 'guest')->count(),
        ];

        // Academic Structure
        $totalMajors = Major::count();
        $totalPrograms = Program::count();
        $totalSubjects = Subject::count();
        $totalGenerations = Generation::count();

        // People
        $totalTeachers = Teacher::count();
        $totalStudents = Student::count();
        $activeStudents = Student::where('status', 'active')->count();
        $inactiveStudents = Student::where('status', 'inactive')->count();

        // Classes
        $totalClasses = ClassModel::count();
        $classesByStatus = [
            'upcoming' => ClassModel::where('status', 'upcoming')->count(),
            'active' => ClassModel::where('status', 'active')->count(),
            'completed' => ClassModel::where('status', 'completed')->count(),
            'cancelled' => ClassModel::where('status', 'cancelled')->count(),
        ];

        // Schedules
        $totalSchedules = Schedule::count();
        $activeSchedules = Schedule::where('status', 'active')->count();
        $inactiveSchedules = Schedule::where('status', 'inactive')->count();

        // Attendance
        $totalAttendance = Attendance::count();
        $attendanceByStatus = [
            'present' => Attendance::where('status', 'present')->count(),
            'late' => Attendance::where('status', 'late')->count(),
            'absent' => Attendance::where('status', 'absent')->count(),
        ];

        // Today's Attendance
        $todayAttendance = Attendance::whereDate('date', Carbon::today())->count();
        $todayPresent = Attendance::whereDate('date', Carbon::today())->where('status', 'present')->count();
        $todayLate = Attendance::whereDate('date', Carbon::today())->where('status', 'late')->count();

        // This Week's Attendance
        $weekStart = Carbon::now()->startOfWeek();
        $weekEnd = Carbon::now()->endOfWeek();
        $weekAttendance = Attendance::whereBetween('date', [$weekStart, $weekEnd])->count();

        // Recent Activities (Last 7 days)
        $recentClasses = ClassModel::where('created_at', '>=', Carbon::now()->subDays(7))
            ->with('generation.program')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $recentStudents = Student::where('created_at', '>=', Carbon::now()->subDays(7))
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Attendance Rate Calculation
        $attendanceRate = $totalAttendance > 0
          ? round(($attendanceByStatus['present'] / $totalAttendance) * 100, 2)
          : 0;

        // Generation Statistics
        $activeGenerations = Generation::where('status', 'active')->count();
        $graduatedGenerations = Generation::where('status', 'graduated')->count();

        // Academic Structure by Major (for chart)
        $academicStructureByMajor = Major::with(['programs.subjects', 'programs.generations'])
            ->get()
            ->map(function ($major) {
                return [
                    'major' => $major->name,
                    'programs' => $major->programs->count(),
                    'subjects' => $major->programs->sum(function ($program) {
                        return $program->subjects->count();
                    }),
                    'generations' => $major->programs->sum(function ($program) {
                        return $program->generations->count();
                    }),
                    'students' => $major->programs->sum(function ($program) {
                        // Get unique students through generations
                        return Student::whereHas('generations', function ($query) use ($program) {
                            $query->where('generations.program_id', $program->id);
                        })->distinct()->count();
                    }),
                ];
            })
            ->values()
            ->toArray();

        // Attendance Graph Data (last 7 days)
        $attendanceGraphData = collect();
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $dateStr = $date->format('M d');

            $dayData = [
                'date' => $dateStr,
                'present' => Attendance::whereDate('date', $date)->where('status', 'present')->count(),
                'late' => Attendance::whereDate('date', $date)->where('status', 'late')->count(),
                'absent' => Attendance::whereDate('date', $date)->where('status', 'absent')->count(),
            ];
            $dayData['total'] = $dayData['present'] + $dayData['late'] + $dayData['absent'];

            $attendanceGraphData->push($dayData);
        }

        return Inertia::render($view, [
            'stats' => [
                // Overview
                'totalUsers' => $totalUsers,
                'usersByRole' => $usersByRole,

                // Academic Structure
                'totalMajors' => $totalMajors,
                'totalPrograms' => $totalPrograms,
                'totalSubjects' => $totalSubjects,
                'totalGenerations' => $totalGenerations,
                'activeGenerations' => $activeGenerations,
                'graduatedGenerations' => $graduatedGenerations,

                // People
                'totalTeachers' => $totalTeachers,
                'totalStudents' => $totalStudents,
                'activeStudents' => $activeStudents,
                'inactiveStudents' => $inactiveStudents,

                // Classes
                'totalClasses' => $totalClasses,
                'classesByStatus' => $classesByStatus,

                // Schedules
                'totalSchedules' => $totalSchedules,
                'activeSchedules' => $activeSchedules,
                'inactiveSchedules' => $inactiveSchedules,

                // Attendance
                'totalAttendance' => $totalAttendance,
                'attendanceByStatus' => $attendanceByStatus,
                'todayAttendance' => $todayAttendance,
                'todayPresent' => $todayPresent,
                'todayLate' => $todayLate,
                'weekAttendance' => $weekAttendance,
                'attendanceRate' => $attendanceRate,

                // Chart Data
                'academicStructureByMajor' => $academicStructureByMajor,
                'attendanceGraphData' => $attendanceGraphData->toArray(),
            ],
            'recentActivities' => [
                'classes' => $recentClasses,
                'students' => $recentStudents,
            ],
        ]);
    }
}
