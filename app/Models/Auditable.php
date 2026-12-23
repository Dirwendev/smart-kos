<?php

namespace App\Models;

use Illuminate\Support\Str;

/** Mencatat tambah / ubah / hapus ke tabel audit_logs. Kolom rahasia tidak pernah dicatat nilainya. */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($m) => $m->auditSave('created', $m->getAttributes(), []));
        static::updated(fn ($m) => $m->auditSave('updated', $m->getChanges(), $m->getOriginal()));
        static::deleted(fn ($m) => $m->auditSave('deleted', [], $m->getOriginal()));
    }

    /** Kolom yang tidak dicatat sama sekali (noise) */
    protected function auditIgnored(): array
    {
        return ['created_at', 'updated_at', 'email_verified_at', 'last_seen_at', 'last_status', 'remember_token', 'must_change_password'];
    }

    /** Kolom rahasia: perubahan dicatat tetapi nilainya disamarkan */
    protected function auditMasked(): array
    {
        return ['password', 'stream_url', 'snapshot_url', 'username'];
    }

    protected function auditSave(string $action, array $new, array $old): void
    {
        $changes = [];
        foreach (array_unique([...array_keys($new), ...array_keys($old)]) as $field) {
            if (in_array($field, $this->auditIgnored(), true)) {
                continue;
            }
            $before = $old[$field] ?? null;
            $after = $new[$field] ?? null;
            if ($action === 'updated' && ! array_key_exists($field, $new)) {
                continue;
            }
            $masked = in_array($field, $this->auditMasked(), true);
            $changes[$field] = [
                $masked ? ($before === null ? null : '••••') : self::auditValue($before),
                $masked ? ($after === null ? null : '••••') : self::auditValue($after),
            ];
        }

        if ($action === 'updated' && $changes === []) {
            return;
        }
        AuditLog::recordModel($action, $this, $changes);
    }

    protected static function auditValue(mixed $value): mixed
    {
        return is_string($value) ? Str::limit($value, 150) : $value;
    }
}
