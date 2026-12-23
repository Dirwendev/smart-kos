<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function show()
    {
        // Waktu tampil formulir (terenkripsi): pengirim otomatis biasanya mengirim seketika
        return view('auth.register', ['formToken' => Crypt::encryptString((string) now()->timestamp)]);
    }

    public function register(Request $request)
    {
        if (! $this->looksHuman($request)) {
            return back()->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['name' => 'Formulir kedaluwarsa atau terkirim terlalu cepat. Muat ulang halaman lalu coba lagi.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'lowercase', 'max:100', 'unique:users'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9\s\-]{8,}$/'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'required' => 'Wajib diisi.',
            'email' => 'Format email tidak valid.',
            'lowercase' => 'Email harus huruf kecil semua.',
            'unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'regex' => 'Nomor HP tidak valid.',
            'confirmed' => 'Ulangi password tidak sama.',
            'min' => 'Password minimal :min karakter.',
            'max' => 'Maksimal :max karakter.',
        ]);

        // Peran selalu ditetapkan di server, tidak pernah diambil dari input.
        // Data penghuni selalu baru: menautkan berdasarkan email tanpa verifikasi
        // akan membuat orang lain bisa melihat tagihan penghuni lama.
        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'tenant',
                'is_active' => true,
            ]);

            $tenant = new Tenant(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone']]);
            $tenant->user_id = $user->id;
            $tenant->save();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        if (User::verificationRequired()) {
            event(new Registered($user)); // mengirim email verifikasi

            return redirect()->route('verification.notice');
        }

        return redirect()->route('portal')->with('success', 'Akun berhasil dibuat. Selamat datang!');
    }

    /** Kolom jebakan (honeypot) harus kosong dan formulir harus tampil minimal 3 detik. */
    protected function looksHuman(Request $request): bool
    {
        if (filled($request->input('website'))) {
            return false;
        }

        try {
            $shownAt = (int) Crypt::decryptString((string) $request->input('form_token'));
        } catch (\Throwable) {
            return false;
        }
        $age = now()->timestamp - $shownAt;

        return $age >= 3 && $age <= 7200;
    }
}
