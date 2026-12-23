<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Camera extends Model
{
    use Auditable, HasFactory;

    public const STREAM_TYPES = [
        'snapshot' => 'Snapshot JPEG (via proxy server)',
        'mjpeg' => 'MJPEG stream',
        'hls' => 'HLS (.m3u8) – go2rtc / MediaMTX / NVR',
        'iframe' => 'Halaman web (iframe) – NVR / go2rtc',
    ];

    protected $fillable = [
        'code', 'name', 'location', 'stream_type', 'stream_url', 'snapshot_url',
        'username', 'password', 'is_active', 'insecure_tls', 'sort_order', 'last_seen_at', 'last_status',
    ];

    // Kredensial & URL kamera tidak pernah dikirim ke browser
    protected $hidden = ['stream_url', 'snapshot_url', 'username', 'password'];

    protected function casts(): array
    {
        return [
            'stream_url' => 'encrypted',
            'snapshot_url' => 'encrypted',
            'username' => 'encrypted',
            'password' => 'encrypted',
            'is_active' => 'boolean',
            'insecure_tls' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(SecurityEvent::class);
    }

    public function hasSnapshot(): bool
    {
        return filled($this->snapshot_url);
    }
}
