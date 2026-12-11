@extends('lajurin.layout')
@section('title', __('ui.movement'))

@section('content')
    <div class="heading">
        <div><p class="muted">{{ __('ui.type_'.$movement->type) }}</p><h1>{{ __('ui.movement') }} #{{ $movement->id }}</h1></div>
        <a class="button secondary" href="{{ route('items.show', $movement->item) }}">{{ __('ui.ledger') }}</a>
    </div>
    <section class="panel">
        @include('lajurin.movement-table', ['movements' => [$movement]])
        <dl class="details">
            <div><dt>{{ __('ui.counterparty') }}</dt><dd>{{ $movement->counterparty ?? '—' }}</dd></div>
            <div><dt>{{ __('ui.reference') }}</dt><dd>{{ $movement->reference ?? '—' }}</dd></div>
            <div><dt>{{ __('ui.reason') }}</dt><dd>{{ $movement->reason ?? '—' }}</dd></div>
            @if ($movement->original)
                <div><dt>{{ __('ui.original') }}</dt><dd><a href="{{ route('movements.show', $movement->original) }}">#{{ $movement->original->id }}</a></dd></div>
            @endif
            @if ($movement->reversal)
                <div><dt>{{ __('ui.reversed_by') }}</dt><dd><a href="{{ route('movements.show', $movement->reversal) }}">#{{ $movement->reversal->id }}</a></dd></div>
            @endif
        </dl>
    </section>
    @can('manage')
        @if (in_array($movement->type, ['in', 'out'], true) && ! $movement->reversal)
            <section class="panel">
                <h2>{{ __('ui.reverse') }}</h2>
                <form method="post" action="{{ route('movements.reverse', $movement) }}" class="form-stack narrow" data-confirm="{{ __('ui.reverse') }} #{{ $movement->id }}?">
                    @csrf
                    <input type="hidden" name="request_id" value="{{ old('request_id', (string) Str::uuid()) }}">
                    <x-lajurin-field name="reason" :label="__('ui.reason')" as="textarea" maxlength="500" :value="old('reason')" required />
                    @foreach (['request_id', 'quantity', 'item_id'] as $errorKey)
                        <x-lajurin-action-error :name="$errorKey" />
                    @endforeach
                    <button class="danger" type="submit">{{ __('ui.reverse') }}</button>
                </form>
            </section>
        @endif
    @endcan
@endsection
