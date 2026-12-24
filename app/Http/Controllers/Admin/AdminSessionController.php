<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminSessionController extends Controller
{
    // عرض صفحة تسجيل الدخول
    public function create()
    {
        return view('admin.auth.login');
    }

    // تنفيذ تسجيل الدخول
    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required','email'],
            'password' => ['required','string'],
        ]);

        if (Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->route('admin.dashboard')->with('success', 'the login is done succesfully');
        }

        return back()->withErrors([
            'email' => 'the information of login is invalid',
        ])->onlyInput('email');
    }

    // تنفيذ تسجيل الخروج
    public function destroy(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'logout is done succesfuly');
    }
}
