<?php

namespace App\Queries;

use App\Models\Item;
use App\Models\StockMovement;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class InventoryQueries
{
    public function items(array $filters): Builder
    {
        $query = Item::query()->with('category');

        if (! empty($filters['category'])) {
            $query->where('category_id', $filters['category']);
        }

        if (isset($filters['q']) && $filters['q'] !== '') {
            $term = '%'.$filters['q'].'%';
            $query->where(fn (Builder $search) => $search->where('sku', 'like', $term)->orWhere('name', 'like', $term));
        }

        match ($filters['status'] ?? null) {
            'out' => $query->where('is_active', true)->where('current_stock', 0),
            'low' => $query->where('is_active', true)->where('current_stock', '>', 0)->whereColumn('current_stock', '<=', 'minimum_stock'),
            'healthy' => $query->where('is_active', true)->whereColumn('current_stock', '>', 'minimum_stock'),
            'archived' => $query->where('is_active', false),
            default => null,
        };

        return $query;
    }

    public function movements(array $filters): Builder
    {
        $query = StockMovement::query()->with(['item', 'user']);

        if (! empty($filters['item'])) {
            $query->where('item_id', $filters['item']);
        }

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['from'])) {
            $query->where('posted_at', '>=', $this->day($filters['from'])->utc());
        }

        if (! empty($filters['to'])) {
            $query->where('posted_at', '<', $this->day($filters['to'])->addDay()->utc());
        }

        return $query;
    }

    public function dailyStockMovementCounts(CarbonImmutable $today): array
    {
        $firstDay = $today->subDays(6);
        $days = [];
        $expressions = [];
        $boundaries = [];

        for ($offset = 0; $offset < 7; $offset++) {
            $day = $firstDay->addDays($offset);
            $days[] = $day;
            $expressions[] = "COUNT(CASE WHEN posted_at >= ? AND posted_at < ? THEN 1 END) AS day_{$offset}";
            $boundaries[] = $day->utc()->toDateTimeString();
            $boundaries[] = $day->addDay()->utc()->toDateTimeString();
        }

        // Compare UTC timestamps against local-day boundaries in both MySQL and SQLite.
        $totals = StockMovement::query()
            ->select('type')
            ->selectRaw(implode(', ', $expressions), $boundaries)
            ->where('posted_at', '>=', $firstDay->utc())
            ->where('posted_at', '<', $today->addDay()->utc())
            ->whereIn('type', ['in', 'out'])
            ->groupBy('type')
            ->get()
            ->keyBy('type');

        return array_map(function (CarbonImmutable $day, int $offset) use ($totals): array {
            $column = "day_{$offset}";

            return [
                'date' => $day,
                'in' => (int) ($totals->get('in')?->{$column} ?? 0),
                'out' => (int) ($totals->get('out')?->{$column} ?? 0),
            ];
        }, $days, array_keys($days));
    }

    public function openingStock(int $itemId, ?string $from): int
    {
        if ($from === null) {
            return 0;
        }

        return (int) StockMovement::where('item_id', $itemId)->where('posted_at', '<', $this->day($from)->utc())->sum('delta_qty');
    }

    private function day(string $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $date, config('app.inventory_timezone'));
    }
}
