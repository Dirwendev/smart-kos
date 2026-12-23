<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot');
    }

    public function send(Request $request)
    {
        $request->validate(['email' => ['required', 'email']], [
            'required' => 'Wajib diisi.', 'email' => 'Format email tidak valid.',
        ]);

        // Hanya akun aktif yang dikirimi tautan. Jawaban selalu sama agar email
        // yang terdaftar tidak bisa ditebak orang lain.
        Password::sendResetLink(['email' => $request->input('email'), 'is_active' => true]);

        return back()->with('status', 'Jika email terdaftar, tautan untuk mengatur ulang password sudah dikirim. Periksa kotak masuk Anda.');
    }

    public function form(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8), 'not_in:password,12345678'],
        ], [
            'required' => 'Wajib diisi.', 'email' => 'Format email tidak valid.',
            'confirmed' => 'Ulangi password tidak sama.', 'min' => 'Password minimal :min karakter.',
            'not_in' => 'Password terlalu mudah ditebak.',
        ]);

        $status = Password::reset(
            [...$data, 'password_confirmation' => $request->input('password_confirmation'), 'is_active' => true],
            function ($user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'must_change_password' => false,
                    'remember_token' => Str::random(60),
                ])->save();
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Tautan tidak valid atau sudah kedaluwarsa. Minta tautan baru.']);
        }

        return redirect()->route('login')->with('status', 'Password berhasil diubah. Silakan masuk.');
    }
}
