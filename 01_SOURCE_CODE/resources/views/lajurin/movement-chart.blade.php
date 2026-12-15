@php
    $peak = max(array_merge(array_column($movementTrend, 'in'), array_column($movementTrend, 'out')));
    $step = max(1, (int) ceil($peak / 4));
    $maximum = $step * 4;
@endphp

<section class="panel dashboard-panel movement-panel">
    <div class="panel-heading">
        <div><h2>{{ __('ui.movement_activity') }}</h2><p>{{ __('ui.movement_volume') }}</p></div>
        <span class="period-label"><x-lajurin-icon name="calendar" /> {{ __('ui.last_seven_days') }}</span>
    </div>
    @if ($peak > 0)
        <div class="movement-chart" aria-hidden="true">
            <div class="chart-scale">
                @for ($tick = 4; $tick >= 0; $tick--)
                    <span>{{ Number::format($tick * $step, locale: app()->getLocale()) }}</span>
                @endfor
            </div>
            <div class="chart-columns">
                @foreach ($movementTrend as $day)
                    <div class="chart-column">
                        <div class="chart-bar-pair">
                            @foreach (['in', 'out'] as $direction)
                                <span class="chart-bar tone-{{ $direction }}" style="--bar-height: {{ $day[$direction] / $maximum * 100 }}%" title="{{ $day['date']->locale(app()->getLocale())->isoFormat('D MMM') }} · {{ __('ui.type_'.$direction) }}: {{ $day[$direction] }}"></span>
                            @endforeach
                        </div>
                        <time datetime="{{ $day['date']->toDateString() }}">{{ $day['date']->locale(app()->getLocale())->isoFormat('ddd') }}</time>
                    </div>
                @endforeach
            </div>
        </div>
        <table class="sr-only">
            <caption>{{ __('ui.movement_activity') }} — {{ __('ui.last_seven_days') }}</caption>
            <thead><tr><th scope="col">{{ __('ui.day') }}</th><th scope="col">{{ __('ui.type_in') }}</th><th scope="col">{{ __('ui.type_out') }}</th></tr></thead>
            <tbody>
                @foreach ($movementTrend as $day)
                    <tr><th scope="row">{{ $day['date']->locale(app()->getLocale())->isoFormat('D MMM YYYY') }}</th><td>{{ $day['in'] }}</td><td>{{ $day['out'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <div class="chart-legend">
            <span><i class="legend-dot tone-in"></i>{{ __('ui.type_in') }}</span>
            <span><i class="legend-dot tone-out"></i>{{ __('ui.type_out') }}</span>
        </div>
    @else
        <div class="empty chart-empty"><span class="icon-tile tone-teal"><x-lajurin-icon name="report" /></span><p>{{ __('ui.no_chart_data') }}</p></div>
    @endif
</section>
