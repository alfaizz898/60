<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $type = $request->input('login_type', 'admin');

        if ($type === 'student') {
            $credentials = $request->validate([
                'nisn' => ['required', 'string'],
                'password' => ['required'],
            ]);

            if (Auth::attempt($credentials)) {
                $request->session()->regenerate();
                return redirect()->intended('student/dashboard');
            }

            return back()->withErrors([
                'nisn' => 'The provided credentials do not match our records.',
            ])->onlyInput('nisn')->withInput(['login_type' => 'student']);
        }

        // Default to Admin/Email login
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            if (Auth::user()->role === 'admin') {
                return redirect()->intended('admin/dashboard');
            }

            // Fallback if a non-admin tries to login via admin form (though email login works for anyone with email)
            // But we prefer students to use NISN.
            // For now, let's allow it but redirect correctly.
            return redirect()->intended('student/dashboard');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email')->withInput(['login_type' => 'admin']);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
