<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->date('from') ?? now()->startOfMonth();
        $to = $request->date('to') ?? now()->endOfMonth();

        $query = Expense::with('room')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->when($request->category, fn ($q, $c) => $q->where('category', $c));

        $total = (int) (clone $query)->sum('amount');
        $expenses = $query->latest('date')->latest('id')->paginate(25)->withQueryString();

        return view('expenses.index', compact('expenses', 'from', 'to', 'total'));
    }

    public function create()
    {
        return view('expenses.form', ['expense' => new Expense(['date' => now()]), 'rooms' => Room::orderBy('code')->get()]);
    }

    public function store(Request $request)
    {
        Expense::create([...$this->validated($request), 'created_by' => $request->user()->id]);

        return redirect()->route('expenses.index')->with('success', 'Pengeluaran dicatat.');
    }

    public function edit(Expense $expense)
    {
        return view('expenses.form', ['expense' => $expense, 'rooms' => Room::orderBy('code')->get()]);
    }

    public function update(Request $request, Expense $expense)
    {
        $expense->update($this->validated($request));

        return redirect()->route('expenses.index')->with('success', 'Pengeluaran diperbarui.');
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();

        return back()->with('success', 'Pengeluaran dihapus.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date'],
            'category' => ['required', Rule::in(array_keys(config('kos.expense_categories')))],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1'],
            'room_id' => ['nullable', Rule::exists('rooms', 'id')],
        ]);
    }
}
