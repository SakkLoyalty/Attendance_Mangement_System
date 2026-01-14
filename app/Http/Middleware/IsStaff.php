<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Inertia\Inertia;

class IsStaff
{
  /**
   * Handle an incoming request.
   *
   * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
   */
  public function handle(Request $request, Closure $next): Response
  {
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

    // Check if user has staff role
    if (Auth::user()->role !== 'staff') {
      // For API requests
      if ($request->expectsJson()) {
        return response()->json([
          'success' => false,
          'message' => 'Unauthorized. Only staff members can perform this action.'
        ], 403);
      }

      // For Inertia/Web requests - render the Error page
      return Inertia::render('Error', [
        'status' => 403
      ])->toResponse($request)->setStatusCode(403);
    }

    return $next($request);
  }
}
