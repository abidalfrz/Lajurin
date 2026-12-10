<?php

namespace App\Services;

use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockMovementService
{
    public const MAX_QUANTITY = 2_147_483_647;

    public function post(User $actor, Item $item, array $input): StockMovement
    {
        $delta = (int) $input['quantity'];

        if ($input['type'] === 'out') {
            $delta = -$delta;
        }

        return $this->record($item, [
            'item_id' => $item->id,
            'user_id' => $actor->id,
            'type' => $input['type'],
            'delta_qty' => $delta,
            'counterparty' => $input['counterparty'],
            'reason' => $input['reason'] ?? null,
            'reference' => $input['reference'] ?? null,
            'reversal_of_id' => null,
            'request_id' => $input['request_id'],
        ]);
    }

    public function reverse(User $actor, StockMovement $original, array $input): StockMovement
    {
        return $this->record($original->item, [
            'item_id' => $original->item_id,
            'user_id' => $actor->id,
            'type' => 'reversal',
            'delta_qty' => -$original->delta_qty,
            'counterparty' => null,
            'reason' => $input['reason'],
            'reference' => null,
            'reversal_of_id' => $original->id,
            'request_id' => $input['request_id'],
        ], $original);
    }

    public function adjust(User $actor, Item $item, int $delta, string $requestId, string $reason): StockMovement
    {
        return $this->record($item, [
            'item_id' => $item->id,
            'user_id' => $actor->id,
            'type' => 'adjustment',
            'delta_qty' => $delta,
            'counterparty' => null,
            'reason' => $reason,
            'reference' => null,
            'reversal_of_id' => null,
            'request_id' => $requestId,
        ]);
    }

    private function record(Item $item, array $payload, ?StockMovement $original = null): StockMovement
    {
        try {
            return DB::transaction(function () use ($item, $payload, $original): StockMovement {
                $lockedItem = Item::query()->lockForUpdate()->findOrFail($item->id);
                $previous = StockMovement::where('request_id', $payload['request_id'])->first();

                if ($previous) {
                    return $this->matchPrevious($previous, $payload);
                }

                if ($original && (! in_array($original->type, ['in', 'out'], true) || $original->reversal()->exists())) {
                    throw ValidationException::withMessages(['reason' => __('ui.cannot_reverse')]);
                }

                $balance = $lockedItem->current_stock + $payload['delta_qty'];

                if (! $lockedItem->is_active && (! $original || $balance > 0)) {
                    throw ValidationException::withMessages(['item_id' => __('ui.archived_item')]);
                }

                if ($balance < 0) {
                    throw ValidationException::withMessages(['quantity' => __('ui.insufficient', ['stock' => $lockedItem->current_stock])]);
                }

                if ($balance > self::MAX_QUANTITY) {
                    throw ValidationException::withMessages(['quantity' => __('ui.stock_limit')]);
                }

                $last = $lockedItem->movements()->orderByDesc('posted_at')->orderByDesc('id')->first();
                $postedAt = now('UTC');

                // Preserve ledger order if the server clock moves backward.
                if ($last && $last->posted_at->greaterThan($postedAt)) {
                    $postedAt = $last->posted_at;
                }

                $movement = StockMovement::create($payload + [
                    'stock_before' => $lockedItem->current_stock,
                    'stock_after' => $balance,
                    'posted_at' => $postedAt,
                ]);
                $lockedItem->current_stock = $balance;
                $lockedItem->save();

                return $movement;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            // Cross-item requests do not share an item lock. Resolve their UUID after rollback.
            $previous = StockMovement::where('request_id', $payload['request_id'])->first();

            if ($previous) {
                return $this->matchPrevious($previous, $payload);
            }

            if ($original && $original->reversal()->exists()) {
                throw ValidationException::withMessages(['reason' => __('ui.cannot_reverse')]);
            }

            throw $exception;
        }
    }

    private function matchPrevious(StockMovement $previous, array $payload): StockMovement
    {
        foreach ($payload as $field => $value) {
            if ($previous->{$field} !== $value) {
                throw ValidationException::withMessages(['request_id' => __('ui.request_conflict')]);
            }
        }

        return $previous;
    }
}
