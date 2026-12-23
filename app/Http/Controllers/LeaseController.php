<?php

namespace App\Http\Controllers;

use App\Models\Lease;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeaseController extends Controller
{
    public function index(Request $request)
    {
        $leases = Lease::with(['room', 'tenant'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw("case when status = 'active' then 0 else 1 end")
            ->latest('start_date')->paginate(15)->withQueryString();

        return view('leases.index', compact('leases'));
    }

    public function create(Request $request)
    {
        $rooms = Room::with('activeLease')->where('under_maintenance', false)->orderBy('code')->get()
            ->filter(fn (Room $r) => ! $r->activeLease);
        $tenants = Tenant::listed()->whereDoesntHave('leases', fn ($q) => $q->where('status', 'active'))->orderBy('name')->get();

        return view('leases.create', [
            'rooms' => $rooms,
            'tenants' => $tenants,
            'selectedRoom' => $request->integer('room_id') ?: null,
            'selectedTenant' => $request->integer('tenant_id') ?: null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'room_id' => ['required', Rule::exists('rooms', 'id')],
            'tenant_id' => ['required', Rule::exists('tenants', 'id')],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after:start_date'],
            'monthly_rent' => ['nullable', 'integer', 'min:0'],
            'deposit' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $room = Room::findOrFail($data['room_id']);
        if ($room->activeLease || $room->under_maintenance) {
            return back()->withInput()->with('error', "Kamar {$room->code} sedang terisi atau dalam perbaikan.");
        }
        if (Lease::active()->where('tenant_id', $data['tenant_id'])->exists()) {
            return back()->withInput()->with('error', 'Penghuni ini masih memiliki sewa aktif.');
        }

        $data['monthly_rent'] = $data['monthly_rent'] ?? $room->monthly_rent;
        $data['deposit'] = $data['deposit'] ?? 0;
        $data['status'] = 'active';
        $lease = Lease::create($data);

        return redirect()->route('rooms.show', $lease->room_id)->with('success', 'Check-in berhasil. Tagihan bulan berjalan bisa dibuat di menu Tagihan.');
    }

    public function edit(Lease $lease)
    {
        return view('leases.edit', compact('lease'));
    }

    public function update(Request $request, Lease $lease)
    {
        $data = $request->validate([
            'monthly_rent' => ['required', 'integer', 'min:0'],
            'deposit' => ['required', 'integer', 'min:0'],
            'end_date' => ['nullable', 'date', 'after:'.$lease->start_date->toDateString()],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $lease->update($data);

        return redirect()->route('leases.index')->with('success', 'Data sewa diperbarui.');
    }

    /** Check-out penghuni. */
    public function checkout(Request $request, Lease $lease)
    {
        $data = $request->validate([
            'end_date' => ['required', 'date', 'after_or_equal:'.$lease->start_date->toDateString()],
            'deposit_returned' => ['nullable', 'boolean'],
        ]);

        $lease->update([
            'end_date' => $data['end_date'],
            'deposit_returned' => $request->boolean('deposit_returned'),
            'status' => 'ended',
        ]);

        return redirect()->route('rooms.show', $lease->room_id)->with('success', 'Check-out berhasil, kamar kini tersedia.');
    }
}
