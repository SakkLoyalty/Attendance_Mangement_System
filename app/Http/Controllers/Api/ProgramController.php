<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\Major;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ProgramController extends Controller
{
    /**
     * Display a listing of programs.
     */
    public function index(): JsonResponse
    {
        $programs = Program::with('major')->get();
        
        return response()->json([
            'success' => true,
            'data' => $programs
        ], 200);
    }

    /**
     * Store a newly created program.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'major_id' => 'required|exists:majors,id',
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
            ]);

            $program = Program::create($validated);
            $program->load('major');

            return response()->json([
                'success' => true,
                'message' => 'Program created successfully',
                'data' => $program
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
     * Display the specified program.
     */
    public function show(string $id): JsonResponse
    {
        $program = Program::with(['major', 'classes', 'students'])->find($id);

        if (!$program) {
            return response()->json([
                'success' => false,
                'message' => 'Program not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $program
        ], 200);
    }

    /**
     * Update the specified program.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $program = Program::find($id);

        if (!$program) {
            return response()->json([
                'success' => false,
                'message' => 'Program not found'
            ], 404);
        }

        try {
            $validated = $request->validate([
                'major_id' => 'required|exists:majors,id',
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
            ]);

            $program->update($validated);
            $program->load('major');

            return response()->json([
                'success' => true,
                'message' => 'Program updated successfully',
                'data' => $program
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
     * Remove the specified program.
     */
    public function destroy(string $id): JsonResponse
    {
        $program = Program::find($id);

        if (!$program) {
            return response()->json([
                'success' => false,
                'message' => 'Program not found'
            ], 404);
        }

        $program->delete();

        return response()->json([
            'success' => true,
            'message' => 'Program deleted successfully'
        ], 200);
    }

    /**
     * Get programs by major.
     */
    public function getByMajor(string $majorId): JsonResponse
    {
        $major = Major::find($majorId);

        if (!$major) {
            return response()->json([
                'success' => false,
                'message' => 'Major not found'
            ], 404);
        }

        $programs = Program::where('major_id', $majorId)->get();

        return response()->json([
            'success' => true,
            'data' => $programs
        ], 200);
    }
}