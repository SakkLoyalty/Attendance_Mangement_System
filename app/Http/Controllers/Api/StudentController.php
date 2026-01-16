<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Models\Generation;
use App\Models\ClassModel;
use App\Models\Major;
use App\Models\Program;
use App\Models\GenerationClassStudent;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StudentController extends Controller
{
    /**
     * Display a listing of students.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $majorId = $request->input('major_id');
        $programId = $request->input('program_id');
        $generationId = $request->input('generation_id');
        $classId = $request->input('class_id');
        $status = $request->input('status');
        $perPage = $request->input('per_page', 10);

        $query = Student::with(['enrollments.generation.program.major', 'enrollments.class']);

        // Apply search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%")
                    ->orWhere('email', 'ILIKE', "%{$search}%")
                    ->orWhere('student_id', 'ILIKE', "%{$search}%")
                    ->orWhere('phone', 'ILIKE', "%{$search}%");
            });
        }

        // Filter by major (through enrollments -> generation -> program)
        if ($majorId) {
            $query->whereHas('enrollments.generation.program', function ($q) use ($majorId) {
                $q->where('major_id', $majorId);
            });
        }

        // Filter by program (through enrollments -> generation)
        if ($programId) {
            $query->whereHas('enrollments.generation', function ($q) use ($programId) {
                $q->where('program_id', $programId);
            });
        }

        // Filter by generation
        if ($generationId) {
            $query->whereHas('enrollments', function ($q) use ($generationId) {
                $q->where('generation_id', $generationId);
            });
        }

        // Filter by class
        if ($classId) {
            $query->whereHas('enrollments', function ($q) use ($classId) {
                $q->where('class_id', $classId);
            });
        }

        // Filter by status
        if ($status) {
            $query->where('status', $status);
        }

        $students = $query->orderBy('name', 'asc')->paginate($perPage);

        // Get filter options
        $majors = Major::orderBy('name', 'asc')->get(['id', 'name']);

        $programs = Program::query()
            ->when($majorId, function ($q) use ($majorId) {
                $q->where('major_id', $majorId);
            })
            ->with('major:id,name')
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'major_id']);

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
                'data' => $students,
                'majors' => $majors,
                'programs' => $programs,
                'generations' => $generations,
                'classes' => $classes,
            ], 200);
        }

        // Return Inertia response for web
        return Inertia::render('Students/Index', [
            'students' => $students,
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
                'status' => $status,
                'per_page' => (int)$perPage,
            ],
        ]);
    }

    /**
     * Show the form for creating a new student.
     */
    public function create()
    {
        return Inertia::render('Students/Create');
    }

    /**
     * Store a newly created student (without enrollment).
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|string|min:8|confirmed',
                'student_id' => 'required|string|max:255|unique:students,student_id',
                'phone' => 'nullable|string|max:20',
                'address' => 'nullable|string',
                'status' => 'required|in:active,inactive',
            ]);

            DB::beginTransaction();

            try {
                // Create user account
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                    'role' => 'student',
                ]);

                // Create student record (no enrollment yet)
                $student = Student::create([
                    'user_id' => $user->id,
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'student_id' => $validated['student_id'],
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'status' => $validated['status'],
                ]);

                $student->load(['enrollments.generation.program.major', 'enrollments.class']);

                DB::commit();

                // Check if request wants JSON (API) or HTML (Web)
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Student created successfully',
                        'data' => $student
                    ], 201);
                }

                return redirect()->route('students.index')
                    ->with('success', 'Student created successfully. You can now enroll them in classes.');
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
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
     * Display the specified student (API only).
     */
    public function show(string $id): JsonResponse
    {
        $student = Student::with(['enrollments.generation.program.major', 'enrollments.class', 'attendances'])->find($id);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $student
        ], 200);
    }

    /**
     * Show the form for editing the specified student.
     */
    public function edit(string $id)
    {
        $student = Student::with(['enrollments.generation.program.major', 'enrollments.class'])->findOrFail($id);

        return Inertia::render('Students/Edit', [
            'student' => $student,
        ]);
    }

    /**
     * Update the specified student.
     */
    public function update(Request $request, string $id)
    {
        $student = Student::find($id);

        if (!$student) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Student not found'
                ], 404);
            }
            abort(404);
        }

        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email,' . $student->user_id,
                'password' => 'nullable|string|min:8|confirmed',
                'student_id' => 'required|string|max:255|unique:students,student_id,' . $id,
                'phone' => 'nullable|string|max:20',
                'address' => 'nullable|string',
                'status' => 'required|in:active,inactive',
            ]);

            DB::beginTransaction();

            try {
                // Update user account
                $user = User::find($student->user_id);
                if ($user) {
                    $userData = [
                        'name' => $validated['name'],
                        'email' => $validated['email'],
                    ];

                    // Only update password if provided
                    if (!empty($validated['password'])) {
                        $userData['password'] = Hash::make($validated['password']);
                    }

                    $user->update($userData);
                }

                // Update student record
                $student->update([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'student_id' => $validated['student_id'],
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'status' => $validated['status'],
                ]);

                $student->load(['enrollments.generation.program.major', 'enrollments.class']);

                DB::commit();

                // Check if request wants JSON (API) or HTML (Web)
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Student updated successfully',
                        'data' => $student
                    ], 200);
                }

                return redirect()->route('students.index')
                    ->with('success', 'Student updated successfully');
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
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
     * Remove the specified student.
     */
    public function destroy(string $id)
    {
        $student = Student::find($id);

        if (!$student) {
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Student not found'
                ], 404);
            }
            abort(404);
        }

        DB::beginTransaction();

        try {
            // Delete enrollments first (cascade should handle this, but being explicit)
            $student->enrollments()->delete();

            // Delete user account
            if ($student->user_id) {
                User::find($student->user_id)?->delete();
            }

            // Delete student record
            $student->delete();

            DB::commit();

            // Check if request wants JSON (API) or HTML (Web)
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Student deleted successfully'
                ], 200);
            }

            return redirect()->route('students.index')
                ->with('success', 'Student deleted successfully');
        } catch (\Exception $e) {
            DB::rollBack();

            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete student'
                ], 500);
            }

            return redirect()->route('students.index')
                ->with('error', 'Failed to delete student');
        }
    }

    /**
     * Show enrollment management page for a student.
     */
    public function manageEnrollments(string $id)
    {
        $student = Student::with(['enrollments.generation.program.major', 'enrollments.class'])->findOrFail($id);

        $majors = Major::orderBy('name', 'asc')->get(['id', 'name']);
        $programs = Program::with('major')->orderBy('name', 'asc')->get(['id', 'name', 'major_id']);
        $generations = Generation::with('program.major')->where('status', 'active')->orderBy('year', 'desc')->get();
        $classes = ClassModel::with('generation.program')->where('status', 'active')->orderBy('name', 'asc')->get();

        return Inertia::render('Students/ManageEnrollments', [
            'student' => $student,
            'majors' => $majors,
            'programs' => $programs,
            'generations' => $generations,
            'classes' => $classes,
        ]);
    }

    /**
     * Get students by generation (API only).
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

        $students = Student::whereHas('enrollments', function ($q) use ($generationId) {
            $q->where('generation_id', $generationId);
        })
            ->where('status', 'active')
            ->with(['enrollments' => function ($q) use ($generationId) {
                $q->where('generation_id', $generationId);
            }])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $students
        ], 200);
    }

    /**
     * Get students by class (API only).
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

        $students = Student::whereHas('enrollments', function ($q) use ($classId) {
            $q->where('class_id', $classId);
        })
            ->where('status', 'active')
            ->with(['enrollments' => function ($q) use ($classId) {
                $q->where('class_id', $classId);
            }])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $students
        ], 200);
    }

    /**
     * Enroll student in a class.
     */
    public function enroll(Request $request, string $id)
    {
        $student = Student::find($id);

        if (!$student) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Student not found'
                ], 404);
            }
            return back()->with('error', 'Student not found');
        }

        $validated = $request->validate([
            'generation_id' => 'required|exists:generations,id',
            'class_id' => 'required|exists:classes,id',
        ]);

        // Verify class belongs to generation
        $class = ClassModel::find($validated['class_id']);
        if ($class->generation_id != $validated['generation_id']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Class does not belong to the selected generation'
                ], 400);
            }
            return back()->with('error', 'Class does not belong to the selected generation');
        }

        // Check if already enrolled
        if ($student->isEnrolledIn($validated['class_id'], $validated['generation_id'])) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Student is already enrolled in this class'
                ], 400);
            }
            return back()->with('error', 'Student is already enrolled in this class');
        }

        $student->enrollIn($validated['generation_id'], $validated['class_id']);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Student enrolled successfully'
            ], 200);
        }

        return back()->with('success', 'Student enrolled successfully');
    }

    /**
     * Unenroll student from a class.
     */
    public function unenroll(Request $request, string $id)
    {
        $student = Student::find($id);

        if (!$student) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Student not found'
                ], 404);
            }
            return back()->with('error', 'Student not found');
        }

        $validated = $request->validate([
            'enrollment_id' => 'required|exists:generation_class_student,id',
        ]);

        $enrollment = GenerationClassStudent::find($validated['enrollment_id']);

        if (!$enrollment || $enrollment->student_id != $student->id) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Enrollment not found'
                ], 404);
            }
            return back()->with('error', 'Enrollment not found');
        }

        $enrollment->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Student unenrolled successfully'
            ], 200);
        }

        return back()->with('success', 'Student unenrolled successfully');
    }
}
