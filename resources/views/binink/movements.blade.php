@extends('binink.layout')
@section('title', __('ui.movements'))

@section('content')
    <h1>{{ __('ui.movements') }}</h1>
    <section class="panel">
        <h2>{{ __('ui.record') }}</h2>
        <form method="post" action="{{ route('movements.store') }}" class="form-stack narrow" data-movement-form>
            @csrf
            <input type="hidden" name="request_id" value="{{ old('request_id', (string) Str::uuid()) }}">
            <x-binink-field name="item_id" :label="__('ui.item')" as="select" required>
                    <option value="">{{ __('ui.choose_item') }}</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" data-stock="{{ Number::format($item->current_stock, locale: app()->getLocale()) }} {{ $item->unit }}" @selected((string) old('item_id', request('item')) === (string) $item->id)>{{ $item->sku }} · {{ $item->name }}</option>
                    @endforeach
            </x-binink-field>
            <p class="muted" aria-live="polite">{{ __('ui.available') }} <strong data-stock-display>—</strong></p>
            <x-binink-field name="type" :label="__('ui.type')" as="select">
                    <option value="in" @selected(old('type') === 'in')>{{ __('ui.type_in') }}</option>
                    <option value="out" @selected(old('type') === 'out')>{{ __('ui.type_out') }}</option>
            </x-binink-field>
            <x-binink-field name="quantity" :label="__('ui.quantity')" type="number" min="1" max="2147483647" :value="old('quantity')" required />
            <x-binink-field name="counterparty" :label="__('ui.counterparty')" maxlength="160" :value="old('counterparty')" required />
            <x-binink-field name="reference" :label="__('ui.reference')" maxlength="120" :value="old('reference')" />
            <x-binink-field name="reason" :label="__('ui.reason')" maxlength="500" :value="old('reason')" :placeholder="__('ui.opening_reason')" />
            <x-binink-action-error name="request_id" />
            <button type="submit">{{ __('ui.record') }}</button>
        </form>
    </section>
    <section class="panel">
        <h2>{{ __('ui.recent') }}</h2>
        @include('binink.movement-table')
    </section>
@endsection
