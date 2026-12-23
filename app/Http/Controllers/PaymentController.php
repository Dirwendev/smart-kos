<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->date('from') ?? now()->startOfMonth();
        $to = $request->date('to') ?? now()->endOfMonth();

        $payments = Payment::with(['invoice.tenant', 'invoice.room', 'receiver'])
            ->whereBetween('paid_at', [$from->toDateString(), $to->toDateString()])
            ->latest('paid_at')->latest('id')->paginate(25)->withQueryString();
        $total = (int) Payment::whereBetween('paid_at', [$from->toDateString(), $to->toDateString()])->sum('amount');

        return view('payments.index', compact('payments', 'from', 'to', 'total'));
    }

    public function store(Request $request, Invoice $invoice)
    {
        abort_if($invoice->status === 'void', 422, 'Tagihan dibatalkan.');

        $data = $request->validate([
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', Rule::in(array_keys(config('kos.payment_methods')))],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], ['paid_at.before_or_equal' => 'Tanggal pembayaran tidak boleh di masa depan.']);

        // Sisa tagihan dihitung ulang dari data pembayaran di dalam transaksi yang mengunci tagihan,
        // sehingga dua pembayaran yang masuk bersamaan tidak bisa sama-sama lolos dan melebihi total.
        DB::transaction(function () use ($invoice, $data, $request) {
            $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->status === 'void', 422, 'Tagihan dibatalkan.');

            $balance = max(0, $locked->total - (int) $locked->payments()->sum('amount'));
            if ($data['amount'] > $balance) {
                throw ValidationException::withMessages(['amount' => 'Nominal melebihi sisa tagihan ('.rupiah($balance).').']);
            }

            $locked->payments()->create([...$data, 'received_by' => $request->user()->id]);
            $locked->recalculate()->save();
        });

        return back()->with('success', 'Pembayaran '.rupiah($data['amount']).' dicatat.');
    }

    public function destroy(Payment $payment)
    {
        DB::transaction(function () use ($payment) {
            $invoice = Invoice::whereKey($payment->invoice_id)->lockForUpdate()->firstOrFail();
            $payment->delete();
            $invoice->recalculate()->save();
        });

        return back()->with('success', 'Pembayaran dihapus.');
    }
}
