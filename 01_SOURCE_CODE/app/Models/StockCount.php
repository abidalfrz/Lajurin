<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockCount extends Model
{
    protected $fillable = [
        'item_id', 'user_id', 'snapshot_movement_id', 'system_stock', 'physical_stock',
        'reason', 'approver_id', 'adjustment_id', 'approved_at',
    ];

    protected function casts(): array
    {
        return ['system_stock' => 'integer', 'physical_stock' => 'integer', 'approved_at' => 'immutable_datetime'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function adjustment(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'adjustment_id');
    }
}
