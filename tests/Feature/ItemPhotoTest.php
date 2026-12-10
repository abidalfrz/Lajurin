<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ItemPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_replace_and_delete_an_item_photo(): void
    {
        $disk = Storage::fake('local');
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'test-password', 'role' => 'admin']);
        $manager = User::create(['name' => 'Manager', 'email' => 'manager@example.test', 'password' => 'test-password', 'role' => 'manager']);
        $category = Category::create(['name' => 'Supplies']);
        $input = [
            'sku' => 'BOX-001',
            'name' => 'Shipping Box',
            'category_id' => $category->id,
            'unit' => 'pcs',
            'minimum_stock' => 1,
            'is_active' => 1,
        ];

        $this->actingAs($admin)->post(route('items.store'), $input + ['photo' => $this->png()])->assertRedirect(route('items.index'));
        $item = Item::where('sku', 'BOX-001')->firstOrFail();
        $originalPath = $item->image_path;
        $disk->assertExists($originalPath);
        $this->get(route('items.show', $item))->assertOk()->assertSee($item->photoUrl());

        $this->actingAs($manager)->get($item->photoUrl())->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->put(route('items.update', $item), $input + ['photo' => $this->png()])->assertForbidden();
        $this->post(route('logout'))->assertRedirect();
        $this->get($item->photoUrl())->assertRedirect(route('login'));

        $this->actingAs($admin)->put(route('items.update', $item), $input + ['photo' => UploadedFile::fake()->create('invalid.txt')])
            ->assertSessionHasErrors('photo');
        $this->put(route('items.update', $item), $input)->assertRedirect(route('items.show', $item));
        $this->assertSame($originalPath, $item->refresh()->image_path);

        $inactiveCategory = Category::create(['name' => 'Inactive', 'is_active' => false]);
        $this->put(route('items.update', $item), array_replace($input, [
            'category_id' => $inactiveCategory->id,
            'photo' => $this->png(),
        ]))->assertSessionHasErrors('category_id');
        $this->assertSame([$originalPath], $disk->allFiles('item-photos'));

        $this->put(route('items.update', $item), $input + ['photo' => $this->png()])->assertRedirect(route('items.show', $item));
        $replacementPath = $item->refresh()->image_path;
        $disk->assertMissing($originalPath);
        $disk->assertExists($replacementPath);

        $this->delete(route('items.destroy', $item))->assertRedirect(route('items.index'));
        $disk->assertMissing($replacementPath);
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'photo.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+kvxkAAAAASUVORK5CYII='),
        );
    }
}
