@extends('lajurin.layout')
@section('title', __('ui.counts'))

@section('content')
    <h1>{{ __('ui.counts') }}</h1>
    <section class="panel">
        <form action="{{ route('counts.store') }}" method="post" class="filters">
            @csrf
            <x-lajurin-field name="item_id" :label="__('ui.item')" as="select" required>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected((string) old('item_id') === (string) $item->id)>{{ $item->sku }} · {{ $item->name }}</option>
                    @endforeach
            </x-lajurin-field>
            <x-lajurin-field name="physical_stock" :label="__('ui.physical')" type="number" min="0" max="2147483647" :value="old('physical_stock')" required />
            <x-lajurin-field name="reason" :label="__('ui.reason')" maxlength="500" :value="old('reason')" required />
            <button type="submit">{{ __('ui.save') }}</button>
        </form>
    </section>
    <section class="panel">
        <div class="table-region" tabindex="0">
            <table>
                <thead>
                    <tr>
                        @foreach (['sku', 'stock', 'counted', 'difference', 'operator', 'time', 'status', 'actions'] as $key)
                            <th scope="col">{{ __('ui.'.$key) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($counts as $count)
                        <tr>
                            <td><a href="{{ route('items.show', $count->item) }}">{{ $count->item->sku }}</a><small class="cell-detail">{{ $count->reason }}</small></td>
                            <td>{{ Number::format($count->system_stock, locale: app()->getLocale()) }}</td>
                            <td>{{ Number::format($count->physical_stock, locale: app()->getLocale()) }}</td>
                            <td>{{ Number::format($count->physical_stock - $count->system_stock, locale: app()->getLocale()) }}</td>
                            <td>{{ $count->user->name }}</td>
                            <td>{{ $count->created_at->setTimezone(config('app.inventory_timezone'))->locale(app()->getLocale())->isoFormat('D MMM YYYY, HH:mm') }}</td>
                            <td><span class="badge">{{ __($count->approved_at ? 'ui.approved' : 'ui.pending') }}</span></td>
                            <td>
                                @if ($count->adjustment)
                                    <a href="{{ route('movements.show', $count->adjustment) }}">{{ __('ui.movement') }} #{{ $count->adjustment->id }}</a>
                                @elseif (! $count->approved_at)
                                    @can('manage')
                                        <form method="post" action="{{ route('counts.approve', $count) }}" data-confirm="{{ __('ui.approve') }} · {{ $count->item->sku }}?">
                                            @csrf
                                            <button type="submit">{{ __('ui.approve') }}</button>
                                            <x-lajurin-action-error name="item_id" bag="stock-count-{{ $count->id }}" />
                                        </form>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty">{{ __('ui.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $counts->links('lajurin.pagination') }}
    </section>
@endsection
