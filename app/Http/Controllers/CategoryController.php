<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index()
    {
        return view('lajurin.categories', ['categories' => Category::withCount('items')->orderBy('name')->paginate(20)]);
    }

    public function store(Request $request)
    {
        $input = $request->validate(['name' => ['required', 'string', 'max:120', 'unique:categories,name']]);
        Category::create($input);

        return redirect()->route('categories.index')->with('status', __('ui.saved'));
    }

    public function update(Request $request, Category $category)
    {
        $bag = 'category-'.$category->id;
        $input = $request->validateWithBag($bag, [
            'name' => ['required', 'string', 'max:120', Rule::unique('categories')->ignore($category)],
            'is_active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($category, $input, $bag): void {
            $locked = Category::query()->lockForUpdate()->findOrFail($category->id);

            if (! $input['is_active'] && $locked->items()->where('is_active', true)->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['is_active' => __('ui.category_active_items')])->errorBag($bag);
            }

            $locked->update($input);
        }, 3);

        return redirect()->route('categories.index')->with('status', __('ui.saved'));
    }

    public function destroy(Category $category)
    {
        DB::transaction(function () use ($category): void {
            $locked = Category::query()->lockForUpdate()->findOrFail($category->id);

            if ($locked->items()->exists()) {
                throw ValidationException::withMessages(['category' => __('ui.category_has_items')])->errorBag('category-'.$locked->id);
            }

            $locked->delete();
        }, 3);

        return redirect()->route('categories.index')->with('status', __('ui.saved'));
    }
}
