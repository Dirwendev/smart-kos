<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Tenant extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'name', 'nik', 'phone', 'email', 'occupation', 'address',
        'emergency_contact_name', 'emergency_contact_phone', 'vehicle_plate', 'notes',
    ];

    /** Sembunyikan pendaftar yang emailnya belum diverifikasi dari daftar pengelola. */
    public function scopeListed(Builder $query): Builder
    {
        if (! User::verificationRequired()) {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q->whereNull('user_id')
            ->orWhereHas('user', fn (Builder $u) => $u->whereNotNull('email_verified_at')));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }

    public function activeLease(): HasOne
    {
        return $this->hasOne(Lease::class)->where('status', 'active')->latestOfMany('start_date');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** Nomor WA format internasional (62xxx) untuk link wa.me */
    public function getWhatsappNumberAttribute(): ?string
    {
        if (! $this->phone) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $this->phone);

        return str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;
    }
}
