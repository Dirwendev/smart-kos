<?php

namespace App\Http\Controllers;

use App\Services\ProfitService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ProfitService $profit)
    {
        [$from, $to] = $this->range($request);
        $summary = $profit->summary($from, $to);

        // Data grafik komposisi pengeluaran (label => nominal)
        $pie = [];
        foreach ($summary['utility_by_type'] as $type => $amount) {
            $pie[config("kos.utilities.types.$type.label")] = $amount;
        }
        foreach ($summary['expense_by_category'] as $cat => $amount) {
            $pie[config("kos.expense_categories.$cat", $cat)] = $amount;
        }

        return view('reports.index', [
            'pie' => $pie,
            'from' => $from,
            'to' => $to,
            'summary' => $summary,
            'monthly' => $profit->monthly($this->months($from, $to), $to),
            'occupancy' => $profit->occupancy(),
            'outstanding' => $profit->outstanding(),
        ]);
    }

    public function export(Request $request, ProfitService $profit): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $rows = $profit->monthly($this->months($from, $to), $to);
        $summary = $profit->summary($from, $to);
        $filename = 'laporan-laba-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($rows, $summary) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar terbaca benar di Excel
            fputcsv($out, ['Laporan Laba Rugi', kos('name')], ';');
            fputcsv($out, ['Periode', $summary['from']->format('d/m/Y').' - '.$summary['to']->format('d/m/Y')], ';');
            fputcsv($out, [], ';');
            fputcsv($out, ['Bulan', 'Tagihan Diterbitkan', 'Pemasukan', 'Listrik & Air', 'Operasional', 'Total Pengeluaran', 'Laba Bersih'], ';');
            foreach ($rows as $r) {
                fputcsv($out, [$r['label'], $r['billed'], $r['income'], $r['utility'], $r['operational'], $r['expense'], $r['profit']], ';');
            }
            fputcsv($out, [], ';');
            fputcsv($out, ['Rincian Pemasukan'], ';');
            fputcsv($out, ['Sewa kamar', $summary['income']['rent']], ';');
            fputcsv($out, ['Penggantian listrik & air', $summary['income']['utility']], ';');
            fputcsv($out, ['Denda keterlambatan', $summary['income']['late_fee']], ';');
            fputcsv($out, ['Lain-lain', $summary['income']['other']], ';');
            fputcsv($out, ['Rincian Pengeluaran'], ';');
            foreach ($summary['utility_by_type'] as $type => $amount) {
                fputcsv($out, [config("kos.utilities.types.$type.label"), $amount], ';');
            }
            foreach ($summary['expense_by_category'] as $cat => $amount) {
                fputcsv($out, [config("kos.expense_categories.$cat", $cat), $amount], ';');
            }
            fputcsv($out, ['TOTAL PEMASUKAN', $summary['income_total']], ';');
            fputcsv($out, ['TOTAL PENGELUARAN', $summary['expense_total']], ';');
            fputcsv($out, ['LABA BERSIH', $summary['profit']], ';');
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function months($from, $to): int
    {
        return max(1, min(60, ($to->year - $from->year) * 12 + $to->month - $from->month + 1));
    }

    protected function range(Request $request): array
    {
        $from = ($request->date('from') ?? now()->startOfYear())->startOfDay();
        $to = ($request->date('to') ?? now()->endOfMonth())->endOfDay();
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }
}
