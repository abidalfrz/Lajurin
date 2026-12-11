@extends('lajurin.layout')
@section('title', __($item->exists ? 'ui.edit' : 'ui.add_item'))

@section('content')
    <h1>{{ __($item->exists ? 'ui.edit' : 'ui.add_item') }}</h1>
    <form method="post" action="{{ $item->exists ? route('items.update', $item) : route('items.store') }}" enctype="multipart/form-data" class="panel form-stack narrow">
        @csrf
        @if ($item->exists) @method('PUT') @endif
        <x-lajurin-field name="sku" :label="__('ui.sku')" :value="old('sku', $item->sku)" maxlength="64" required />
        <x-lajurin-field name="name" :label="__('ui.name')" :value="old('name', $item->name)" maxlength="160" required />
        <div class="item-photo-field">
            @if ($item->photoUrl())
                <x-lajurin-item-photo :item="$item" :alt="__('ui.current_item_photo')" class="item-photo-preview" />
            @endif
            <x-lajurin-field name="photo" :label="__('ui.item_photo')" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-hint" />
            <small id="photo-hint" class="muted">{{ __('ui.item_photo_hint') }}</small>
        </div>
        <x-lajurin-field name="category_id" :label="__('ui.category')" as="select" required>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id', $item->category_id) === (string) $category->id)>{{ $category->name }}{{ $category->is_active ? '' : ' · '.__('ui.inactive') }}</option>
                @endforeach
        </x-lajurin-field>
        <x-lajurin-field name="unit" :label="__('ui.unit')" maxlength="32" :value="old('unit', $item->unit)" required />
        <x-lajurin-field name="minimum_stock" :label="__('ui.minimum_stock')" type="number" min="0" :value="old('minimum_stock', $item->minimum_stock ?? 0)" required />
        <x-lajurin-field name="is_active" :label="__('ui.status')" as="select">
                <option value="1" @selected((string) old('is_active', (int) ($item->is_active ?? true)) === '1')>{{ __('ui.active') }}</option>
                <option value="0" @selected((string) old('is_active', (int) ($item->is_active ?? true)) === '0')>{{ __('ui.archived') }}</option>
        </x-lajurin-field>
        <x-lajurin-action-error name="current_stock" />
        <button type="submit">{{ __('ui.save') }}</button>
    </form>
@endsection
