<?php

namespace App\Services;

use App\Models\Camera;
use App\Models\SecurityEvent;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CctvService
{
    public function __construct(protected TelegramNotifier $telegram) {}

    /**
     * Ambil gambar snapshot dari kamera (dipanggil server, bukan browser),
     * sehingga IP lokal & kredensial kamera tidak pernah terlihat di HTML.
     * Mencoba Basic Auth, lalu Digest Auth (umum di Hikvision/Dahua).
     */
    public function fetchSnapshot(Camera $camera): ?Response
    {
        $url = $camera->snapshot_url ?: ($camera->stream_type === 'snapshot' ? $camera->stream_url : null);
        if (! $url) {
            return null;
        }

        $timeout = (int) config('kos.cctv.timeout', 5);

        $verify = ! $this->maySkipTlsVerification($camera, $url);

        try {
            $request = Http::timeout($timeout)->withOptions(['verify' => $verify]);
            if (filled($camera->username)) {
                $response = $request->withBasicAuth($camera->username, (string) $camera->password)->get($url);
                if ($response->status() === 401) {
                    $response = Http::timeout($timeout)->withOptions(['verify' => $verify])
                        ->withDigestAuth($camera->username, (string) $camera->password)->get($url);
                }
            } else {
                $response = $request->get($url);
            }

            return $response->successful() ? $response : null;
        } catch (\Throwable $e) {
            Log::info("Snapshot kamera {$camera->code} gagal: ".$e->getMessage());

            return null;
        }
    }

    /**
     * Sertifikat HTTPS dilewati HANYA bila pemilik mengizinkannya untuk kamera ini
     * DAN alamatnya jaringan lokal (IP privat / .local / localhost). Kamera di internet
     * publik selalu diverifikasi, supaya kredensial kamera tidak bisa disadap.
     */
    public function maySkipTlsVerification(Camera $camera, string $url): bool
    {
        if (! $camera->insecure_tls) {
            return false;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '') {
            return false;
        }
        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.lan')) {
            return true;
        }

        return filter_var($host, FILTER_VALIDATE_IP) !== false
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    /** Catat kejadian keamanan & kirim notifikasi bila perlu. */
    public function recordEvent(array $data): SecurityEvent
    {
        $event = SecurityEvent::create([
            'camera_id' => $data['camera_id'] ?? null,
            'type' => $data['type'],
            'message' => $data['message'] ?? null,
            'occurred_at' => $data['occurred_at'] ?? now(),
            'snapshot_path' => $data['snapshot_path'] ?? null,
            'payload' => $data['payload'] ?? null,
            'source' => $data['source'] ?? 'webhook',
        ]);

        if (in_array($event->type, config('kos.telegram.notify_events', []), true)) {
            $camera = $event->camera?->name ?? 'Tanpa kamera';
            $this->telegram->send(sprintf(
                "🚨 <b>%s</b>\n%s\nKamera: %s\nWaktu: %s",
                e(kos('name')), e($event->type_label.($event->message ? ' – '.$event->message : '')),
                e($camera), $event->occurred_at->format('d/m/Y H:i:s')
            ));
        }

        return $event;
    }

    /** Cek kamera aktif; catat event saat status berubah online/offline. */
    public function healthCheck(): array
    {
        $result = [];
        foreach (Camera::where('is_active', true)->get() as $camera) {
            if (! $camera->snapshot_url && $camera->stream_type !== 'snapshot') {
                continue;
            }
            $online = $this->fetchSnapshot($camera) !== null;
            $status = $online ? 'online' : 'offline';

            if ($camera->last_status !== null && $camera->last_status !== $status) {
                $this->recordEvent([
                    'camera_id' => $camera->id,
                    'type' => $status,
                    'message' => "Kamera {$camera->name} {$status}",
                    'source' => 'system',
                ]);
            }

            $camera->forceFill([
                'last_status' => $status,
                'last_seen_at' => $online ? now() : $camera->last_seen_at,
            ])->save();
            $result[$camera->code] = $status;
        }

        return $result;
    }
}
