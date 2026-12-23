<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    /** Halaman penyewa: hanya menampilkan data milik akun yang sedang login. */
    public function __invoke(Request $request)
    {
        abort_unless($request->user()->isTenant(), 403);

        $tenant = $request->user()->tenant;
        $tenant?->load('activeLease.room');

        $reminders = app(\App\Services\ReminderService::class);

        return view('portal.index', [
            'reminders' => $reminders,
            'tenant' => $tenant,
            'invoices' => $tenant
                ? $tenant->invoices()->where('status', '!=', 'void')->latest('period')->get()
                : collect(),
            'rooms' => Room::with('activeLease')->orderBy('code')->get()
                ->filter(fn (Room $room) => $room->status === 'tersedia'),
        ]);
    }
}
