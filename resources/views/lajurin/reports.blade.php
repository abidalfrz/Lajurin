@extends('lajurin.layout')
@section('title', __('ui.reports'))

@section('content')
    <div class="heading">
        <h1>{{ __('ui.reports') }}</h1>
        @if ($rows !== null)<a href="{{ route('reports.csv', ['tab' => $tab] + $filters) }}" class="button secondary" data-turbo="false">{{ __('ui.download') }}</a>@endif
    </div>
    <nav class="tabs" aria-label="{{ __('ui.reports') }}">
        @foreach (['balances', 'movements', 'ledger'] as $report)
            <a href="{{ route('reports.index', ['tab' => $report]) }}" @if($tab === $report) aria-current="page" @endif>{{ __('ui.'.$report) }}</a>
        @endforeach
    </nav>
    <section class="panel">
        <form method="get" class="filters">
            <input name="tab" type="hidden" value="{{ $tab }}">
            @if ($tab === 'balances')
                @include('lajurin.item-filters')
            @else
                <x-lajurin-field name="item" :label="__('ui.item')" as="select" :required="$tab === 'ledger'">
                        <option value="">{{ $tab === 'ledger' ? __('ui.choose_item') : __('ui.all') }}</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected((string) old('item', $filters['item'] ?? '') === (string) $item->id)>{{ $item->sku }} · {{ $item->name }}</option>
                        @endforeach
                </x-lajurin-field>
                @if ($tab === 'movements')
                    <x-lajurin-field name="type" :label="__('ui.type')" as="select">
                            <option value="">{{ __('ui.all') }}</option>
                            @foreach (['in', 'out', 'reversal', 'adjustment'] as $type)
                                <option value="{{ $type }}" @selected(old('type', $filters['type'] ?? null) === $type)>{{ __('ui.type_'.$type) }}</option>
                            @endforeach
                    </x-lajurin-field>
                @endif
                <x-lajurin-field name="from" :label="__('ui.from')" type="date" :value="old('from', $filters['from'] ?? '')" />
                <x-lajurin-field name="to" :label="__('ui.to')" type="date" :value="old('to', $filters['to'] ?? '')" />
            @endif
            <button type="submit">{{ __('ui.filter') }}</button>
            <a href="{{ route('reports.index', ['tab' => $tab]) }}" class="button secondary">{{ __('ui.reset') }}</a>
        </form>
        @if ($rows === null)
            <p class="empty">{{ __('ui.choose_item') }}</p>
        @elseif ($tab === 'balances')
            @include('lajurin.item-table', ['items' => $rows])
        @else
            @if ($tab === 'ledger')
                <div class="report-totals">
                    <span>{{ __('ui.opening') }} <strong>{{ Number::format($opening, locale: app()->getLocale()) }}</strong></span>
                    <span>{{ __('ui.closing') }} <strong>{{ Number::format($closing, locale: app()->getLocale()) }}</strong></span>
                </div>
            @endif
            @include('lajurin.movement-table', ['movements' => $rows, 'showReference' => true])
        @endif
    </section>
@endsection
