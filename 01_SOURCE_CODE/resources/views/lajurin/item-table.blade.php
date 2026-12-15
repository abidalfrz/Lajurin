<div class="table-region" tabindex="0">
    <table class="item-table">
        <thead>
            <tr>
                <th scope="col">{{ __('ui.item') }}</th>
                <th scope="col" class="wide-only">{{ __('ui.category') }}</th>
                <th scope="col" class="quantity">{{ __('ui.stock') }}</th>
                <th scope="col" class="quantity wide-only">{{ __('ui.minimum_stock') }}</th>
                <th scope="col">{{ __('ui.status') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $row)
                @php($status = $row->is_active ? $row->stockStatus() : 'archived')
                <tr>
                    <td>
                        <a class="item-link" href="{{ route('items.show', $row) }}">
                            <x-lajurin-item-photo :item="$row" />
                            <span><strong>{{ $row->name }}</strong><small class="cell-detail">{{ $row->sku }}</small></span>
                        </a>
                    </td>
                    <td class="wide-only">{{ $row->category->name }}</td>
                    <td class="quantity">{{ Number::format($row->current_stock, locale: app()->getLocale()) }} <small>{{ $row->unit }}</small></td>
                    <td class="quantity wide-only">{{ Number::format($row->minimum_stock, locale: app()->getLocale()) }}</td>
                    <td><span class="badge {{ $status }}">{{ __('ui.'.$status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty"><span class="icon-tile tone-teal"><x-lajurin-icon name="box" /></span><p>{{ __('ui.no_items') }}</p></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $items->links('lajurin.pagination') }}
