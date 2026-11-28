<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login', ['roles' => User::ROLES]);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Hanya akun berstatus Aktif yang boleh masuk
        $credentials = ['email' => $data['email'], 'password' => $data['password'], 'status' => 'Aktif'];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah, atau akun sedang nonaktif.',
            ]);
        }

        // Peran yang dipilih harus sama dengan peran akun
        if ($request->user()->role !== $data['role']) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'Akun ini tidak terdaftar sebagai '.User::ROLES[$data['role']].'.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', 'Berhasil masuk sebagai '.$request->user()->roleLabel().'.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar.');
    }
}
