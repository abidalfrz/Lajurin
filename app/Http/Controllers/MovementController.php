<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockMovement;
use App\Services\StockMovementService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MovementController extends Controller
{
    public function index()
    {
        $movements = StockMovement::with(['item', 'user'])->latest('posted_at')->orderByDesc('id')->paginate(20);

        return view('lajurin.movements', ['movements' => $movements, 'items' => Item::with('category')->where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request, StockMovementService $service)
    {
        $input = $request->validate([
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'type' => ['required', Rule::in(['in', 'out'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.StockMovementService::MAX_QUANTITY],
            'counterparty' => ['required', 'string', 'max:160'],
            'reason' => ['nullable', 'string', 'max:500'],
            'reference' => ['nullable', 'string', 'max:120'],
            'request_id' => ['required', 'uuid'],
        ]);
        $input['request_id'] = strtolower($input['request_id']);
        $movement = $service->post($request->user(), Item::findOrFail($input['item_id']), $input);

        return redirect()->route('movements.show', $movement)->with('status', __('ui.saved'));
    }

    public function show(StockMovement $movement)
    {
        return view('lajurin.movement', ['movement' => $movement->load(['item', 'user', 'original', 'reversal'])]);
    }

    public function reverse(Request $request, StockMovement $movement, StockMovementService $service)
    {
        $input = $request->validate(['reason' => ['required', 'string', 'max:500'], 'request_id' => ['required', 'uuid']]);
        $input['request_id'] = strtolower($input['request_id']);
        $reversal = $service->reverse($request->user(), $movement, $input);

        return redirect()->route('movements.show', $reversal)->with('status', __('ui.saved'));
    }
}
