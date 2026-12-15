@extends('lajurin.layout')
@section('title', $item->name)

@section('content')
    @php
        $status = $item->is_active ? $item->stockStatus() : 'archived';
        $statusTone = match ($status) {
            'healthy' => 'teal',
            'low' => 'amber',
            'out' => 'red',
            default => 'blue',
        };
        $statusIcon = match ($status) {
            'healthy' => 'shield-check',
            'low' => 'alert-triangle',
            'out' => 'out',
            default => 'archive',
        };
        $scaleMax = max($item->minimum_stock * 2, $item->current_stock, 1);
        $stockPercent = $item->current_stock > 0 ? min(100, (int) round(($item->current_stock / $scaleMax) * 100)) : 0;
        $margin = $item->current_stock - $item->minimum_stock;
        $latestMovement = $movements->first();
    @endphp

    <nav class="breadcrumb" aria-label="{{ __('ui.navigation') }}">
        <a href="{{ route('items.index') }}"><x-lajurin-icon name="chevron-left" /> {{ __('ui.back_to_items') }}</a>
    </nav>

    <div class="heading">
        <div>
            <div class="item-eyebrow">
                <span class="sku-chip"><x-lajurin-icon name="hash" /> {{ $item->sku }}</span>
                <span class="meta-chip"><x-lajurin-icon name="tag" /> {{ $item->category->name }}</span>
            </div>
            <h1>{{ $item->name }}</h1>
        </div>
        <div class="actions">
            @can('move-stock')
                @if ($item->is_active)
                    <a class="button" href="{{ route('movements.index', ['item' => $item->id, 'type' => 'in']) }}">
                        <x-lajurin-icon name="stock-in" /> {{ __('ui.type_in') }}
                    </a>
                    <a class="button secondary" href="{{ route('movements.index', ['item' => $item->id, 'type' => 'out']) }}">
                        <x-lajurin-icon name="stock-out" /> {{ __('ui.type_out') }}
                    </a>
                @endif
            @endcan
            @can('manage')
                <a class="button secondary" href="{{ route('items.edit', $item) }}">
                    <x-lajurin-icon name="edit" /> {{ __('ui.edit') }}
                </a>
                @if ($item->current_stock === 0 && $movements->total() === 0 && $item->counts_count === 0)
                    <form method="post" action="{{ route('items.destroy', $item) }}" data-confirm="{{ __('ui.confirm_delete') }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="danger"><x-lajurin-icon name="trash" /> {{ __('ui.delete') }}</button>
                        <x-lajurin-action-error name="item" />
                    </form>
                @endif
            @endcan
        </div>
    </div>

    <div class="item-overview">
        <figure class="panel item-photo-card">
            <span class="badge {{ $status }} item-photo-badge">
                <x-lajurin-icon :name="$statusIcon" /> {{ __('ui.'.$status) }}
            </span>
            <x-lajurin-item-photo :item="$item" :alt="$item->name" class="item-photo-detail" />
        </figure>

        <div class="item-summary-stack">
            <div class="stats compact">
                <div class="stat">
                    <div class="metric-top">
                        <span class="icon-tile tone-teal"><x-lajurin-icon name="layers" /></span>
                    </div>
                    <span>{{ __('ui.stock') }}</span>
                    <strong>{{ Number::format($item->current_stock, locale: app()->getLocale()) }} <small>{{ $item->unit }}</small></strong>
                </div>
                <div class="stat">
                    <div class="metric-top">
                        <span class="icon-tile tone-blue"><x-lajurin-icon name="target" /></span>
                    </div>
                    <span>{{ __('ui.minimum_stock') }}</span>
                    <strong>{{ Number::format($item->minimum_stock, locale: app()->getLocale()) }} <small>{{ $item->unit }}</small></strong>
                </div>
                <div class="stat">
                    <div class="metric-top">
                        <span class="icon-tile tone-{{ $statusTone }}"><x-lajurin-icon :name="$statusIcon" /></span>
                    </div>
                    <span>{{ __('ui.status') }}</span>
                    <span class="badge {{ $status }}">{{ __('ui.'.$status) }}</span>
                </div>
            </div>

            <div class="panel item-gauge-panel">
                <div class="level-meter-head">
                    <span class="gauge-label"><x-lajurin-icon name="report" /> {{ __('ui.stock_level') }}</span>
                    <span class="muted">
                        @if ($item->current_stock === 0)
                            {{ __('ui.out') }}
                        @elseif ($margin > 0)
                            {{ __('ui.above_minimum', ['count' => Number::format($margin, locale: app()->getLocale())]) }}
                        @elseif ($margin < 0)
                            {{ __('ui.below_minimum', ['count' => Number::format(abs($margin), locale: app()->getLocale())]) }}
                        @else
                            {{ __('ui.at_minimum') }}
                        @endif
                    </span>
                </div>
                <div class="level-track" role="presentation">
                    <div class="level-fill tone-{{ $status === 'archived' ? 'healthy' : $status }}" style="width: {{ $stockPercent }}%"></div>
                </div>

                <dl class="item-meta-grid">
                    <div>
                        <dt><x-lajurin-icon name="tag" /> {{ __('ui.category') }}</dt>
                        <dd>{{ $item->category->name }}</dd>
                    </div>
                    <div>
                        <dt><x-lajurin-icon name="box" /> {{ __('ui.unit') }}</dt>
                        <dd>{{ $item->unit }}</dd>
                    </div>
                    <div>
                        <dt><x-lajurin-icon name="history" /> {{ __('ui.total_movements') }}</dt>
                        <dd>{{ Number::format($movements->total(), locale: app()->getLocale()) }}</dd>
                    </div>
                    <div>
                        <dt><x-lajurin-icon name="clock" /> {{ __('ui.last_movement') }}</dt>
                        <dd>{{ $latestMovement ? $latestMovement->posted_at->setTimezone(config('app.inventory_timezone'))->locale(app()->getLocale())->isoFormat('D MMM YYYY, HH:mm') : '—' }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

    <section class="panel">
        <div class="panel-heading">
            <div class="panel-title-row">
                <span class="icon-tile tone-teal"><x-lajurin-icon name="history" /></span>
                <div>
                    <h2>{{ __('ui.ledger') }}</h2>
                    <p>{{ Number::format($movements->total(), locale: app()->getLocale()) }} {{ __('ui.movement_volume') }}</p>
                </div>
            </div>
            @can('reports')
                <a class="text-action" href="{{ route('reports.index', ['tab' => 'ledger', 'item' => $item->id]) }}">
                    <x-lajurin-icon name="download" /> {{ __('ui.open_report') }}
                </a>
            @endcan
        </div>
        @include('lajurin.movement-table', ['showReference' => true])
    </section>
@endsection
