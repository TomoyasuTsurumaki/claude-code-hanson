<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentLoan extends Model
{
    protected $fillable = [
        'equipment_id',
        'borrower_name',
        'loan_date',
        'due_date',
        'returned_at',
    ];

    protected $casts = [
        'loan_date' => 'date',
        'due_date' => 'date',
        'returned_at' => 'datetime',
    ];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function isOverdue(): bool
    {
        return is_null($this->returned_at) && $this->due_date->isPast();
    }
}
