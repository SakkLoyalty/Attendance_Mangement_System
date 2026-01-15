<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SubjectController extends Controller
{
    /**
     * Display a listing of subjects.
     */
    public function index()
    {
        $subjects = Subject::with('program.major')->get();

        // Check if request wants JSON (API) or HTML (Web)
        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $subjects
            ], 200);
        }

        // Return Inertia response for web
        return Inertia::render('Subjects/Index', [
            'subjects' => $subjects,
        ]);
    }

    /**
     * Show the form for creating a new subject.
     */
    public function create()
    {
        $programs = Program::with('major')->get();

        return Inertia::render('Subjects/Create', [
            'programs' => $programs,
        ]);
    }

    /**
     * Store a newly created subject.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'program_id' => 'required|exists:programs,id',
                'name' => 'required|string|max:255',
                'code' => 'required|string|max:50',
                'description' => 'nullable|string',
            ]);

            // Check for duplicate code within the same program
            $exists = Subject::where('program_id', $validated['program_id'])
                ->where('code', $validated['code'])
                ->exists();

            if ($exists) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Validation failed',
                        'errors' => [
                            'code' => ['A subject with this code already exists in this program']
                        ]
                    ], 422);
                }

                return back()->withErrors([
                    'code' => 'A subject with this code already exists in this program'
                ])->withInput();
            }

            $subject = Subject::create($validated);
            $subject->load('program.major');

            // Check if request wants JSON (API) or HTML (Web)
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Subject created successfully',
                    'data' => $subject
                ], 201);
            }

            return redirect()->route('subjects.index')
                ->with('success', 'Subject created successfully');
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
     * Display the specified subject (API only).
     */
    public function show(string $id): JsonResponse
    {
        $subject = Subject::with(['program.major', 'schedules'])->find($id);

        if (!$subject) {
            return response()->json([
                'success' => false,
                'message' => 'Subject not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $subject
        ], 200);
    }

    /**
     * Show the form for editing the specified subject.
     */
    public function edit(string $id)
    {
        $subject = Subject::with('program.major')->findOrFail($id);
        $programs = Program::with('major')->get();

        return Inertia::render('Subjects/Edit', [
            'subject' => $subject,
            'programs' => $programs,
        ]);
    }

    /**
     * Update the specified subject.
     */
    public function update(Request $request, string $id)
    {
        $subject = Subject::find($id);

        if (!$subject) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Subject not found'
                ], 404);
            }
            abort(404);
        }

        try {
            $validated = $request->validate([
                'program_id' => 'required|exists:programs,id',
                'name' => 'required|string|max:255',
                'code' => 'required|string|max:50',
                'description' => 'nullable|string',
            ]);

            // Check for duplicate code within the same program (excluding current subject)
            $exists = Subject::where('program_id', $validated['program_id'])
                ->where('code', $validated['code'])
                ->where('id', '!=', $id)
                ->exists();

            if ($exists) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Validation failed',
                        'errors' => [
                            'code' => ['A subject with this code already exists in this program']
                        ]
                    ], 422);
                }

                return back()->withErrors([
                    'code' => 'A subject with this code already exists in this program'
                ])->withInput();
            }

            $subject->update($validated);
            $subject->load('program.major');

            // Check if request wants JSON (API) or HTML (Web)
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Subject updated successfully',
                    'data' => $subject
                ], 200);
            }

            return redirect()->route('subjects.index')
                ->with('success', 'Subject updated successfully');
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
     * Remove the specified subject.
     */
    public function destroy(string $id)
    {
        $subject = Subject::find($id);

        if (!$subject) {
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Subject not found'
                ], 404);
            }
            abort(404);
        }

        // Check if subject is being used in schedules
        $schedulesCount = $subject->schedules()->count();

        if ($schedulesCount > 0) {
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => "Cannot delete subject. It is being used in {$schedulesCount} schedule(s)."
                ], 400);
            }

            return redirect()->route('subjects.index')
                ->with('error', "Cannot delete subject. It is being used in {$schedulesCount} schedule(s).");
        }

        $subject->delete();

        // Check if request wants JSON (API) or HTML (Web)
        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Subject deleted successfully'
            ], 200);
        }

        return redirect()->route('subjects.index')
            ->with('success', 'Subject deleted successfully');
    }

    /**
     * Get subjects by program (API only).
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

        $subjects = Subject::where('program_id', $programId)
            ->with('program.major')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $subjects
        ], 200);
    }
}
