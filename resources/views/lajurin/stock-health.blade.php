@php
    $total = array_sum($stockHealth);
    $healthyEnd = $total > 0 ? $stockHealth['healthy'] / $total * 100 : 0;
    $lowEnd = $total > 0 ? ($stockHealth['healthy'] + $stockHealth['low']) / $total * 100 : 0;
@endphp

<section class="panel dashboard-panel">
    <div class="panel-heading">
        <div><h2>{{ __('ui.stock_health') }}</h2><p>{{ __('ui.stock_health_description') }}</p></div>
        <span class="icon-tile tone-teal"><x-lajurin-icon name="box" /></span>
    </div>
    <div class="stock-health">
        <div class="stock-ring {{ $total === 0 ? 'stock-ring-empty' : '' }}" style="--healthy-end: {{ $healthyEnd }}%; --low-end: {{ $lowEnd }}%" aria-hidden="true">
            <div><strong>{{ Number::format($total, locale: app()->getLocale()) }}</strong><span>{{ __('ui.sku_total') }}</span></div>
        </div>
        <ul class="stock-legend">
            @foreach ($stockHealth as $status => $count)
                <li><a href="{{ route('items.index', ['status' => $status]) }}"><i class="legend-dot tone-{{ $status }}"></i><span>{{ __('ui.'.$status) }}</span><strong>{{ Number::format($count, locale: app()->getLocale()) }}</strong></a></li>
            @endforeach
        </ul>
    </div>
</section>
