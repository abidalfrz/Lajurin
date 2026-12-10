<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockMovement extends Model
{
    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'item_id', 'user_id', 'type', 'delta_qty', 'stock_before', 'stock_after',
        'posted_at', 'counterparty', 'reason', 'reference', 'request_id', 'reversal_of_id',
    ];

    protected function casts(): array
    {
        return ['posted_at' => 'immutable_datetime', 'delta_qty' => 'integer', 'stock_before' => 'integer', 'stock_after' => 'integer'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function original(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reversal_of_id');
    }
}
