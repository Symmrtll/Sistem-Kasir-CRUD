<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($data, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Email atau password tidak sesuai.']);
        }

        $request->session()->regenerate();

        if (! $request->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Akun sedang dinonaktifkan.']);
        }

        return redirect($this->redirectTarget($request));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Kembalikan pengguna ke halaman yang tadi diminta hanya jika halaman itu
     * boleh diakses oleh perannya; jika tidak, arahkan ke halaman utama peran.
     */
    private function redirectTarget(Request $request): string
    {
        $user = $request->user();
        $home = $user->role === 'pelanggan' ? route('catalog.index') : route('dashboard');

        $intended = (string) $request->session()->pull('url.intended', $home);
        $path = trim((string) parse_url($intended, PHP_URL_PATH), '/');
        $prefix = explode('/', $path)[0];

        $allowedPrefixes = match ($user->role) {
            'pelanggan' => ['katalog', 'riwayat-saya'],
            'karyawan' => ['', 'sales'],
            default => ['', 'products', 'customers', 'suppliers', 'sales'],
        };

        return in_array($prefix, $allowedPrefixes, true) ? $intended : $home;
    }
}
