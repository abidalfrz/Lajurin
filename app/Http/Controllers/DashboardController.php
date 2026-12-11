<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Queries\InventoryQueries;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(InventoryQueries $queries): View
    {
        $today = CarbonImmutable::today(config('app.inventory_timezone'));
        $counts = [
            'active_skus' => Item::where('is_active', true)->count(),
            'out' => $queries->items(['status' => 'out'])->count(),
            'low' => $queries->items(['status' => 'low'])->count(),
            'today' => $queries->movements(['from' => $today->toDateString(), 'to' => $today->toDateString()])->count(),
        ];

        return view('lajurin.dashboard', [
            'today' => $today,
            'counts' => $counts,
            'stockHealth' => [
                'healthy' => max(0, $counts['active_skus'] - $counts['out'] - $counts['low']),
                'low' => $counts['low'],
                'out' => $counts['out'],
            ],
            'movementTrend' => $queries->dailyStockMovementCounts($today),
            'attentionItems' => Item::query()
                ->where('is_active', true)
                ->whereColumn('current_stock', '<=', 'minimum_stock')
                ->orderBy('current_stock')
                ->orderBy('sku')
                ->limit(4)
                ->get(),
            'movements' => $queries->movements([])->latest('posted_at')->orderByDesc('id')->limit(8)->get(),
        ]);
    }
}
