@extends('lajurin.layout')
@section('title', __('ui.items'))

@section('content')
    <div class="heading catalog-heading">
        <div><h1>{{ __('ui.items') }}</h1><p class="muted">{{ __('ui.items_description') }}</p></div>
        @can('manage')<a class="button" href="{{ route('items.create') }}"><x-lajurin-icon name="plus" />{{ __('ui.add_item') }}</a>@endcan
    </div>
    <section class="panel catalog-panel">
        <form method="get" class="filters catalog-filters">
            <x-lajurin-field name="q" :label="__('ui.search')" type="search" :value="old('q', request('q'))" maxlength="120" />
            @include('lajurin.item-filters')
            <button type="submit">{{ __('ui.filter') }}</button>
            <a class="button secondary" href="{{ route('items.index') }}">{{ __('ui.reset') }}</a>
        </form>
        <p class="catalog-count">{{ __('ui.listed_items', ['count' => Number::format($items->total(), locale: app()->getLocale())]) }}</p>
        @include('lajurin.item-table')
    </section>
@endsection
