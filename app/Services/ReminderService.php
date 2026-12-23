<?php

namespace App\Services;

use App\Models\Invoice;
use App\Notifications\InvoiceReminderNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class ReminderService
{
    public function __construct(protected TelegramNotifier $telegram) {}

    /** Tagihan belum lunas yang sudah masuk masa pengingat (H-N sampai terlambat), yang paling lambat di atas. */
    public function candidates(): Collection
    {
        return Invoice::with(['tenant.user', 'room'])
            ->outstanding()
            ->whereDate('due_date', '<=', today()->addDays((int) config('kos.reminders.before_days'))->toDateString())
            ->orderBy('due_date')
            ->get();
    }

    /** Apakah tagihan ini sudah waktunya diingatkan lagi (sesuai jeda & batas jumlah)? */
    public function isDue(Invoice $invoice): bool
    {
        if ($invoice->reminder_count >= (int) config('kos.reminders.max_count')) {
            return false;
        }
        if ($invoice->last_reminded_at === null) {
            return true;
        }

        // Hitungan per hari kalender: jeda 3 hari = diingatkan lagi pada hari ke-3
        return $invoice->last_reminded_at->lt(today()->subDays((int) config('kos.reminders.repeat_days') - 1));
    }

    /** Email tujuan: email penghuni, atau email akun login bila ada. */
    public function email(Invoice $invoice): ?string
    {
        $email = $invoice->tenant->email ?: $invoice->tenant->user?->email;

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    /** Selisih hari ke jatuh tempo: negatif = sudah terlambat. */
    public function daysToDue(Invoice $invoice): int
    {
        return (int) today()->diffInDays($invoice->due_date->copy()->startOfDay(), false);
    }

    /** Kalimat pengingat (dipakai email, WhatsApp, dan portal). */
    public function message(Invoice $invoice): string
    {
        $days = $this->daysToDue($invoice);
        $room = $invoice->room->code;
        $period = period_label($invoice->period);
        $amount = rupiah($invoice->balance);
        $when = match (true) {
            $days > 1 => "akan jatuh tempo dalam {$days} hari (".$invoice->due_date->format('d/m/Y').')',
            $days === 1 => 'akan jatuh tempo besok ('.$invoice->due_date->format('d/m/Y').')',
            $days === 0 => 'jatuh tempo hari ini',
            default => 'sudah terlambat '.abs($days).' hari (jatuh tempo '.$invoice->due_date->format('d/m/Y').')',
        };

        return "Tagihan kos ".kos('name')." kamar {$room} periode {$period} sebesar {$amount} {$when}.";
    }

    /** Teks WhatsApp lengkap dengan sapaan. */
    public function whatsappText(Invoice $invoice): string
    {
        return "Halo {$invoice->tenant->name}, ".$this->message($invoice).' Mohon segera dilunasi. Terima kasih 🙏';
    }

    /**
     * Kirim semua pengingat yang sudah waktunya.
     *
     * @return array{emailed:int, no_email:int, total:int}
     */
    public function run(): array
    {
        $due = $this->candidates()->filter(fn (Invoice $i) => $this->isDue($i))->values();
        $emailed = 0;
        $noEmail = 0;

        foreach ($due as $invoice) {
            $to = $this->email($invoice);
            if (! $to) {
                $noEmail++;

                continue; // tidak ditandai: tetap muncul di halaman Pengingat untuk dikirim lewat WhatsApp

            }
            try {
                Notification::route('mail', $to)->notify(new InvoiceReminderNotification($invoice, $this->message($invoice)));
            } catch (\Throwable $e) {
                Log::warning("Pengingat {$invoice->number} gagal dikirim: ".$e->getMessage());

                continue;
            }
            $this->mark($invoice);
            $emailed++;
        }

        if ($due->isNotEmpty()) {
            $this->notifyOwner($due, $emailed, $noEmail);
        }

        return ['emailed' => $emailed, 'no_email' => $noEmail, 'total' => $due->count()];
    }

    /** Catat tanpa memicu jejak audit (ini bukan perubahan data oleh pengguna). */
    public function mark(Invoice $invoice): void
    {
        DB::table('invoices')->where('id', $invoice->id)->update([
            'last_reminded_at' => now(),
            'reminder_count' => DB::raw('reminder_count + 1'),
        ]);
    }

    protected function notifyOwner(Collection $due, int $emailed, int $noEmail): void
    {
        $overdue = $due->filter(fn (Invoice $i) => $this->daysToDue($i) < 0);
        $lines = $due->take(15)->map(fn (Invoice $i) => sprintf(
            '• %s (%s) %s — %s',
            e($i->tenant->name), e($i->room->code), rupiah($i->balance),
            $this->daysToDue($i) < 0 ? 'terlambat '.abs($this->daysToDue($i)).' hari' : 'jatuh tempo '.$i->due_date->format('d/m')
        ))->implode("\n");

        $this->telegram->send(sprintf(
            "🔔 <b>%s</b> — pengingat tagihan\n%d tagihan perlu diingatkan (%d terlambat).\nEmail terkirim: %d · tanpa email: %d (kirim lewat WhatsApp)\n\n%s",
            e(kos('name')), $due->count(), $overdue->count(), $emailed, $noEmail, $lines
        ));
    }
}
