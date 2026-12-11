<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_seeder_creates_a_demo_and_preserves_it_on_rerun(): void
    {
        $this->artisan('db:seed')->assertSuccessful();

        $this->assertDatabaseCount('users', 3);
        foreach (['admin', 'warehouse_staff', 'manager'] as $role) {
            $this->assertDatabaseHas('users', [
                'email' => $role.'@lajurin.example',
                'role' => $role,
                'is_active' => true,
            ]);
        }

        $this->assertDatabaseCount('categories', 3);
        $this->assertDatabaseCount('items', 6);
        $this->assertDatabaseHas('items', ['sku' => 'ATK-001', 'current_stock' => 2]);
        $this->assertDatabaseHas('items', ['sku' => 'ATK-002', 'current_stock' => 0]);
        $this->assertDatabaseHas('items', ['sku' => 'IT-001', 'current_stock' => 18]);
        $movementCount = StockMovement::count();
        $images = Item::pluck('image_path', 'sku');
        $this->assertCount(6, $images->unique());
        foreach ($images as $sku => $path) {
            $this->assertSame('demo/'.$sku, $path);
            $this->assertNotEmpty(config('item-photos.demo')[$path]['url']);
        }

        $admin = User::where('email', 'admin@lajurin.example')->firstOrFail();
        $passwordHash = $admin->password;
        Item::where('sku', 'ATK-001')->update(['image_path' => null]);
        Item::where('sku', 'ATK-002')->update(['image_path' => 'item-photos/custom.png']);
        $this->artisan('db:seed')->assertSuccessful();

        $this->assertDatabaseCount('items', 6);
        $this->assertDatabaseCount('stock_movements', $movementCount);
        $this->assertDatabaseHas('items', ['sku' => 'ATK-001', 'image_path' => 'demo/ATK-001']);
        $this->assertDatabaseHas('items', ['sku' => 'ATK-002', 'image_path' => 'item-photos/custom.png']);
        $this->assertSame($passwordHash, $admin->refresh()->password);
        $item = Item::where('sku', 'ATK-001')->firstOrFail();
        $this->actingAs($admin)->get(route('items.index'))->assertOk()->assertSee($item->photoUrl());
        $this->get(route('dashboard'))->assertOk()->assertSee($item->photoUrl());
        $this->get(route('items.show', $item))->assertOk()->assertSee($item->photoUrl())->assertDontSee('Nitol Paper');
    }

    public function test_generated_password_is_printed_for_new_demo_accounts(): void
    {
        $this->assertSame(0, Artisan::call('db:seed', ['--class' => DemoSeeder::class]));
        $matched = preg_match('/Demo password: ([a-f0-9]{24})/', Artisan::output(), $matches);
        $this->assertSame(1, $matched);
        $admin = User::where('email', 'admin@lajurin.example')->firstOrFail();
        $this->assertTrue(Hash::check($matches[1], $admin->password));
    }
}
