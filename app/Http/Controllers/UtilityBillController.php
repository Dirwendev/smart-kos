<?php

namespace App\Http\Controllers;

use App\Models\UtilityBill;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UtilityBillController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) ($request->input('year') ?: now()->year);
        $bills = UtilityBill::where('period', 'like', $year.'-%')->orderByDesc('period')->orderBy('type')->get();

        // Rekap per bulan: listrik, air, total
        $recap = $bills->groupBy('period')->map(fn ($g) => [
            'listrik' => (int) $g->where('type', 'listrik')->sum('amount'),
            'air' => (int) $g->where('type', 'air')->sum('amount'),
            'total' => (int) $g->sum('amount'),
        ]);

        return view('utilities.index', compact('bills', 'recap', 'year'));
    }

    public function create()
    {
        return view('utilities.form', ['bill' => new UtilityBill(['period' => now()->subMonth()->format('Y-m'), 'type' => 'listrik'])]);
    }

    public function store(Request $request, InvoiceService $service)
    {
        $bill = UtilityBill::create($this->validated($request));
        $service->syncUtilityCharges($service->invoicePeriodForUtility($bill->period));

        return redirect()->route('utilities.index', ['year' => substr($bill->period, 0, 4)])->with('success', 'Tagihan '.$bill->type_label.' dicatat.');
    }

    public function edit(UtilityBill $utility)
    {
        return view('utilities.form', ['bill' => $utility]);
    }

    public function update(Request $request, UtilityBill $utility, InvoiceService $service)
    {
        $oldPeriod = $utility->period;
        $utility->update($this->validated($request, $utility));
        $service->syncUtilityCharges($service->invoicePeriodForUtility($oldPeriod));
        $service->syncUtilityCharges($service->invoicePeriodForUtility($utility->period));

        return redirect()->route('utilities.index', ['year' => substr($utility->period, 0, 4)])->with('success', 'Tagihan utilitas diperbarui.');
    }

    public function destroy(UtilityBill $utility, InvoiceService $service)
    {
        $period = $utility->period;
        $utility->delete();
        $service->syncUtilityCharges($service->invoicePeriodForUtility($period));

        return back()->with('success', 'Tagihan utilitas dihapus.');
    }

    protected function validated(Request $request, ?UtilityBill $bill = null): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(array_keys(config('kos.utilities.types')))],
            'period' => ['required', 'date_format:Y-m', Rule::unique('utility_bills')->where('type', $request->input('type'))->ignore($bill)],
            'meter_start' => ['nullable', 'numeric', 'min:0'],
            'meter_end' => ['nullable', 'numeric', 'gte:meter_start'],
            'amount' => ['required', 'integer', 'min:0'],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], ['period.unique' => 'Tagihan jenis ini untuk periode tersebut sudah ada.']);
    }
}
