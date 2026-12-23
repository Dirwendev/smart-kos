<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoiceReminderNotification extends Notification
{
    public function __construct(public Invoice $invoice, public string $text) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $invoice = $this->invoice;

        return (new MailMessage)
            ->subject('Pengingat tagihan kos '.period_label($invoice->period).' · '.kos('name'))
            ->greeting('Halo '.$invoice->tenant->name.',')
            ->line($this->text)
            ->line('Nomor tagihan: '.$invoice->number)
            ->line('Sisa tagihan: '.rupiah($invoice->balance))
            ->line('Jatuh tempo: '.$invoice->due_date->format('d/m/Y'))
            ->line('Jika Anda sudah membayar, abaikan pesan ini. Terima kasih.');
    }
}
