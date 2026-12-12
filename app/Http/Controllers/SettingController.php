<?php

namespace App\Http\Controllers;

use App\Support\KosSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function edit()
    {
        return view('settings.edit');
    }

    public function update(Request $request, KosSettings $settings)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'owner_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'default_rent' => ['required', 'integer', 'min:0'],
            'default_deposit' => ['required', 'integer', 'min:0'],
            'due_day' => ['required', 'integer', 'between:1,28'],
            'grace_days' => ['required', 'integer', 'between:0,31'],
            'late_fee' => ['required', 'integer', 'min:0'],
            'allocation' => ['required', Rule::in(['included', 'split_equal'])],
            'charge_lag_months' => ['required', 'integer', 'between:0,3'],
        ]);

        $settings->set([
            'name' => $data['name'],
            'address' => $data['address'] ?? '',
            'owner_name' => $data['owner_name'] ?? '',
            'phone' => $data['phone'] ?? '',
            'default_rent' => $data['default_rent'],
            'default_deposit' => $data['default_deposit'],
            'billing.due_day' => $data['due_day'],
            'billing.grace_days' => $data['grace_days'],
            'billing.late_fee' => $data['late_fee'],
            'utilities.allocation' => $data['allocation'],
            'utilities.charge_lag_months' => $data['charge_lag_months'],
        ]);

        return back()->with('success', 'Pengaturan disimpan.');
    }

    /** Kembalikan semua pengaturan ke nilai .env / config/kos.php */
    public function reset(KosSettings $settings)
    {
        \App\Models\Setting::query()->delete();
        $settings->flush();

        return back()->with('success', 'Pengaturan dikembalikan ke nilai default (.env).');
    }
}
