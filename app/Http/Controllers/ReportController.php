<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Queries\InventoryQueries;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function index(Request $request, InventoryQueries $queries)
    {
        [$tab, $filters] = $this->filters($request);
        $query = $this->rows($queries, $tab, $filters);
        [$opening, $closing] = $this->balances($queries, $tab, $filters, $query);

        return view('lajurin.reports', [
            'tab' => $tab,
            'filters' => $filters,
            'rows' => $query?->paginate(20)->withQueryString(),
            'opening' => $opening,
            'closing' => $closing,
            'items' => Item::orderBy('sku')->get(['id', 'sku', 'name']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function csv(Request $request, InventoryQueries $queries)
    {
        [$tab, $filters] = $this->filters($request);
        $query = $this->rows($queries, $tab, $filters);
        abort_if($query === null, 422);

        return response()->streamDownload(function () use ($query, $tab, $queries, $filters): void {
            $stream = fopen('php://output', 'w');

            try {
                if ($tab === 'ledger') {
                    [$opening, $closing] = $this->balances($queries, $tab, $filters, $query);
                    fputcsv($stream, [__('ui.opening'), $opening, __('ui.closing'), $closing], ',', '"', '');
                }

                if ($tab === 'balances') {
                    $headers = ['sku', 'name', 'category', 'stock', 'unit', 'status'];
                } else {
                    $headers = ['time', 'sku', 'type', 'change', 'before', 'after', 'operator', 'counterparty', 'reference', 'reason'];
                }

                fputcsv($stream, array_map(fn (string $key): string => __('ui.'.$key), $headers), ',', '"', '');

                $rows = $tab === 'balances'
                    ? (clone $query)->reorder()->lazyById(300)
                    : (clone $query)->where('id', '<=', (clone $query)->reorder()->max('id') ?? 0)->lazy(300);

                foreach ($rows as $row) {
                    if ($tab === 'balances') {
                        $status = $row->is_active ? $row->stockStatus() : 'archived';
                        $values = [$row->sku, $row->name, $row->category->name, $row->current_stock, $row->unit, __('ui.'.$status)];
                    } else {
                        $values = [
                            $row->posted_at->setTimezone(config('app.inventory_timezone'))->format('Y-m-d H:i:s'),
                            $row->item->sku, __('ui.type_'.$row->type), $row->delta_qty, $row->stock_before, $row->stock_after,
                            $row->user->name, $row->counterparty, $row->reference, $row->reason,
                        ];
                    }

                    fputcsv($stream, array_map($this->spreadsheetValue(...), $values), ',', '"', '');
                }
            } finally {
                fclose($stream);
            }
        }, "lajurin-{$tab}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request): array
    {
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['balances', 'movements', 'ledger'])],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['nullable', Rule::in(['healthy', 'low', 'out', 'archived'])],
            'item' => ['nullable', 'integer', 'exists:items,id'],
            'type' => ['nullable', Rule::in(['in', 'out', 'reversal', 'adjustment'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
        ]);
        $tab = $filters['tab'] ?? 'balances';

        $allowed = match ($tab) {
            'balances' => ['category', 'status'],
            'movements' => ['item', 'type', 'from', 'to'],
            'ledger' => ['item', 'from', 'to'],
        };

        return [$tab, array_intersect_key($filters, array_flip($allowed))];
    }

    private function rows(InventoryQueries $queries, string $tab, array $filters): ?Builder
    {
        if ($tab === 'balances') {
            return $queries->items($filters)->orderBy('sku');
        }

        if ($tab === 'ledger' && empty($filters['item'])) {
            return null;
        }

        return $queries->movements($filters)->orderBy('posted_at')->orderBy('id');
    }

    private function balances(InventoryQueries $queries, string $tab, array $filters, ?Builder $query): array
    {
        if ($tab !== 'ledger' || $query === null) {
            return [null, null];
        }

        $opening = $queries->openingStock((int) $filters['item'], $filters['from'] ?? null);

        return [$opening, $opening + (int) (clone $query)->reorder()->sum('delta_qty')];
    }

    private function spreadsheetValue(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/^(?:[\x00-\x20]*[=+@-]|[\t\r\n])/u', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
