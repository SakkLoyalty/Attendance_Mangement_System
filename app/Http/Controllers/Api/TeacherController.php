<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TeacherController extends Controller
{
    /**
     * Display a listing of teachers.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $perPage = $request->input('per_page', 10);

        $query = Teacher::query();

        // Apply search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%")
                    ->orWhere('email', 'ILIKE', "%{$search}%")
                    ->orWhere('phone', 'ILIKE', "%{$search}%");
            });
        }

        $teachers = $query->orderBy('name', 'asc')->paginate($perPage);

        // Check if request wants JSON (API) or HTML (Web)
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $teachers
            ], 200);
        }

        // Return Inertia response for web
        return Inertia::render('Teachers/Index', [
            'teachers' => $teachers,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * Show the form for creating a new teacher.
     */
    public function create()
    {
        return Inertia::render('Teachers/Create');
    }

    /**
     * Store a newly created teacher.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|string|min:8|confirmed',
                'phone' => 'nullable|string|max:20',
                'address' => 'nullable|string',
                'bio' => 'nullable|string',
                'status' => 'required|in:active,inactive',
            ]);

            DB::beginTransaction();

            try {
                // Create user account
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                    'role' => 'teacher',
                ]);

                // Create teacher record
                $teacher = Teacher::create([
                    'user_id' => $user->id,
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'bio' => $validated['bio'] ?? null,
                    'status' => $validated['status'],
                ]);

                DB::commit();

                // Check if request wants JSON (API) or HTML (Web)
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Teacher created successfully',
                        'data' => $teacher
                    ], 201);
                }

                return redirect()->route('teachers.index')
                    ->with('success', 'Teacher created successfully');
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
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
     * Display the specified teacher (API only).
     */
    public function show(string $id): JsonResponse
    {
        $teacher = Teacher::with(['schedules.class', 'schedules.subject'])->find($id);

        if (!$teacher) {
            return response()->json([
                'success' => false,
                'message' => 'Teacher not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $teacher
        ], 200);
    }

    /**
     * Show the form for editing the specified teacher.
     */
    public function edit(string $id)
    {
        $teacher = Teacher::findOrFail($id);

        return Inertia::render('Teachers/Edit', [
            'teacher' => $teacher,
        ]);
    }

    /**
     * Update the specified teacher.
     */
    public function update(Request $request, string $id)
    {
        $teacher = Teacher::find($id);

        if (!$teacher) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Teacher not found'
                ], 404);
            }
            abort(404);
        }

        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email,' . ($teacher->user_id ?? 'NULL') . ',id',
                'password' => 'nullable|string|min:8|confirmed',
                'phone' => 'nullable|string|max:20',
                'address' => 'nullable|string',
                'bio' => 'nullable|string',
                'status' => 'required|in:active,inactive',
            ]);

            DB::beginTransaction();

            try {
                // Update user account if exists
                if ($teacher->user_id) {
                    $user = User::find($teacher->user_id);
                    if ($user) {
                        $userData = [
                            'name' => $validated['name'],
                            'email' => $validated['email'],
                        ];

                        // Only update password if provided
                        if (!empty($validated['password'])) {
                            $userData['password'] = Hash::make($validated['password']);
                        }

                        $user->update($userData);
                    }
                }

                // Update teacher record
                $teacher->update([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'bio' => $validated['bio'] ?? null,
                    'status' => $validated['status'],
                ]);

                DB::commit();

                // Check if request wants JSON (API) or HTML (Web)
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Teacher updated successfully',
                        'data' => $teacher
                    ], 200);
                }

                return redirect()->route('teachers.index')
                    ->with('success', 'Teacher updated successfully');
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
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
     * Remove the specified teacher.
     */
    public function destroy(string $id)
    {
        $teacher = Teacher::find($id);

        if (!$teacher) {
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Teacher not found'
                ], 404);
            }
            abort(404);
        }

        DB::beginTransaction();

        try {
            // Delete user account if exists
            if ($teacher->user_id) {
                User::find($teacher->user_id)?->delete();
            }

            // Delete teacher record
            $teacher->delete();

            DB::commit();

            // Check if request wants JSON (API) or HTML (Web)
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Teacher deleted successfully'
                ], 200);
            }

            return redirect()->route('teachers.index')
                ->with('success', 'Teacher deleted successfully');
        } catch (\Exception $e) {
            DB::rollBack();

            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete teacher'
                ], 500);
            }

            return redirect()->route('teachers.index')
                ->with('error', 'Failed to delete teacher');
        }
    }
}