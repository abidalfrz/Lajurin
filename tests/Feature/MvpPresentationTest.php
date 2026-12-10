<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MvpPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_item_and_period_stock_cards_show_the_movement_reference(): void
    {
        [$admin, $item] = $this->inventory();

        $this->actingAs($admin)->post('/movements', [
            'item_id' => $item->id,
            'type' => 'in',
            'quantity' => 10,
            'counterparty' => 'Supplier',
            'reference' => 'PO-AUDIT-018',
            'request_id' => (string) Str::uuid(),
        ])->assertRedirect();

        $this->get(route('items.show', $item))->assertOk()->assertSee('Reference')->assertSee('PO-AUDIT-018');
        $this->get(route('reports.index', ['tab' => 'ledger', 'item' => $item->id]))
            ->assertOk()->assertSee('PO-AUDIT-018');
    }

    public function test_insufficient_stock_error_is_linked_to_quantity_and_preserves_input(): void
    {
        [$admin, $item] = $this->inventory();

        $response = $this->actingAs($admin)->from(route('movements.index'))
            ->followingRedirects()->post('/movements', [
                'item_id' => $item->id,
                'type' => 'out',
                'quantity' => 4,
                'counterparty' => 'Office',
                'request_id' => (string) Str::uuid(),
            ])->assertOk();

        $html = new DOMDocument;
        $html->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($html);
        $quantity = $xpath->query('//input[@name="quantity"]')->item(0);
        $this->assertSame('4', $quantity->getAttribute('value'));
        $this->assertSame('true', $quantity->getAttribute('aria-invalid'));
        $errorId = $quantity->getAttribute('aria-describedby');
        $error = $xpath->query("//*[@id='{$errorId}']")->item(0);
        $this->assertStringContainsString('Available: 0', $error->textContent);
    }

    public function test_category_edit_error_is_shown_only_inside_the_affected_row(): void
    {
        [$admin, $item] = $this->inventory();
        $otherCategory = Category::create(['name' => 'Second category']);
        $category = $item->category;

        $response = $this->actingAs($admin)->from(route('categories.index'))
            ->followingRedirects()->put(route('categories.update', $category), [
                'name' => 'Changed name',
                'is_active' => '0',
            ])->assertOk();

        $html = new DOMDocument;
        $html->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($html);
        $this->assertSame(1, $xpath->query("//details[@open]//select[@id='category-{$category->id}-status'][@aria-invalid='true']")->length);
        $this->assertSame(0, $xpath->query("//select[@id='category-{$otherCategory->id}-status'][@aria-invalid='true']")->length);
        $this->assertSame(1, $xpath->query("//input[@id='category-{$category->id}-name'][@value='Changed name']")->length);
    }

    private function inventory(): array
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'test-password', 'role' => 'admin']);
        $category = Category::create(['name' => 'Supplies']);
        $item = Item::create(['sku' => 'TEST-01', 'name' => 'Test item', 'category_id' => $category->id, 'unit' => 'pcs']);

        return [$admin, $item];
    }
}
