<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Major;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class MajorController extends Controller
{
    /**
     * Display a listing of majors.
     */
    public function index(): JsonResponse
    {
        $majors = Major::with('programs')->get();
        
        return response()->json([
            'success' => true,
            'data' => $majors
        ], 200);
    }

    /**
     * Store a newly created major.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:majors,name',
                'description' => 'nullable|string',
            ]);

            $major = Major::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Major created successfully',
                'data' => $major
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
     * Display the specified major.
     */
    public function show(string $id): JsonResponse
    {
        $major = Major::with('programs')->find($id);

        if (!$major) {
            return response()->json([
                'success' => false,
                'message' => 'Major not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $major
        ], 200);
    }

    /**
     * Update the specified major.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $major = Major::find($id);

        if (!$major) {
            return response()->json([
                'success' => false,
                'message' => 'Major not found'
            ], 404);
        }

        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:majors,name,' . $id,
                'description' => 'nullable|string',
            ]);

            $major->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Major updated successfully',
                'data' => $major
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
     * Remove the specified major.
     */
    public function destroy(string $id): JsonResponse
    {
        $major = Major::find($id);

        if (!$major) {
            return response()->json([
                'success' => false,
                'message' => 'Major not found'
            ], 404);
        }

        $major->delete();

        return response()->json([
            'success' => true,
            'message' => 'Major deleted successfully'
        ], 200);
    }
}