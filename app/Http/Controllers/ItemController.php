<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Queries\InventoryQueries;
use App\Services\StockMovementService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ItemController extends Controller
{
    public function index(Request $request, InventoryQueries $queries)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['healthy', 'low', 'out', 'archived'])],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        return view('lajurin.items', [
            'items' => $queries->items($filters)->orderBy('sku')->paginate(20)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function show(Item $item)
    {
        return view('lajurin.item', [
            'item' => $item->load('category')->loadCount('counts'),
            'movements' => $item->movements()->with(['item', 'user'])->latest('posted_at')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function create()
    {
        return $this->form(new Item);
    }

    public function photo(Item $item)
    {
        $path = $item->uploadedPhotoPath();
        $disk = Storage::disk('local');

        abort_unless($path !== null && $disk->exists($path), 404);

        return $disk->response($path, null, ['Cache-Control' => 'private, no-cache', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function edit(Item $item)
    {
        return $this->form($item);
    }

    public function store(Request $request)
    {
        $this->save($request, new Item);

        return redirect()->route('items.index')->with('status', __('ui.saved'));
    }

    public function update(Request $request, Item $item)
    {
        $this->save($request, $item);

        return redirect()->route('items.show', $item)->with('status', __('ui.saved'));
    }

    public function destroy(Item $item)
    {
        $photo = DB::transaction(function () use ($item): ?string {
            $locked = Item::query()->lockForUpdate()->findOrFail($item->id);

            if ($locked->current_stock !== 0 || $locked->movements()->exists() || $locked->counts()->exists()) {
                throw ValidationException::withMessages(['item' => __('ui.cannot_delete_item')]);
            }

            $locked->delete();

            return $locked->uploadedPhotoPath();
        }, 3);

        if ($photo !== null) {
            Storage::disk('local')->delete($photo);
        }

        return redirect()->route('items.index')->with('status', __('ui.saved'));
    }

    private function form(Item $item)
    {
        return view('lajurin.item-form', ['item' => $item, 'categories' => Category::orderBy('name')->get()]);
    }

    private function save(Request $request, Item $item): void
    {
        if (is_string($request->input('sku'))) {
            $request->merge(['sku' => strtoupper($request->input('sku'))]);
        }

        $input = $request->validate([
            'sku' => ['required', 'string', 'max:64', Rule::unique('items')->ignore($item)],
            'name' => ['required', 'string', 'max:160'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'unit' => ['required', 'string', 'max:32'],
            'minimum_stock' => ['required', 'integer', 'min:0', 'max:'.StockMovementService::MAX_QUANTITY],
            'is_active' => ['required', 'boolean'],
            'current_stock' => ['prohibited'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        unset($input['photo']);
        $upload = $request->file('photo');
        $newPhoto = null;

        if ($upload !== null) {
            $newPhoto = $upload->store('item-photos', 'local');

            if ($newPhoto === false) {
                throw ValidationException::withMessages(['photo' => __('validation.uploaded', ['attribute' => __('ui.item_photo')])]);
            }
        }

        $saved = false;

        try {
            $previousPhoto = DB::transaction(function () use ($item, $input, $newPhoto): ?string {
                $category = Category::query()->lockForUpdate()->findOrFail($input['category_id']);
                $locked = $item->exists ? Item::query()->lockForUpdate()->findOrFail($item->id) : $item;

                if ($input['is_active'] && ! $category->is_active) {
                    throw ValidationException::withMessages(['category_id' => __('ui.inactive_category')]);
                }

                if (! $input['is_active'] && $locked->current_stock > 0) {
                    throw ValidationException::withMessages(['is_active' => __('ui.cannot_archive')]);
                }

                if ($locked->exists && $locked->unit !== $input['unit'] && $locked->movements()->exists()) {
                    throw ValidationException::withMessages(['unit' => __('ui.unit_locked')]);
                }

                $previousPhoto = $newPhoto === null ? null : $locked->uploadedPhotoPath();
                $locked->fill($input);

                if ($newPhoto !== null) {
                    $locked->image_path = $newPhoto;
                }

                $locked->save();

                return $previousPhoto;
            }, 3);
            $saved = true;
        } catch (UniqueConstraintViolationException $exception) {
            if (Item::where('sku', $input['sku'])->when($item->exists, fn ($query) => $query->whereKeyNot($item->id))->exists()) {
                throw ValidationException::withMessages(['sku' => __('validation.unique', ['attribute' => __('ui.sku')])]);
            }

            throw $exception;
        } finally {
            if (! $saved && $newPhoto !== null) {
                Storage::disk('local')->delete($newPhoto);
            }
        }

        if ($previousPhoto !== null) {
            Storage::disk('local')->delete($previousPhoto);
        }
    }
}
