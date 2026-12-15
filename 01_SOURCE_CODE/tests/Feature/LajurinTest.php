<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\StockCount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class LajurinTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_uses_english_by_default_and_accepts_indonesian(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
        $this->post('/locale', ['locale' => 'jp'])->assertSessionHasErrors('locale');
        $this->post('/locale', ['locale' => 'id'])->assertCookie('lajurin_locale');
        $this->withCookie('lajurin_locale', 'id')->get('/login')->assertSee('Masuk');
    }

    public function test_stock_movements_are_atomic_authorized_and_idempotent(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'test-password', 'role' => 'admin']);
        $manager = User::create(['name' => 'Manager', 'email' => 'manager@example.test', 'password' => 'test-password', 'role' => 'manager']);
        $category = Category::create(['name' => 'Office']);
        $item = Item::create(['sku' => 'ATK-001', 'name' => 'Paper', 'unit' => 'pack', 'minimum_stock' => 5, 'category_id' => $category->id]);

        $receipt = ['item_id' => $item->id, 'type' => 'in', 'quantity' => 20, 'counterparty' => 'Supplier', 'request_id' => (string) Str::uuid()];
        $issue = ['item_id' => $item->id, 'type' => 'out', 'quantity' => 18, 'counterparty' => 'Office', 'request_id' => (string) Str::uuid()];

        $this->actingAs($manager)->post('/movements', $receipt)->assertForbidden();
        $this->actingAs($admin)->post('/movements', $receipt)->assertRedirect();
        $this->post('/movements', $issue)->assertRedirect();
        $this->post('/movements', $issue)->assertRedirect();
        $this->post('/movements', array_replace($issue, ['quantity' => 3, 'request_id' => (string) Str::uuid()]))->assertSessionHasErrors('quantity');
        $this->assertSame(2, $item->refresh()->current_stock);
        $this->assertDatabaseCount('stock_movements', 2);

        $original = $item->movements()->where('type', 'out')->firstOrFail();
        $this->post("/movements/{$original->id}/reverse", ['reason' => 'Correction', 'request_id' => (string) Str::uuid()])->assertRedirect();
        $this->assertSame(20, $item->refresh()->current_stock);
        $this->assertDatabaseCount('stock_movements', 3);
    }

    public function test_catalog_rules_and_pages(): void
    {
        $admin = $this->account('admin');
        $staff = $this->account('warehouse_staff');

        $this->actingAs($staff)->post('/categories', ['name' => 'Office'])->assertForbidden();
        $this->actingAs($admin)->post('/categories', ['name' => 'Office'])->assertRedirect('/categories');
        $category = Category::firstOrFail();
        $input = ['sku' => 'ATK-001', 'name' => 'Paper', 'unit' => 'pack', 'minimum_stock' => 5, 'category_id' => $category->id, 'is_active' => true];
        $this->post('/items', $input + ['current_stock' => 10])->assertSessionHasErrors('current_stock');
        $this->post('/items', $input)->assertRedirect('/items');
        $this->post('/items', $input)->assertSessionHasErrors('sku');
        $this->put("/categories/{$category->id}", ['name' => 'Office', 'is_active' => false])->assertSessionHasErrorsIn('category-'.$category->id, 'is_active');
        $this->put("/users/{$admin->id}", ['role' => 'manager', 'is_active' => true])->assertSessionHasErrorsIn('user-'.$admin->id, 'role');

        $item = Item::firstOrFail();
        foreach (['/', '/items?status=out', "/items/{$item->id}", "/items/{$item->id}/edit", '/categories', '/users', '/movements', '/counts', '/reports'] as $page) {
            $this->get($page)->assertOk();
        }

        $staff->update(['is_active' => false]);
        $this->actingAs($staff)->get('/items')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_report_filters_balance_and_localized_csv_are_consistent(): void
    {
        $admin = $this->account('admin');
        $staff = $this->account('warehouse_staff');
        $category = Category::create(['name' => 'Office']);
        $item = Item::create(['sku' => 'ATK-001', 'name' => 'Paper', 'unit' => 'pack', 'category_id' => $category->id]);
        $this->actingAs($admin);

        $this->travelTo(Carbon::parse('2026-12-09 16:59:59', 'UTC'));
        $this->post('/movements', ['item_id' => $item->id, 'type' => 'in', 'quantity' => 20, 'counterparty' => 'Supplier', 'request_id' => (string) Str::uuid()]);
        $this->travelTo(Carbon::parse('2026-12-09 17:00:00', 'UTC'));
        $this->post('/movements', ['item_id' => $item->id, 'type' => 'out', 'quantity' => 3, 'counterparty' => '=1+1', 'request_id' => (string) Str::uuid()]);
        $this->travelBack();

        $filters = "tab=ledger&item={$item->id}&from=2026-12-10&to=2026-12-10";
        $this->get('/reports?'.$filters)->assertOk()->assertViewHas('opening', 20)->assertViewHas('closing', 17);
        $csv = $this->withCookie('lajurin_locale', 'id')->get('/reports/csv?'.$filters)->assertOk()->streamedContent();
        $this->assertStringContainsString('Saldo Awal', $csv);
        $this->assertStringContainsString(",'=1+1,", $csv);
        $this->assertStringNotContainsString('Supplier', $csv);
        $this->actingAs($staff)->get('/reports/csv?'.$filters)->assertForbidden();
    }

    public function test_stock_count_rejects_an_old_snapshot_and_approves_once(): void
    {
        $admin = $this->account('admin');
        $category = Category::create(['name' => 'Office']);
        $item = Item::create(['sku' => 'ATK-001', 'name' => 'Paper', 'unit' => 'pack', 'category_id' => $category->id]);
        $this->actingAs($admin)->post('/counts', ['item_id' => $item->id, 'physical_stock' => 12, 'reason' => 'Manual count'])->assertRedirect();
        $oldCount = StockCount::firstOrFail();

        $this->post('/movements', ['item_id' => $item->id, 'type' => 'in', 'quantity' => 20, 'counterparty' => 'Supplier', 'request_id' => (string) Str::uuid()]);
        $this->post("/counts/{$oldCount->id}/approve")->assertSessionHasErrorsIn('stock-count-'.$oldCount->id, 'item_id');

        $this->post('/counts', ['item_id' => $item->id, 'physical_stock' => 17, 'reason' => 'Manual count'])->assertRedirect();
        $count = StockCount::latest('id')->firstOrFail();
        $this->post("/counts/{$count->id}/approve")->assertRedirect();
        $this->post("/counts/{$count->id}/approve")->assertRedirect();
        $this->assertSame(17, $item->refresh()->current_stock);
        $this->assertDatabaseHas('stock_movements', ['type' => 'adjustment', 'delta_qty' => -3]);
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_failure_during_balance_write_rolls_back_the_ledger(): void
    {
        $admin = $this->account('admin');
        $category = Category::create(['name' => 'Office']);
        $item = Item::create(['sku' => 'ATK-001', 'name' => 'Paper', 'unit' => 'pack', 'category_id' => $category->id]);
        DB::unprepared("CREATE TRIGGER reject_balance BEFORE UPDATE OF current_stock ON items BEGIN SELECT RAISE(ABORT, 'test balance failure'); END");

        $this->actingAs($admin)->post('/movements', [
            'item_id' => $item->id,
            'type' => 'in',
            'quantity' => 20,
            'counterparty' => 'Supplier',
            'request_id' => (string) Str::uuid(),
        ])->assertServerError();

        $this->assertSame(0, $item->refresh()->current_stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    private function account(string $role): User
    {
        return User::create(['name' => $role, 'email' => $role.'@example.test', 'password' => 'test-password', 'role' => $role]);
    }
}
