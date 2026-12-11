@php
    $movementIcons = [
        'in' => 'stock-in',
        'out' => 'stock-out',
        'reversal' => 'reverse',
        'adjustment' => 'adjust',
    ];
@endphp
<div class="table-region" tabindex="0">
    <table>
        <thead>
            <tr>
                @foreach (['time', 'sku', 'type', 'change', 'before', 'after', 'operator'] as $column)
                    <th scope="col">{{ __('ui.'.$column) }}</th>
                @endforeach
                @if ($showReference ?? false)
                    <th scope="col">{{ __('ui.reference') }}</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($movements as $entry)
                <tr>
                    <td><a href="{{ route('movements.show', $entry) }}">{{ $entry->posted_at->setTimezone(config('app.inventory_timezone'))->locale(app()->getLocale())->isoFormat('D MMM YYYY, HH:mm') }}</a></td>
                    <td><a href="{{ route('items.show', $entry->item) }}">{{ $entry->item->sku }}</a></td>
                    <td>
                        <span class="movement-tag movement-{{ $entry->type }}">
                            <x-lajurin-icon :name="$movementIcons[$entry->type] ?? 'movement'" />
                            {{ __('ui.type_'.$entry->type) }}
                        </span>
                    </td>
                    <td class="quantity {{ $entry->delta_qty > 0 ? 'positive' : 'negative' }}">{{ $entry->delta_qty > 0 ? '+' : '' }}{{ Number::format($entry->delta_qty, locale: app()->getLocale()) }}</td>
                    <td class="quantity">{{ Number::format($entry->stock_before, locale: app()->getLocale()) }}</td>
                    <td class="quantity">{{ Number::format($entry->stock_after, locale: app()->getLocale()) }}</td>
                    <td>{{ $entry->user->name }}</td>
                    @if ($showReference ?? false)
                        <td>{{ $entry->reference ?? '—' }}</td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ ($showReference ?? false) ? 8 : 7 }}" class="empty">{{ __('ui.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($movements instanceof \Illuminate\Contracts\Pagination\Paginator)
    {{ $movements->links('lajurin.pagination') }}
@endif
