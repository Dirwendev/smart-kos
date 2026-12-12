<?php

namespace App\Http\Controllers;

use App\Models\Camera;
use App\Models\SecurityEvent;
use App\Services\CctvService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CctvController extends Controller
{
    /** Halaman monitor live semua kamera. */
    public function index()
    {
        $cameras = Camera::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        return view('cctv.index', [
            'cameras' => $cameras,
            'events' => SecurityEvent::with('camera')->latest('occurred_at')->limit(10)->get(),
            'unack' => SecurityEvent::unacknowledged()->count(),
        ]);
    }

    /**
     * Proxy snapshot: server mengambil gambar dari kamera lalu meneruskannya
     * ke browser. URL & kredensial kamera tetap tersembunyi.
     */
    public function snapshot(Camera $camera, CctvService $cctv)
    {
        abort_unless($camera->is_active, 404);
        $response = $cctv->fetchSnapshot($camera);

        if (! $response) {
            return response($this->offlineSvg($camera->name), 200, [
                'Content-Type' => 'image/svg+xml',
                'Cache-Control' => 'no-store',
            ]);
        }

        return response($response->body(), 200, [
            'Content-Type' => $response->header('Content-Type') ?: 'image/jpeg',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** Sumber stream untuk tipe hls/mjpeg/iframe (hanya untuk user login). */
    public function stream(Camera $camera)
    {
        abort_unless($camera->is_active && in_array($camera->stream_type, ['hls', 'mjpeg', 'iframe']) && $camera->stream_url, 404);

        return redirect()->away($camera->stream_url);
    }

    public function events(Request $request)
    {
        $events = SecurityEvent::with(['camera', 'acknowledger'])
            ->when($request->camera_id, fn ($q, $id) => $q->where('camera_id', $id))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->status === 'baru', fn ($q) => $q->unacknowledged())
            ->latest('occurred_at')->paginate(25)->withQueryString();

        return view('cctv.events', ['events' => $events, 'cameras' => Camera::orderBy('name')->get()]);
    }

    public function storeEvent(Request $request, CctvService $cctv)
    {
        $data = $request->validate([
            'camera_id' => ['nullable', Rule::exists('cameras', 'id')],
            'type' => ['required', Rule::in(array_keys(config('kos.cctv.event_types')))],
            'message' => ['required', 'string', 'max:255'],
            'occurred_at' => ['nullable', 'date'],
        ]);
        $cctv->recordEvent([...$data, 'source' => 'manual', 'occurred_at' => $data['occurred_at'] ?? now()]);

        return back()->with('success', 'Kejadian dicatat.');
    }

    public function acknowledge(Request $request, SecurityEvent $event)
    {
        $event->update(['acknowledged_at' => now(), 'acknowledged_by' => $request->user()->id]);

        return back()->with('success', 'Kejadian ditandai sudah ditinjau.');
    }

    public function acknowledgeAll(Request $request)
    {
        SecurityEvent::unacknowledged()->update(['acknowledged_at' => now(), 'acknowledged_by' => $request->user()->id]);

        return back()->with('success', 'Semua kejadian ditandai sudah ditinjau.');
    }

    /** Gambar snapshot yang dikirim NVR lewat webhook (disimpan di storage lokal). */
    public function eventSnapshot(SecurityEvent $event)
    {
        abort_unless($event->snapshot_path && Storage::disk('local')->exists($event->snapshot_path), 404);

        return Storage::disk('local')->response($event->snapshot_path);
    }

    protected function offlineSvg(string $name): string
    {
        $name = e($name);
        $time = now()->format('d/m/Y H:i:s');

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 360"><rect width="640" height="360" fill="#111827"/>
<text x="320" y="165" fill="#f87171" font-family="sans-serif" font-size="26" text-anchor="middle">Kamera tidak terhubung</text>
<text x="320" y="200" fill="#9ca3af" font-family="sans-serif" font-size="16" text-anchor="middle">{$name} · {$time}</text></svg>
SVG;
    }
}
