<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Models\Generation;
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
    public function index()
    {
        $students = Student::with('generation.program.major')->get();

        // Check if request wants JSON (API) or HTML (Web)
        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $students
            ], 200);
        }

        // Return Inertia response for web
        return Inertia::render('Students/Index', [
            'students' => $students,
        ]);
    }

    /**
     * Show the form for creating a new student.
     */
    public function create()
    {
        $generations = Generation::with('program.major')
            ->where('status', 'active')
            ->orderBy('year', 'desc')
            ->get();

        return Inertia::render('Students/Create', [
            'generations' => $generations,
        ]);
    }

    /**
     * Store a newly created student.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|string|min:8|confirmed',
                'student_id' => 'required|string|max:255|unique:students,student_id',
                'generation_id' => 'required|exists:generations,id',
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

                // Create student record
                $student = Student::create([
                    'user_id' => $user->id,
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'student_id' => $validated['student_id'],
                    'generation_id' => $validated['generation_id'],
                    'phone' => $validated['phone'],
                    'address' => $validated['address'],
                    'status' => $validated['status'],
                ]);

                $student->load('generation.program.major');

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
                    ->with('success', 'Student created successfully');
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
        $student = Student::with(['generation.program.major', 'attendances'])->find($id);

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
        $student = Student::with('generation.program.major')->findOrFail($id);
        $generations = Generation::with('program.major')
            ->where('status', 'active')
            ->orderBy('year', 'desc')
            ->get();

        return Inertia::render('Students/Edit', [
            'student' => $student,
            'generations' => $generations,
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
                'generation_id' => 'required|exists:generations,id',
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
                    'generation_id' => $validated['generation_id'],
                    'phone' => $validated['phone'],
                    'address' => $validated['address'],
                    'status' => $validated['status'],
                ]);

                $student->load('generation.program.major');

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

        $students = Student::where('generation_id', $generationId)
            ->where('status', 'active')
            ->with('generation.program.major')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $students
        ], 200);
    }
}
