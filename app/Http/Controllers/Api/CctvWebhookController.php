<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Camera;
use App\Services\CctvService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Webhook untuk NVR / Frigate / Home Assistant / skrip kamera.
 *
 * POST /api/cctv/events
 * Header : X-Kos-Token: <CCTV_WEBHOOK_TOKEN>
 * Body   : { "camera": "pintu-depan", "type": "motion", "message": "...",
 *            "occurred_at": "2026-12-12T10:00:00+07:00",
 *            "snapshot_base64": "<jpeg base64, opsional>" }
 */
class CctvWebhookController extends Controller
{
    public function store(Request $request, CctvService $cctv)
    {
        $expected = (string) config('kos.cctv.webhook_token');
        $given = (string) ($request->header('X-Kos-Token') ?? $request->bearerToken() ?? '');

        if ($expected === '' || ! hash_equals($expected, $given)) {
            return response()->json(['message' => 'Token tidak valid'], 401);
        }

        $data = $request->validate([
            'camera' => ['nullable', 'string', 'max:40'],
            'type' => ['required', 'string', Rule::in(array_keys(config('kos.cctv.event_types')))],
            'message' => ['nullable', 'string', 'max:255'],
            'occurred_at' => ['nullable', 'date'],
            'snapshot_base64' => ['nullable', 'string', 'max:4000000'],
        ]);

        $camera = isset($data['camera']) ? Camera::where('code', $data['camera'])->first() : null;

        $path = null;
        if (! empty($data['snapshot_base64'])) {
            $binary = base64_decode(preg_replace('#^data:image/\w+;base64,#', '', $data['snapshot_base64']), true);
            if ($binary !== false && @getimagesizefromstring($binary)) {
                $path = 'cctv/'.now()->format('Y/m/d').'/'.Str::uuid().'.jpg';
                Storage::disk('local')->put($path, $binary);
            }
        }

        $event = $cctv->recordEvent([
            'camera_id' => $camera?->id,
            'type' => $data['type'],
            'message' => $data['message'] ?? null,
            'occurred_at' => $data['occurred_at'] ?? now(),
            'snapshot_path' => $path,
            'payload' => $request->except(['snapshot_base64']),
            'source' => 'webhook',
        ]);

        return response()->json(['id' => $event->id, 'camera_matched' => (bool) $camera], 201);
    }
}
