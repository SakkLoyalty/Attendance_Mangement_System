<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Inertia\Inertia;

class IsStudent
{
  public function handle(Request $request, Closure $next): Response
  {
    // Allow profile and logout routes for all authenticated users
    $allowedRoutes = ['profile.edit', 'profile.update', 'profile.destroy', 'logout'];
    if (in_array($request->route()->getName(), $allowedRoutes)) {
      return $next($request);
    }

    // Check if user is authenticated
    if (!Auth::check()) {
      if ($request->expectsJson()) {
        return response()->json([
          'success' => false,
          'message' => 'Unauthenticated'
        ], 401);
      }
      return redirect()->route('login');
    }

    // Check if user has student role
    if (Auth::user()->role !== 'student') {
      if ($request->expectsJson()) {
        return response()->json([
          'success' => false,
          'message' => 'Unauthorized. Only students can perform this action.'
        ], 403);
      }

      return Inertia::render('Error', [
        'status' => 403
      ])->toResponse($request)->setStatusCode(403);
    }

    return $next($request);
  }
}
