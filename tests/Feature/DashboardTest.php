<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Services\StockMovementService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_metrics_and_trend_use_real_data_and_warehouse_dates(): void
    {
        config(['app.inventory_timezone' => 'Asia/Jakarta']);
        $staff = User::create([
            'name' => 'Warehouse Staff',
            'email' => 'staff@example.test',
            'password' => 'test-password',
            'role' => 'warehouse_staff',
        ]);
        $category = Category::create(['name' => 'Office supplies']);
        $item = Item::create(['sku' => 'SKU-01', 'name' => 'Paper', 'minimum_stock' => 3, 'unit' => 'pack', 'category_id' => $category->id]);
        Item::create(['sku' => 'SKU-02', 'name' => 'Pens', 'minimum_stock' => 3, 'unit' => 'box', 'category_id' => $category->id]);
        Item::create(['sku' => 'SKU-03', 'name' => 'Tape', 'minimum_stock' => 3, 'unit' => 'roll', 'category_id' => $category->id, 'is_active' => false]);

        $movements = app(StockMovementService::class);
        $this->travelTo(CarbonImmutable::parse('2026-12-09 16:59:59', 'UTC'));
        $movements->post($staff, $item, ['type' => 'in', 'quantity' => 7, 'counterparty' => 'Supplier', 'request_id' => (string) Str::uuid()]);
        $this->travelTo(CarbonImmutable::parse('2026-12-09 17:00:00', 'UTC'));
        $movements->post($staff, $item, ['type' => 'out', 'quantity' => 4, 'counterparty' => 'Office', 'request_id' => (string) Str::uuid()]);

        $response = $this->actingAs($staff)->get('/')
            ->assertOk()
            ->assertViewHas('counts', ['active_skus' => 2, 'out' => 1, 'low' => 1, 'today' => 1])
            ->assertViewHas('stockHealth', ['healthy' => 0, 'low' => 1, 'out' => 1])
            ->assertSee('Movement activity')
            ->assertSee('Stock health');

        $trend = $response->viewData('movementTrend');
        $this->assertCount(7, $trend);
        $this->assertSame('2026-12-04', $trend[0]['date']->toDateString());
        $this->assertSame([1, 0], [$trend[5]['in'], $trend[5]['out']]);
        $this->assertSame([0, 1], [$trend[6]['in'], $trend[6]['out']]);
        $this->assertSame(['SKU-02', 'SKU-01'], $response->viewData('attentionItems')->pluck('sku')->all());
    }
}
