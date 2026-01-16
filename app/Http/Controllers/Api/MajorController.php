<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Major;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class MajorController extends Controller
{
    /**
     * Display a listing of majors.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $perPage = $request->input('per_page', 10);

        $query = Major::with('programs');

        // Apply search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%")
                    ->orWhere('description', 'ILIKE', "%{$search}%");
            });
        }

        $majors = $query->orderBy('created_at', 'desc')->paginate($perPage);

        // Check if request wants JSON (API) or HTML (Web)
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $majors,
            ], 200);
        }

        // Return Inertia response for web
        return Inertia::render('Majors/Index', [
            'majors' => $majors,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * Show the form for creating a new major.
     */
    public function create()
    {
        return Inertia::render('Majors/Create');
    }

    /**
     * Store a newly created major.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:majors,name',
                'description' => 'nullable|string',
            ]);

            $major = Major::create($validated);

            // Check if request wants JSON (API) or HTML (Web)
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Major created successfully',
                    'data' => $major,
                ], 201);
            }

            return redirect()->route('majors.index')
                ->with('message', 'Major created successfully');
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $e->errors(),
                ], 422);
            }
            throw $e;
        }
    }

    /**
     * Display the specified major (API only).
     */
    public function show(string $id): JsonResponse
    {
        $major = Major::with('programs')->find($id);

        if (!$major) {
            return response()->json([
                'success' => false,
                'message' => 'Major not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $major,
        ], 200);
    }

    /**
     * Show the form for editing the specified major.
     */
    public function edit(string $id)
    {
        $major = Major::with('programs')->findOrFail($id);

        return Inertia::render('Majors/Edit', [
            'major' => $major,
        ]);
    }

    /**
     * Update the specified major.
     */
    public function update(Request $request, string $id)
    {
        $major = Major::find($id);

        if (!$major) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Major not found',
                ], 404);
            }
            abort(404);
        }

        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:majors,name,' . $id,
                'description' => 'nullable|string',
            ]);

            $major->update($validated);

            // Check if request wants JSON (API) or HTML (Web)
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Major updated successfully',
                    'data' => $major,
                ], 200);
            }

            return redirect()->route('majors.index')
                ->with('message', 'Major updated successfully');
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $e->errors(),
                ], 422);
            }
            throw $e;
        }
    }

    /**
     * Remove the specified major.
     */
    public function destroy(string $id)
    {
        $major = Major::find($id);

        if (!$major) {
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Major not found',
                ], 404);
            }
            abort(404);
        }

        $major->delete();

        // Check if request wants JSON (API) or HTML (Web)
        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Major deleted successfully',
            ], 200);
        }

        return redirect()->route('majors.index')
            ->with('message', 'Major deleted successfully');
    }
}
