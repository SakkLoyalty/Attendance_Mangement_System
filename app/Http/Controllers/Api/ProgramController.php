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
    public function index(Request $request)
    {
        $search = $request->input('search');
        $majorId = $request->input('major_id');
        $perPage = $request->input('per_page', 10);

        $query = Program::with('major');

        // Apply search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%")
                    ->orWhere('description', 'ILIKE', "%{$search}%");
            });
        }

        // Apply major filter
        if ($majorId) {
            $query->where('major_id', $majorId);
        }

        $programs = $query->orderBy('created_at', 'desc')->paginate($perPage);

        // Get all majors for filter dropdown
        $majors = Major::orderBy('name', 'asc')->get(['id', 'name']);

        // Check if request wants JSON (API) or HTML (Web)
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $programs,
                'majors' => $majors,
            ], 200);
        }

        // Return Inertia response for web
        return Inertia::render('Programs/Index', [
            'programs' => $programs,
            'majors' => $majors,
            'filters' => [
                'search' => $search,
                'major_id' => $majorId,
                'per_page' => $perPage,
            ],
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
