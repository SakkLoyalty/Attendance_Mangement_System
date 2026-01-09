<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ClassController extends Controller
{
    /**
     * Display a listing of classes.
     */
    public function index(): JsonResponse
    {
        $classes = ClassModel::with(['program.major', 'schedules'])->get();
        
        return response()->json([
            'success' => true,
            'data' => $classes
        ], 200);
    }

    /**
     * Store a newly created class.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'program_id' => 'required|exists:programs,id',
                'name' => 'required|string|max:255',
                'code' => 'required|string|max:50|unique:classes,code',
                'room' => 'nullable|string|max:100',
                'latitude' => 'required|numeric|between:-90,90',
                'longitude' => 'required|numeric|between:-180,180',
                'radius' => 'nullable|integer|min:1|max:1000', // radius in meters
            ]);

            // Set default radius if not provided
            if (!isset($validated['radius'])) {
                $validated['radius'] = 50; // default 50 meters
            }

            $class = ClassModel::create($validated);
            $class->load('program.major');

            return response()->json([
                'success' => true,
                'message' => 'Class created successfully',
                'data' => $class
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
     * Display the specified class.
     */
    public function show(string $id): JsonResponse
    {
        $class = ClassModel::with(['program.major', 'schedules.teacher', 'students'])->find($id);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $class
        ], 200);
    }

    /**
     * Update the specified class.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $class = ClassModel::find($id);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found'
            ], 404);
        }

        try {
            $validated = $request->validate([
                'program_id' => 'required|exists:programs,id',
                'name' => 'required|string|max:255',
                'code' => 'required|string|max:50|unique:classes,code,' . $id,
                'room' => 'nullable|string|max:100',
                'latitude' => 'required|numeric|between:-90,90',
                'longitude' => 'required|numeric|between:-180,180',
                'radius' => 'nullable|integer|min:1|max:1000',
            ]);

            $class->update($validated);
            $class->load('program.major');

            return response()->json([
                'success' => true,
                'message' => 'Class updated successfully',
                'data' => $class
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
     * Remove the specified class.
     */
    public function destroy(string $id): JsonResponse
    {
        $class = ClassModel::find($id);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found'
            ], 404);
        }

        $class->delete();

        return response()->json([
            'success' => true,
            'message' => 'Class deleted successfully'
        ], 200);
    }

    /**
     * Get classes by program.
     */
    public function getByProgram(string $programId): JsonResponse
    {
        $program = Program::find($programId);

        if (!$program) {
            return response()->json([
                'success' => false,
                'message' => 'Program not found'
            ], 404);
        }

        $classes = ClassModel::where('program_id', $programId)
                            ->with(['schedules.teacher'])
                            ->get();

        return response()->json([
            'success' => true,
            'data' => $classes
        ], 200);
    }
}