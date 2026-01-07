<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    /**
     * Handle registration request
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        // Create the user
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'student', // Default role, you can make this dynamic
        ]);

        // Log the user in
        Auth::login($user);

        // Regenerate session
        $request->session()->regenerate();

        // Redirect to appropriate dashboard
        if ($user->role === 'student') {
            return redirect('/student/dashboard')->with('success', 'Account created successfully!');
        } elseif ($user->role === 'staff') {
            return redirect('/staff/dashboard')->with('success', 'Account created successfully!');
        }

        return redirect('/dashboard')->with('success', 'Account created successfully!');
    }
}
