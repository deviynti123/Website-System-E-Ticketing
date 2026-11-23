<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(
            [
                'name'     => ['required', 'string'],
                'password' => ['required'],
            ],
            [
                'name.required'     => 'Nama wajib diisi.',
                'password.required' => 'Password wajib diisi.',
            ]
        );

        // Batasi percobaan login berulang (per nama + IP).
        $key = Str::lower($data['name']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'name' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        // Cari pengguna berdasarkan nama. Kalau ada lebih dari satu orang
        // dengan nama yang sama, login ditolak (supaya tidak salah akun).
        $matches = User::where('name', $data['name'])->limit(2)->get();
        $user    = $matches->count() === 1 ? $matches->first() : null;

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);

            // Pesan sengaja sama untuk nama salah / password salah.
            throw ValidationException::withMessages([
                'name' => 'Nama atau password salah.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));

        RateLimiter::clear($key);
        $request->session()->regenerate(); // cegah session fixation

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda berhasil keluar.');
    }
}