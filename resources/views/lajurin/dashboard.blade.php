@extends('lajurin.layout')
@section('title', __('ui.dashboard'))

@section('content')
    <header class="dashboard-hero">
        <div class="dashboard-hero-content">
            <p class="hero-context"><x-lajurin-icon name="warehouse" /> {{ __('ui.workspace') }}</p>
            <h1>{{ __('ui.overview') }}</h1>
            <p>{{ __('ui.dashboard_summary') }}</p>
            <div class="hero-actions">
                @can('move-stock')
                    <a class="button" href="{{ route('movements.index') }}"><x-lajurin-icon name="plus" />{{ __('ui.record') }}</a>
                @endcan
                <a class="button hero-secondary" href="{{ route('items.index') }}">{{ __('ui.browse_inventory') }}<x-lajurin-icon name="arrow" /></a>
            </div>
        </div>
        <div class="dashboard-photo" aria-hidden="true"></div>
        <time class="dashboard-date" datetime="{{ $today->toDateString() }}"><x-lajurin-icon name="calendar" /> {{ $today->locale(app()->getLocale())->isoFormat('D MMM YYYY') }}</time>
    </header>

    @php($metrics = [
        'active_skus' => ['box', 'teal', null],
        'out' => ['out', 'red', route('items.index', ['status' => 'out'])],
        'low' => ['low', 'amber', route('items.index', ['status' => 'low'])],
        'today' => ['movement', 'blue', null],
    ])
    <section class="stats dashboard-stats" aria-label="{{ __('ui.overview') }}">
        @foreach ($metrics as $key => [$icon, $tone, $link])
            <article class="stat metric">
                <div class="metric-top">
                    <span class="icon-tile tone-{{ $tone }}"><x-lajurin-icon :name="$icon" /></span>
                    @if ($link)
                        <a class="metric-link" href="{{ $link }}" aria-label="{{ __('ui.'.$key) }}"><x-lajurin-icon name="arrow" /></a>
                    @endif
                </div>
                <strong>{{ Number::format($counts[$key], locale: app()->getLocale()) }}</strong>
                <span>{{ __('ui.'.$key) }}</span>
            </article>
        @endforeach
    </section>

    <div class="dashboard-analysis">
        @include('lajurin.movement-chart')
        @include('lajurin.stock-health')
    </div>

    <div class="dashboard-feed">
        <section class="panel dashboard-panel">
            <div class="panel-heading">
                <h2>{{ __('ui.recent') }}</h2>
                @can('move-stock')
                    <a class="text-action" href="{{ route('movements.index') }}">{{ __('ui.view_all') }} <x-lajurin-icon name="arrow" /></a>
                @elsecan('reports')
                    <a class="text-action" href="{{ route('reports.index', ['tab' => 'movements']) }}">{{ __('ui.view_all') }} <x-lajurin-icon name="arrow" /></a>
                @endcan
            </div>
            @include('lajurin.movement-table')
        </section>
        <section class="panel dashboard-panel">
            <div class="panel-heading"><h2>{{ __('ui.stock_attention') }}</h2></div>
            <ul class="attention-list">
                @forelse ($attentionItems as $item)
                    <li>
                        <a href="{{ route('items.show', $item) }}">
                            <x-lajurin-item-photo :item="$item" />
                            <span class="attention-item"><strong>{{ $item->name }}</strong><small>{{ $item->sku }} · {{ __('ui.minimum_short') }} {{ Number::format($item->minimum_stock, locale: app()->getLocale()) }}</small></span>
                            <strong class="attention-quantity">{{ Number::format($item->current_stock, locale: app()->getLocale()) }} <small>{{ $item->unit }}</small></strong>
                        </a>
                    </li>
                @empty
                    <li class="empty">{{ __('ui.stock_attention_clear') }}</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
