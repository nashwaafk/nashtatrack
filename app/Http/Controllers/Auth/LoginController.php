<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login hanya dengan email + kata sandi.
 * Peran TIDAK dipilih oleh pengguna, tetapi dibaca dari kolom `role` milik akun di database.
 * Setelah login, RoleMiddleware (alias `role`) yang menentukan halaman mana yang boleh dibuka.
 */
class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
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

        $request->session()->regenerate();

        // Arahkan ke dashboard; DashboardController menampilkan isi sesuai peran akun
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
