<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StudentController extends Controller
{
    /**
     * Display a listing of students.
     */
    public function index(): JsonResponse
    {
        $students = Student::with(['user', 'program.major', 'classes'])->get();
        
        return response()->json([
            'success' => true,
            'data' => $students
        ], 200);
    }

    /**
     * Store a newly created student with user account.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'nullable|string|min:8', // Optional: staff can set password or it will be auto-generated
                'student_id_number' => 'required|string|unique:students,student_id_number',
                'program_id' => 'required|exists:programs,id',
                'enrollment_date' => 'nullable|date',
            ]);

            // Start database transaction
            DB::beginTransaction();

            try {
                // Generate password if not provided
                $password = $validated['password'] ?? Str::random(12);
                $plainPassword = $password; // Store for response

                // Create user account
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => Hash::make($password),
                    'role' => 'student',
                ]);

                // Create student profile
                $student = Student::create([
                    'user_id' => $user->id,
                    'student_id_number' => $validated['student_id_number'],
                    'program_id' => $validated['program_id'],
                    'enrollment_date' => $validated['enrollment_date'] ?? now(),
                ]);

                $student->load(['user', 'program.major']);

                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Student created successfully',
                    'data' => [
                        'student' => $student,
                        'credentials' => [
                            'email' => $user->email,
                            'password' => $validated['password'] ? null : $plainPassword, // Only show if auto-generated
                        ]
                    ]
                ], 201);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create student',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified student.
     */
    public function show(string $id): JsonResponse
    {
        $student = Student::with(['user', 'program.major', 'classes.schedules', 'attendances'])->find($id);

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
     * Update the specified student.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $student = Student::with('user')->find($id);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found'
            ], 404);
        }

        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email,' . $student->user_id,
                'student_id_number' => 'required|string|unique:students,student_id_number,' . $id,
                'program_id' => 'required|exists:programs,id',
                'enrollment_date' => 'nullable|date',
            ]);

            DB::beginTransaction();

            try {
                // Update user account
                $student->user->update([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                ]);

                // Update student profile
                $student->update([
                    'student_id_number' => $validated['student_id_number'],
                    'program_id' => $validated['program_id'],
                    'enrollment_date' => $validated['enrollment_date'] ?? $student->enrollment_date,
                ]);

                $student->load(['user', 'program.major']);

                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Student updated successfully',
                    'data' => $student
                ], 200);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update student',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified student and their user account.
     */
    public function destroy(string $id): JsonResponse
    {
        $student = Student::with('user')->find($id);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found'
            ], 404);
        }

        DB::beginTransaction();

        try {
            $userId = $student->user_id;
            
            // Delete student profile (will cascade to enrollments due to foreign key)
            $student->delete();
            
            // Delete user account
            User::find($userId)->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Student and user account deleted successfully'
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete student',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get student's enrolled classes.
     */
    public function getClasses(string $id): JsonResponse
    {
        $student = Student::find($id);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found'
            ], 404);
        }

        $classes = $student->classes()
                          ->with(['program.major', 'schedules.teacher'])
                          ->get();

        return response()->json([
            'success' => true,
            'data' => $classes
        ], 200);
    }

    /**
     * Get student's attendance history.
     */
    public function getAttendances(string $id): JsonResponse
    {
        $student = Student::find($id);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found'
            ], 404);
        }

        $attendances = $student->attendances()
                              ->with(['schedule.class', 'schedule.teacher'])
                              ->orderBy('date', 'desc')
                              ->get();

        return response()->json([
            'success' => true,
            'data' => $attendances
        ], 200);
    }

    /**
     * Reset student password (staff only).
     */
    public function resetPassword(Request $request, string $id): JsonResponse
    {
        $student = Student::with('user')->find($id);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found'
            ], 404);
        }

        try {
            $validated = $request->validate([
                'password' => 'required|string|min:8|confirmed', // requires password_confirmation field
            ]);

            $student->user->update([
                'password' => Hash::make($validated['password']),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Password reset successfully'
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }
    }
}