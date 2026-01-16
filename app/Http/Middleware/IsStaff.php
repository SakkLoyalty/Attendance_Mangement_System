<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Inertia\Inertia;

class IsStaff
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

    // Allow both admin and staff roles
    $userRole = Auth::user()->role;
    if ($userRole !== 'staff' && $userRole !== 'admin') {
      if ($request->expectsJson()) {
        return response()->json([
          'success' => false,
          'message' => 'Unauthorized. Only staff members and administrators can perform this action.'
        ], 403);
      }

      return Inertia::render('Error', [
        'status' => 403
      ])->toResponse($request)->setStatusCode(403);
    }

    return $next($request);
  }
}
