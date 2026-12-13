<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function form()
    {
        if (Auth::check()) {
            return redirect()->route('petugas.screening');
        }

        return view('petugas.login');
    }

    public function proses(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'Username atau email harus diisi.',
            'password.required' => 'Password harus diisi.',
        ]);

        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password']])) {
            // Pesan sengaja umum: tidak memberi tahu apakah username atau password yang salah.
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Username atau password salah.']);
        }

        $request->session()->regenerate(); // cegah session fixation

        return redirect()->intended(route('petugas.screening'));
    }

    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda');
    }
}
