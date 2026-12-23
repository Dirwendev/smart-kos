<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['date', 'category', 'description', 'amount', 'room_id', 'created_by'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'integer',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function getCategoryLabelAttribute(): string
    {
        return config("kos.expense_categories.{$this->category}", $this->category);
    }
}
