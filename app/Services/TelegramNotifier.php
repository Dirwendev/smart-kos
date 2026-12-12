<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramNotifier
{
    public function enabled(): bool
    {
        return filled(config('kos.telegram.bot_token')) && filled(config('kos.telegram.chat_id'));
    }

    public function send(string $message): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        try {
            $response = Http::timeout(5)->asForm()->post(
                'https://api.telegram.org/bot'.config('kos.telegram.bot_token').'/sendMessage',
                ['chat_id' => config('kos.telegram.chat_id'), 'text' => $message, 'parse_mode' => 'HTML']
            );

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('Gagal kirim notifikasi Telegram: '.$e->getMessage());

            return false;
        }
    }
}
