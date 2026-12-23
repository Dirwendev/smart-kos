<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $tenants = Tenant::listed()->with('activeLease.room')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")))
            ->when($request->status === 'aktif', fn ($q) => $q->whereHas('leases', fn ($l) => $l->where('status', 'active')))
            ->when($request->status === 'alumni', fn ($q) => $q->whereDoesntHave('leases', fn ($l) => $l->where('status', 'active')))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('tenants.index', compact('tenants'));
    }

    public function create()
    {
        return view('tenants.form', ['tenant' => new Tenant]);
    }

    public function store(Request $request)
    {
        $tenant = Tenant::create($this->validated($request));

        return redirect()->route('tenants.show', $tenant)->with('success', 'Penghuni ditambahkan. Lanjutkan dengan check-in ke kamar.');
    }

    public function show(Tenant $tenant)
    {
        $tenant->load(['leases.room', 'invoices' => fn ($q) => $q->with('room')->latest('period')]);

        return view('tenants.show', compact('tenant'));
    }

    public function edit(Tenant $tenant)
    {
        return view('tenants.form', compact('tenant'));
    }

    public function update(Request $request, Tenant $tenant)
    {
        $tenant->update($this->validated($request));

        return redirect()->route('tenants.show', $tenant)->with('success', 'Data penghuni diperbarui.');
    }

    public function destroy(Tenant $tenant)
    {
        if ($tenant->activeLease()->exists()) {
            return back()->with('error', "{$tenant->name} masih menempati kamar. Lakukan check-out terlebih dahulu.");
        }
        // Tagihan & pembayaran dipakai laporan laba, jadi tidak boleh ikut hilang
        if ($tenant->invoices()->exists()) {
            return back()->with('error', "{$tenant->name} punya riwayat tagihan sehingga tidak dapat dihapus.");
        }

        DB::transaction(function () use ($tenant) {
            $account = $tenant->user;
            $tenant->leases->each->delete(); // riwayat sewa tanpa tagihan (satu per satu agar tercatat di jejak audit)
            $tenant->delete();
            if ($account?->isTenant()) {
                $account->delete();
            }
        });

        return redirect()->route('tenants.index')->with('success', 'Penghuni dihapus.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'nik' => ['nullable', 'string', 'max:32'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_contact_name' => ['nullable', 'string', 'max:100'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'vehicle_plate' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
