<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockCount;
use App\Services\StockMovementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockCountController extends Controller
{
    public function index()
    {
        return view('lajurin.counts', [
            'items' => Item::where('is_active', true)->orderBy('sku')->get(),
            'counts' => StockCount::with(['item', 'user', 'adjustment'])->latest('id')->paginate(20),
        ]);
    }

    public function store(Request $request)
    {
        $input = $request->validate([
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'physical_stock' => ['required', 'integer', 'min:0', 'max:'.StockMovementService::MAX_QUANTITY],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($input, $request): void {
            $item = Item::query()->lockForUpdate()->findOrFail($input['item_id']);

            if (! $item->is_active) {
                throw ValidationException::withMessages(['item_id' => __('ui.archived_item')]);
            }

            StockCount::create($input + [
                'user_id' => $request->user()->id,
                'system_stock' => $item->current_stock,
                'snapshot_movement_id' => $item->movements()->max('id'),
            ]);
        }, 3);

        return redirect()->route('counts.index')->with('status', __('ui.saved'));
    }

    public function approve(Request $request, StockCount $count, StockMovementService $service)
    {
        DB::transaction(function () use ($count, $request, $service): void {
            $item = Item::query()->lockForUpdate()->findOrFail($count->item_id);
            $locked = StockCount::query()->lockForUpdate()->findOrFail($count->id);

            if ($locked->approved_at) {
                return;
            }

            if (! $item->is_active || $locked->snapshot_movement_id !== $item->movements()->max('id')) {
                throw ValidationException::withMessages(['item_id' => __('ui.count_stale')])->errorBag('stock-count-'.$locked->id);
            }

            $difference = $locked->physical_stock - $locked->system_stock;
            $adjustment = null;

            if ($difference !== 0) {
                $adjustment = $service->adjust($request->user(), $item, $difference, (string) Str::uuid(), $locked->reason);
            }

            $locked->update([
                'adjustment_id' => $adjustment?->id,
                'approver_id' => $request->user()->id,
                'approved_at' => now('UTC'),
            ]);
        }, 3);

        return redirect()->route('counts.index')->with('status', __('ui.saved'));
    }
}
