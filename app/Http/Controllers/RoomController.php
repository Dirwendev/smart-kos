<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoomController extends Controller
{
    public function index()
    {
        $rooms = Room::with('activeLease.tenant')->orderBy('code')->get();

        return view('rooms.index', compact('rooms'));
    }

    public function create()
    {
        if (Room::count() >= kos('max_rooms')) {
            return redirect()->route('rooms.index')
                ->with('error', 'Jumlah kamar sudah mencapai batas maksimum ('.kos('max_rooms').'). Ubah KOS_MAX_ROOMS di .env bila perlu.');
        }

        return view('rooms.form', ['room' => new Room(['monthly_rent' => kos('default_rent'), 'floor' => 1])]);
    }

    public function store(Request $request)
    {
        abort_if(Room::count() >= kos('max_rooms'), 422, 'Batas maksimum kamar tercapai.');
        $room = Room::create($this->validated($request));

        return redirect()->route('rooms.show', $room)->with('success', 'Kamar berhasil ditambahkan.');
    }

    public function show(Room $room)
    {
        $room->load(['activeLease.tenant', 'leases.tenant']);
        // Query terpisah (bukan eager load + limit) agar tidak memakai window function,
        // sehingga tetap jalan di MySQL 5.7 / MariaDB 10.1 (XAMPP lama).
        $room->setRelation('invoices', $room->invoices()->with('tenant')->latest('period')->limit(12)->get());

        return view('rooms.show', compact('room'));
    }

    public function edit(Room $room)
    {
        return view('rooms.form', compact('room'));
    }

    public function update(Request $request, Room $room)
    {
        $room->update($this->validated($request, $room));

        return redirect()->route('rooms.show', $room)->with('success', 'Data kamar diperbarui.');
    }

    public function destroy(Room $room)
    {
        if ($room->leases()->exists()) {
            return back()->with('error', 'Kamar memiliki riwayat sewa sehingga tidak dapat dihapus.');
        }
        $room->delete();

        return redirect()->route('rooms.index')->with('success', 'Kamar dihapus.');
    }

    protected function validated(Request $request, ?Room $room = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('rooms')->ignore($room)],
            'name' => ['required', 'string', 'max:100'],
            'floor' => ['required', 'integer', 'min:0', 'max:50'],
            'size' => ['nullable', 'string', 'max:30'],
            'monthly_rent' => ['required', 'integer', 'min:0'],
            'facilities' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['under_maintenance'] = $request->boolean('under_maintenance');

        return $data;
    }
}
