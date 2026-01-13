<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\Major;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ProgramController extends Controller
{
    /**
     * Display a listing of programs.
     */
    public function index()
    {
        $programs = Program::with('major')->get();
        
        // Check if request wants JSON (API) or HTML (Web)
        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $programs
            ], 200);
        }

        // Return Inertia response for web
        return Inertia::render('Programs/Index', [
            'programs' => $programs,
        ]);
    }

    /**
     * Show the form for creating a new program.
     */
    public function create()
    {
        $majors = Major::all();
        
        return Inertia::render('Programs/Create', [
            'majors' => $majors,
        ]);
    }

    /**
     * Store a newly created program.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'major_id' => 'required|exists:majors,id',
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
            ]);

            $program = Program::create($validated);
            $program->load('major');

            // Check if request wants JSON (API) or HTML (Web)
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Program created successfully',
                    'data' => $program
                ], 201);
            }

            return redirect()->route('programs.index')
                ->with('success', 'Program created successfully');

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
     * Display the specified program (API only).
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
     * Show the form for editing the specified program.
     */
    public function edit(string $id)
    {
        $program = Program::with('major')->findOrFail($id);
        $majors = Major::all();

        return Inertia::render('Programs/Edit', [
            'program' => $program,
            'majors' => $majors,
        ]);
    }

    /**
     * Update the specified program.
     */
    public function update(Request $request, string $id)
    {
        $program = Program::find($id);

        if (!$program) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Program not found'
                ], 404);
            }
            abort(404);
        }

        try {
            $validated = $request->validate([
                'major_id' => 'required|exists:majors,id',
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
            ]);

            $program->update($validated);
            $program->load('major');

            // Check if request wants JSON (API) or HTML (Web)
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Program updated successfully',
                    'data' => $program
                ], 200);
            }

            return redirect()->route('programs.index')
                ->with('success', 'Program updated successfully');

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
     * Remove the specified program.
     */
    public function destroy(string $id)
    {
        $program = Program::find($id);

        if (!$program) {
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Program not found'
                ], 404);
            }
            abort(404);
        }

        $program->delete();

        // Check if request wants JSON (API) or HTML (Web)
        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Program deleted successfully'
            ], 200);
        }

        return redirect()->route('programs.index')
            ->with('success', 'Program deleted successfully');
    }

    /**
     * Get programs by major (API only).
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