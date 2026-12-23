<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lease extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['room_id', 'tenant_id', 'start_date', 'end_date', 'monthly_rent', 'deposit', 'deposit_returned', 'status', 'notes'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'monthly_rent' => 'integer',
            'deposit' => 'integer',
            'deposit_returned' => 'boolean',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * Sewa yang berjalan (minimal sebagian) di dalam periode YYYY-MM.
     * Untuk sewa aktif, end_date hanya rencana; sewa berhenti ditagih setelah check-out.
     */
    public function scopeOccupyingPeriod(Builder $query, string $period): Builder
    {
        $start = Carbon::createFromFormat('Y-m-d', $period.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return $query->whereDate('start_date', '<=', $end)
            // Sewa aktif tetap ditagih walau tanggal berakhir (rencana) sudah lewat
            ->where(fn (Builder $q) => $q->where('status', 'active')
                ->orWhereNull('end_date')
                ->orWhereDate('end_date', '>=', $start));
    }
}
