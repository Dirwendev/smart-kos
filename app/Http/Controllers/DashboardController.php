<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Room;
use App\Models\SecurityEvent;
use App\Services\ProfitService;

class DashboardController extends Controller
{
    public function __invoke(ProfitService $profit)
    {
        $period = now()->format('Y-m');

        return view('dashboard', [
            'period' => $period,
            'month' => $profit->forMonth($period),
            'year' => $profit->summary(now()->startOfYear(), now()->endOfMonth()),
            'occupancy' => $profit->occupancy(),
            'outstanding' => $profit->outstanding(),
            'chart' => $profit->monthly(12),
            'rooms' => Room::with('activeLease.tenant')->orderBy('code')->get(),
            'overdueInvoices' => Invoice::with(['tenant', 'room'])->outstanding()
                ->whereDate('due_date', '<', now()->toDateString())->orderBy('due_date')->limit(5)->get(),
            'endingLeases' => Lease::with(['tenant', 'room'])->active()->whereNotNull('end_date')
                ->whereDate('end_date', '<=', now()->addDays(30))->orderBy('end_date')->get(),
            'events' => SecurityEvent::with('camera')->latest('occurred_at')->limit(6)->get(),
            'unackEvents' => SecurityEvent::unacknowledged()->count(),
        ]);
    }
}
