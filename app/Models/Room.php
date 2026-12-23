<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Room extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['code', 'name', 'floor', 'size', 'monthly_rent', 'facilities', 'under_maintenance', 'notes'];

    protected function casts(): array
    {
        return [
            'monthly_rent' => 'integer',
            'under_maintenance' => 'boolean',
        ];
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

    public function getStatusAttribute(): string
    {
        if ($this->under_maintenance) {
            return 'perbaikan';
        }

        return $this->activeLease ? 'terisi' : 'tersedia';
    }

    public function getStatusLabelAttribute(): string
    {
        return ['perbaikan' => 'Perbaikan', 'terisi' => 'Terisi', 'tersedia' => 'Tersedia'][$this->status];
    }
}
