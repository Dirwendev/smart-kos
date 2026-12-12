<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
            'paid_at' => ['required', 'date'],
            'amount' => ['required', 'integer', 'min:1', 'max:'.max(1, $invoice->balance)],
            'method' => ['required', Rule::in(array_keys(config('kos.payment_methods')))],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], ['amount.max' => 'Nominal melebihi sisa tagihan ('.rupiah($invoice->balance).').']);

        DB::transaction(function () use ($invoice, $data, $request) {
            $invoice->payments()->create([...$data, 'received_by' => $request->user()->id]);
            $invoice->recalculate()->save();
        });

        return back()->with('success', 'Pembayaran '.rupiah($data['amount']).' dicatat.');
    }

    public function destroy(Payment $payment)
    {
        $invoice = $payment->invoice;
        DB::transaction(function () use ($payment, $invoice) {
            $payment->delete();
            $invoice->recalculate()->save();
        });

        return back()->with('success', 'Pembayaran dihapus.');
    }
}
