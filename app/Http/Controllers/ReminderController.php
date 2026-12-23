<?php

namespace App\Http\Controllers;

use App\Services\ReminderService;

class ReminderController extends Controller
{
    public function index(ReminderService $reminders)
    {
        return view('reminders.index', [
            'reminders' => $reminders,
            'invoices' => $reminders->candidates(),
        ]);
    }

    /** Kirim sekarang semua pengingat yang sudah waktunya (sama seperti jadwal harian). */
    public function send(ReminderService $reminders)
    {
        $result = $reminders->run();

        if ($result['total'] === 0) {
            return back()->with('success', 'Tidak ada pengingat yang perlu dikirim saat ini.');
        }

        return back()->with('success', "{$result['emailed']} email pengingat terkirim"
            .($result['no_email'] ? ", {$result['no_email']} penghuni tanpa email (gunakan tombol WhatsApp)." : '.'));
    }
}
