<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\ClassModel;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class EnrollmentController extends Controller
{
    /**
     * Enroll a student in a class.
     */
    public function enroll(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'student_id' => 'required|exists:students,id',
                'class_id' => 'required|exists:classes,id',
            ]);

            $student = Student::find($validated['student_id']);
            $class = ClassModel::find($validated['class_id']);

            // Check if already enrolled
            if ($student->classes()->where('class_id', $validated['class_id'])->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Student is already enrolled in this class'
                ], 409); // Conflict
            }

            // Enroll student
            $student->classes()->attach($validated['class_id']);

            return response()->json([
                'success' => true,
                'message' => 'Student enrolled successfully',
                'data' => [
                    'student' => $student->load('user', 'program'),
                    'class' => $class->load('program.major', 'schedules.teacher')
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
     * Unenroll a student from a class.
     */
    public function unenroll(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'student_id' => 'required|exists:students,id',
                'class_id' => 'required|exists:classes,id',
            ]);

            $student = Student::find($validated['student_id']);

            // Check if enrolled
            if (!$student->classes()->where('class_id', $validated['class_id'])->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Student is not enrolled in this class'
                ], 404);
            }

            // Unenroll student
            $student->classes()->detach($validated['class_id']);

            return response()->json([
                'success' => true,
                'message' => 'Student unenrolled successfully'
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
     * Get all students enrolled in a class.
     */
    public function getClassStudents(string $classId): JsonResponse
    {
        $class = ClassModel::find($classId);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found'
            ], 404);
        }

        $students = $class->students()
                         ->with(['user', 'program.major'])
                         ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'class' => $class->load('program.major'),
                'students' => $students,
                'total_students' => $students->count()
            ]
        ], 200);
    }

    /**
     * Bulk enroll students in a class.
     */
    public function bulkEnroll(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'class_id' => 'required|exists:classes,id',
                'student_ids' => 'required|array|min:1',
                'student_ids.*' => 'exists:students,id',
            ]);

            $class = ClassModel::find($validated['class_id']);
            $studentIds = $validated['student_ids'];

            // Get students who are not already enrolled
            $alreadyEnrolled = $class->students()->whereIn('student_id', $studentIds)->pluck('student_id')->toArray();
            $newEnrollments = array_diff($studentIds, $alreadyEnrolled);

            if (empty($newEnrollments)) {
                return response()->json([
                    'success' => false,
                    'message' => 'All students are already enrolled in this class'
                ], 409);
            }

            // Bulk enroll
            $class->students()->attach($newEnrollments);

            return response()->json([
                'success' => true,
                'message' => 'Students enrolled successfully',
                'data' => [
                    'enrolled_count' => count($newEnrollments),
                    'already_enrolled_count' => count($alreadyEnrolled),
                    'total_students_now' => $class->students()->count()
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
     * Bulk unenroll students from a class.
     */
    public function bulkUnenroll(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'class_id' => 'required|exists:classes,id',
                'student_ids' => 'required|array|min:1',
                'student_ids.*' => 'exists:students,id',
            ]);

            $class = ClassModel::find($validated['class_id']);
            $studentIds = $validated['student_ids'];

            // Unenroll students
            $detachedCount = $class->students()->detach($studentIds);

            return response()->json([
                'success' => true,
                'message' => 'Students unenrolled successfully',
                'data' => [
                    'unenrolled_count' => $detachedCount,
                    'total_students_now' => $class->students()->count()
                ]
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