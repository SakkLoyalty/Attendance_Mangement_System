<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Generation;
use App\Models\Program;
use App\Models\Major;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class GenerationController extends Controller
{
  /**
   * Display a listing of generations.
   */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $programId = $request->input('program_id');
        $majorId = $request->input('major_id');
        $status = $request->input('status');
        $perPage = $request->input('per_page', 10);

        $query = Generation::with('program.major');

        // Apply search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('year', 'ILIKE', "%{$search}%")
                    ->orWhere('name', 'ILIKE', "%{$search}%")
                    ->orWhere('generation_number', 'ILIKE', "%{$search}%");
            });
        }

        // Apply program filter
        if ($programId) {
            $query->where('program_id', $programId);
        }

        // Apply major filter (through program relationship)
        if ($majorId) {
            $query->whereHas('program', function ($q) use ($majorId) {
                $q->where('major_id', $majorId);
            });
        }

        // Apply status filter
        if ($status) {
            $query->where('status', $status);
        }

        $generations = $query->orderBy('year', 'desc')
            ->orderBy('generation_number', 'desc')
            ->paginate($perPage);

        // Get all programs and majors for filter dropdowns
        $programs = Program::with('major')->orderBy('name', 'asc')->get(['id', 'name', 'major_id']);
        $majors = Major::orderBy('name', 'asc')->get(['id', 'name']);

        // Check if request wants JSON (API) or HTML (Web)
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $generations,
                'programs' => $programs,
                'majors' => $majors,
            ], 200);
        }

        // Return Inertia response for web
        return Inertia::render('Generations/Index', [
            'generations' => $generations,
            'programs' => $programs,
            'majors' => $majors,
            'filters' => [
                'search' => $search,
                'program_id' => $programId,
                'major_id' => $majorId,
                'status' => $status,
                'per_page' => $perPage,
            ],
        ]);
    }


  /**
   * Show the form for creating a new generation.
   */
  public function create()
  {
    $programs = Program::with('major')->get();

    return Inertia::render('Generations/Create', [
      'programs' => $programs,
    ]);
  }

  /**
   * Store a newly created generation.
   */
  public function store(Request $request)
  {
    try {
      $validated = $request->validate([
        'program_id' => 'required|exists:programs,id',
        'year' => 'required|integer|min:2020|max:2035',
        'generation_number' => 'required|integer|min:1',
        'name' => 'nullable|string|max:255',
        'status' => 'required|in:active,inactive,graduated',
      ]);

      // Check if this program + year combination already exists
      $exists = Generation::where('program_id', $validated['program_id'])
        ->where('year', $validated['year'])
        ->exists();

      if ($exists) {
        if ($request->expectsJson()) {
          return response()->json([
            'success' => false,
            'message' => 'This program already has a generation for this year',
            'errors' => ['year' => ['A generation for this program and year already exists']]
          ], 422);
        }

        return back()->withErrors(['year' => 'A generation for this program and year already exists']);
      }

      $generation = Generation::create($validated);
      $generation->load('program.major');

      // Check if request wants JSON (API) or HTML (Web)
      if ($request->expectsJson()) {
        return response()->json([
          'success' => true,
          'message' => 'Generation created successfully',
          'data' => $generation
        ], 201);
      }

      return redirect()->route('generations.index')
        ->with('success', 'Generation created successfully');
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
   * Display the specified generation (API only).
   */
  public function show(string $id): JsonResponse
  {
    $generation = Generation::with(['program.major', 'students'])->find($id);

    if (!$generation) {
      return response()->json([
        'success' => false,
        'message' => 'Generation not found'
      ], 404);
    }

    return response()->json([
      'success' => true,
      'data' => $generation
    ], 200);
  }

  /**
   * Show the form for editing the specified generation.
   */
  public function edit(string $id)
  {
    $generation = Generation::with('program.major')->findOrFail($id);
    $programs = Program::with('major')->get();

    return Inertia::render('Generations/Edit', [
      'generation' => $generation,
      'programs' => $programs,
    ]);
  }

  /**
   * Update the specified generation.
   */
  public function update(Request $request, string $id)
  {
    $generation = Generation::find($id);

    if (!$generation) {
      if ($request->expectsJson()) {
        return response()->json([
          'success' => false,
          'message' => 'Generation not found'
        ], 404);
      }
      abort(404);
    }

    try {
      $validated = $request->validate([
        'program_id' => 'required|exists:programs,id',
        'year' => 'required|integer|min:2020|max:2035',
        'generation_number' => 'required|integer|min:1',
        'name' => 'nullable|string|max:255',
        'status' => 'required|in:active,inactive,graduated',
      ]);

      // Check if this program + year combination already exists (excluding current)
      $exists = Generation::where('program_id', $validated['program_id'])
        ->where('year', $validated['year'])
        ->where('id', '!=', $id)
        ->exists();

      if ($exists) {
        if ($request->expectsJson()) {
          return response()->json([
            'success' => false,
            'message' => 'This program already has a generation for this year',
            'errors' => ['year' => ['A generation for this program and year already exists']]
          ], 422);
        }

        return back()->withErrors(['year' => 'A generation for this program and year already exists']);
      }

      $generation->update($validated);
      $generation->load('program.major');

      // Check if request wants JSON (API) or HTML (Web)
      if ($request->expectsJson()) {
        return response()->json([
          'success' => true,
          'message' => 'Generation updated successfully',
          'data' => $generation
        ], 200);
      }

      return redirect()->route('generations.index')
        ->with('success', 'Generation updated successfully');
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
   * Remove the specified generation.
   */
  public function destroy(string $id)
  {
    $generation = Generation::find($id);

    if (!$generation) {
      if (request()->expectsJson()) {
        return response()->json([
          'success' => false,
          'message' => 'Generation not found'
        ], 404);
      }
      abort(404);
    }

    // Check if generation has students
    if ($generation->students()->count() > 0) {
      if (request()->expectsJson()) {
        return response()->json([
          'success' => false,
          'message' => 'Cannot delete generation with enrolled students'
        ], 422);
      }

      return redirect()->route('generations.index')
        ->with('error', 'Cannot delete generation with enrolled students');
    }

    $generation->delete();

    // Check if request wants JSON (API) or HTML (Web)
    if (request()->expectsJson()) {
      return response()->json([
        'success' => true,
        'message' => 'Generation deleted successfully'
      ], 200);
    }

    return redirect()->route('generations.index')
      ->with('success', 'Generation deleted successfully');
  }

  /**
   * Get generations by program (API only).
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

    $generations = Generation::where('program_id', $programId)
      ->where('status', 'active')
      ->orderBy('year', 'desc')
      ->get();

    return response()->json([
      'success' => true,
      'data' => $generations
    ], 200);
  }
}
