<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class GantiPasswordWajibController extends Controller
{
    public function tampil(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if (! $user->must_change_password) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Auth/GantiPasswordWajib', [
            'nama' => $user->nama,
            'username' => $user->username,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'password' => ['required', 'string', 'confirmed', new \App\Rules\KataSandiKuat($request->user()?->username)],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        if (Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Kata sandi baru tidak boleh sama dengan kata sandi awal.']);
        }

        if (strcasecmp($data['password'], (string) $user->username) === 0) {
            return back()->withErrors(['password' => 'Kata sandi tidak boleh sama dengan username.']);
        }

        $user->update(['password' => $data['password'], 'must_change_password' => false]);

        return redirect()->route('dashboard')->with('success', 'Kata sandi berhasil diganti. Selamat bekerja!');
    }
}
