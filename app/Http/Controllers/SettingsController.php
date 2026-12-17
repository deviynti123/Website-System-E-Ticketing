<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    public function show(Request $request)
    {
        return view('settings', ['user' => $request->user()]);
    }

    /** Mengganti nama akun. Nama dipakai untuk login, jadi harus unik. */
    public function updateProfile(Request $request)
    {
        $validated = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:100', Rule::unique('users', 'name')->ignore($request->user()->id)],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'name.unique' => 'Nama itu sudah dipakai akun lain.',
        ]);

        $request->user()->update(['name' => trim($validated['name'])]);

        return back()->with('profile_status', 'Nama berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.letters' => 'Kata sandi baru harus mengandung huruf.',
            'password.numbers' => 'Kata sandi baru harus mengandung angka.',
        ]);

        $request->user()->update(['password' => Hash::make($validated['password'])]);

        return back()->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
