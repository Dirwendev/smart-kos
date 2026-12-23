<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use Auditable, HasFactory;

    public const STATUSES = [
        'unpaid' => 'Belum Bayar',
        'partial' => 'Dibayar Sebagian',
        'paid' => 'Lunas',
        'void' => 'Dibatalkan',
    ];

    protected $fillable = [
        'number', 'lease_id', 'room_id', 'tenant_id', 'period', 'due_date',
        'rent_amount', 'utility_amount', 'late_fee', 'other_amount', 'other_description',
        'discount', 'total', 'paid_amount', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'rent_amount' => 'integer',
            'utility_amount' => 'integer',
            'late_fee' => 'integer',
            'other_amount' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
            'paid_amount' => 'integer',
            'last_reminded_at' => 'datetime',
            'reminder_count' => 'integer',
        ];
    }

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->whereIn('status', ['unpaid', 'partial']);
    }

    public function getBalanceAttribute(): int
    {
        return max(0, $this->total - $this->paid_amount);
    }

    public function getIsOverdueAttribute(): bool
    {
        return in_array($this->status, ['unpaid', 'partial']) && $this->due_date->isPast() && ! $this->due_date->isToday();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Hitung ulang total & status dari komponen dan pembayaran. */
    public function recalculate(): self
    {
        $this->total = max(0, $this->rent_amount + $this->utility_amount + $this->late_fee + $this->other_amount - $this->discount);
        $this->paid_amount = (int) $this->payments()->sum('amount');

        if ($this->status !== 'void') {
            $this->status = match (true) {
                $this->paid_amount >= $this->total && $this->total > 0 => 'paid',
                $this->paid_amount > 0 => 'partial',
                default => 'unpaid',
            };
        }

        return $this;
    }
}
