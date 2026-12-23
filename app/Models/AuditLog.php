<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** Catatan siapa mengubah apa. Hanya bisa ditambah dan dibaca, tidak ada fitur ubah/hapus. */
class AuditLog extends Model
{
    public $timestamps = false;

    public const ACTIONS = [
        'created' => 'Ditambah',
        'updated' => 'Diubah',
        'deleted' => 'Dihapus',
        'backup' => 'Backup',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'changes' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Catat perubahan model oleh pengguna yang sedang login (perintah terjadwal tidak dicatat). */
    public static function recordModel(string $action, Model $model, array $changes): void
    {
        if (! Auth::check()) {
            return;
        }
        [$type, $label] = self::describe($model);
        self::write($action, $type, $model->getKey(), $label, $changes);
    }

    public static function write(string $action, string $type, ?int $id, string $description, ?array $changes = null): void
    {
        $user = Auth::user();
        self::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'action' => $action,
            'subject_type' => $type,
            'subject_id' => $id,
            'description' => Str::limit($description, 250, ''),
            'changes' => $changes ?: null, // cast 'array' meng-encode ke JSON
            'ip_address' => request()?->ip(),
        ]);
    }

    /** @return array{0: string, 1: string} [jenis, keterangan] */
    public static function describe(Model $m): array
    {
        return match (true) {
            $m instanceof Payment => ['Pembayaran', 'Pembayaran '.rupiah($m->amount).' untuk tagihan #'.$m->invoice_id],
            $m instanceof Invoice => ['Tagihan', 'Tagihan '.$m->number],
            $m instanceof Expense => ['Pengeluaran', $m->description.' ('.rupiah($m->amount).')'],
            $m instanceof UtilityBill => ['Listrik & Air', $m->type_label.' '.period_label($m->period)],
            $m instanceof Lease => ['Sewa', 'Sewa kamar '.($m->room?->code ?? '#'.$m->room_id).' penghuni '.($m->tenant?->name ?? '#'.$m->tenant_id)],
            $m instanceof Room => ['Kamar', $m->code.' '.$m->name],
            $m instanceof Tenant => ['Penghuni', $m->name],
            $m instanceof User => ['Pengguna', $m->email],
            $m instanceof Camera => ['Kamera', $m->name],
            default => [class_basename($m), '#'.$m->getKey()],
        };
    }
}
