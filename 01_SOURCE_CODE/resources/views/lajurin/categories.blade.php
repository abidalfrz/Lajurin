@extends('lajurin.layout')
@section('title', __('ui.categories'))

@section('content')
    <h1>{{ __('ui.categories') }}</h1>
    @can('manage')
        <section class="panel">
            <form action="{{ route('categories.store') }}" method="post" class="filters">
                @csrf
                <x-lajurin-field name="name" id="category-create-name" :label="__('ui.name')" :value="old('name')" required maxlength="120" />
                <button type="submit">{{ __('ui.add_category') }}</button>
            </form>
        </section>
    @endcan
    <section class="panel">
        <ul class="record-list">
            @forelse ($categories as $category)
                <li>
                    <div><strong>{{ $category->name }}</strong> <span class="badge">{{ __($category->is_active ? 'ui.active' : 'ui.inactive') }}</span><small class="cell-detail">{{ __('ui.item_count') }} · {{ $category->items_count }}</small></div>
                    @can('manage')
                        @php
                            $bag = 'category-'.$category->id;
                            $hasErrors = $errors->getBag($bag)->any();
                            $active = $hasErrors ? old('is_active', $category->is_active) : $category->is_active;
                        @endphp
                        <details @if ($hasErrors) open @endif>
                            <summary>{{ __('ui.edit') }}</summary>
                            <form action="{{ route('categories.update', $category) }}" method="post" class="filters">
                                @csrf @method('PUT')
                                <x-lajurin-field name="name" id="{{ $bag }}-name" :bag="$bag" :label="__('ui.name')" :value="$hasErrors ? old('name', $category->name) : $category->name" maxlength="120" required />
                                <x-lajurin-field name="is_active" id="{{ $bag }}-status" :bag="$bag" :label="__('ui.status')" as="select">
                                    <option value="1" @selected((bool) $active)>{{ __('ui.active') }}</option>
                                    <option value="0" @selected(! (bool) $active)>{{ __('ui.inactive') }}</option>
                                </x-lajurin-field>
                                <button type="submit">{{ __('ui.save') }}</button>
                            </form>
                            @if ($category->items_count === 0)
                                <form action="{{ route('categories.destroy', $category) }}" method="post" data-confirm="{{ __('ui.confirm_delete') }}">
                                    @csrf @method('DELETE')
                                    <button class="danger" type="submit">{{ __('ui.delete') }}</button>
                                </form>
                            @endif
                            <x-lajurin-action-error name="category" :bag="$bag" />
                        </details>
                    @endcan
                </li>
            @empty
                <li>{{ __('ui.empty') }}</li>
            @endforelse
        </ul>
        {{ $categories->links('lajurin.pagination') }}
    </section>
@endsection
