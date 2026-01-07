<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /**
     * Handle main login request (Welcome Back page)
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8'],
        ]);

        $remember = $request->filled('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            // Redirect based on user role
            $user = Auth::user();

            if ($user->role === 'student') {
                return redirect()->intended('/student/dashboard');
            } elseif ($user->role === 'staff') {
                return redirect()->intended('/staff/dashboard');
            }

            return redirect()->intended('/dashboard');
        }

        throw ValidationException::withMessages([
            'email' => ['The provided credentials do not match our records.'],
        ]);
    }

    /**
     * Show student login form
     */
    public function showStudentLoginForm()
    {
        return view('auth.student-login');
    }

    /**
     * Handle student login request
     */
    public function studentLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8'],
        ]);

        $remember = $request->filled('remember');

        // Attempt to login and check if user is a student
        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            if ($user->role === 'student') {
                $request->session()->regenerate();
                return redirect()->intended('/student/dashboard');
            }

            // Logout if not a student
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => ['This account is not registered as a student.'],
            ]);
        }

        throw ValidationException::withMessages([
            'email' => ['The provided credentials do not match our records.'],
        ]);
    }

    /**
     * Show staff login form
     */
    public function showStaffLoginForm()
    {
        return view('auth.staff-login');
    }

    /**
     * Handle staff login request
     */
    public function staffLogin(Request $request)
    {
        $credentials = $request->validate([
            'staff_id' => ['required', 'string'],
            'password' => ['required', 'min:8'],
        ]);

        // Convert staff_id to email or use custom authentication
        // Option 1: If staff_id is actually email
        $loginCredentials = [
            'email' => $credentials['staff_id'],
            'password' => $credentials['password'],
        ];

        // Option 2: If you have a separate staff_id field
        // $loginCredentials = [
        //     'staff_id' => $credentials['staff_id'],
        //     'password' => $credentials['password'],
        // ];

        $remember = $request->filled('remember');

        if (Auth::attempt($loginCredentials, $remember)) {
            $user = Auth::user();

            if ($user->role === 'staff') {
                $request->session()->regenerate();
                return redirect()->intended('/staff/dashboard');
            }

            // Logout if not staff
            Auth::logout();

            throw ValidationException::withMessages([
                'staff_id' => ['This account is not registered as staff.'],
            ]);
        }

        throw ValidationException::withMessages([
            'staff_id' => ['The provided credentials do not match our records.'],
        ]);
    }

    /**
     * Handle logout request
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
