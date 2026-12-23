<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->input('period');
        $invoices = Invoice::with(['tenant', 'room'])
            ->when($period, fn ($q) => $q->where('period', $period))
            ->when($request->status === 'overdue', fn ($q) => $q->outstanding()->whereDate('due_date', '<', now()->toDateString()))
            ->when($request->status && $request->status !== 'overdue', fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('period')->orderBy('room_id')
            ->paginate(20)->withQueryString();

        $periods = Invoice::select('period')->distinct()->orderByDesc('period')->pluck('period');

        return view('invoices.index', compact('invoices', 'periods', 'period'));
    }

    public function generate(Request $request, InvoiceService $service)
    {
        $data = $request->validate(['period' => ['required', 'date_format:Y-m']]);
        $result = $service->generateForPeriod($data['period']);

        return redirect()->route('invoices.index', ['period' => $data['period']])->with('success', sprintf(
            'Tagihan %s: %d dibuat, %d sudah ada sebelumnya.',
            period_label($data['period']), $result['created'], $result['skipped']
        ));
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['tenant', 'room', 'lease', 'payments.receiver']);

        return view('invoices.show', compact('invoice'));
    }

    public function print(Invoice $invoice)
    {
        $invoice->load(['tenant', 'room', 'payments']);

        return view('invoices.print', compact('invoice'));
    }

    public function update(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'rent_amount' => ['required', 'integer', 'min:0'],
            'utility_amount' => ['required', 'integer', 'min:0'],
            'late_fee' => ['required', 'integer', 'min:0'],
            'other_amount' => ['required', 'integer', 'min:0'],
            'other_description' => ['nullable', 'string', 'max:255'],
            'discount' => ['required', 'integer', 'min:0'],
            'due_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        if ($invoice->status === 'void') {
            return back()->with('error', 'Tagihan yang sudah dibatalkan tidak dapat diubah.');
        }

        $invoice->fill($data)->recalculate();
        // Total baru tidak boleh lebih kecil dari yang sudah dibayar (akan jadi kelebihan bayar)
        if ($invoice->total < $invoice->paid_amount) {
            return back()->withInput()->with('error', sprintf(
                'Total tagihan (%s) tidak boleh lebih kecil dari yang sudah dibayar (%s). Ubah atau hapus pembayarannya terlebih dahulu.',
                rupiah($invoice->total), rupiah($invoice->paid_amount)
            ));
        }
        $invoice->save();

        return back()->with('success', 'Tagihan diperbarui.');
    }

    public function void(Invoice $invoice)
    {
        if ($invoice->payments()->exists()) {
            return back()->with('error', 'Tagihan yang sudah memiliki pembayaran tidak dapat dibatalkan. Hapus pembayaran terlebih dahulu.');
        }
        $invoice->update(['status' => 'void']);

        return back()->with('success', 'Tagihan dibatalkan.');
    }

    public function destroy(Invoice $invoice)
    {
        if ($invoice->payments()->exists()) {
            return back()->with('error', 'Tagihan memiliki pembayaran sehingga tidak dapat dihapus.');
        }
        $invoice->delete();

        return redirect()->route('invoices.index')->with('success', 'Tagihan dihapus.');
    }
}
