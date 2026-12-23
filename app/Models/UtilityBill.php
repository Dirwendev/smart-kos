<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Tagihan listrik/air untuk seluruh bangunan (bukan per kamar). */
class UtilityBill extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['type', 'period', 'meter_start', 'meter_end', 'amount', 'paid_at', 'notes'];

    protected function casts(): array
    {
        return [
            'meter_start' => 'float',
            'meter_end' => 'float',
            'amount' => 'integer',
            'paid_at' => 'date',
        ];
    }

    public function getUsageAttribute(): ?float
    {
        if ($this->meter_start === null || $this->meter_end === null) {
            return null;
        }

        return max(0, $this->meter_end - $this->meter_start);
    }

    public function getTypeLabelAttribute(): string
    {
        return config("kos.utilities.types.{$this->type}.label", $this->type);
    }

    public function getUnitAttribute(): string
    {
        return config("kos.utilities.types.{$this->type}.unit", '');
    }
}
