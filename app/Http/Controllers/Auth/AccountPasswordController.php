<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** Ganti password sendiri (untuk semua peran). */
class AccountPasswordController extends Controller
{
    public function edit(Request $request)
    {
        return view('account.password', ['forced' => $request->user()->must_change_password]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:current_password', 'not_in:password,12345678'],
        ], [
            'required' => 'Wajib diisi.',
            'current_password' => 'Password saat ini salah.',
            'confirmed' => 'Ulangi password tidak sama.',
            'min' => 'Password minimal :min karakter.',
            'different' => 'Password baru harus berbeda dari yang lama.',
            'not_in' => 'Password terlalu mudah ditebak.',
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => $request->input('password'),
            'must_change_password' => false,
            'remember_token' => Str::random(60),
        ])->save();
        $request->session()->regenerate();

        return redirect()->route($user->isTenant() ? 'portal' : 'dashboard')->with('success', 'Password berhasil diubah.');
    }
}
