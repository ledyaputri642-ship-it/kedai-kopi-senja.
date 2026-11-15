<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            if (Auth::user()->role !== 'pelanggan') {
                Auth::logout();

                return back()->withErrors([
                    'email' => 'Akun ini bukan akun pelanggan.',
                ]);
            }

            return redirect()->route('dashboard.pelanggan');
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ]);
    }
}
