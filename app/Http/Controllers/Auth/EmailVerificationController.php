<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    public function notice(Request $request)
    {
        if (! $request->user()->needsEmailVerification()) {
            return redirect()->route('portal');
        }

        return view('auth.verify');
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return redirect()->route('portal')->with('success', 'Email berhasil diverifikasi. Selamat datang!');
    }

    public function send(Request $request)
    {
        if ($request->user()->needsEmailVerification()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('status', 'Tautan verifikasi dikirim ulang. Periksa kotak masuk Anda.');
    }
}
