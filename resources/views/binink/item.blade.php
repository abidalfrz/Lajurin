@extends('binink.layout')
@section('title', $item->name)

@section('content')
    <div class="heading">
        <div><p class="muted">{{ $item->sku }} · {{ $item->category->name }}</p><h1>{{ $item->name }}</h1></div>
        <div class="actions">
            @can('move-stock')
                @if ($item->is_active)<a class="button" href="{{ route('movements.index', ['item' => $item->id]) }}">{{ __('ui.record') }}</a>@endif
            @endcan
            @can('manage')
                <a class="button secondary" href="{{ route('items.edit', $item) }}">{{ __('ui.edit') }}</a>
                @if ($item->current_stock === 0 && $movements->total() === 0 && $item->counts_count === 0)
                    <form method="post" action="{{ route('items.destroy', $item) }}" data-confirm="{{ __('ui.confirm_delete') }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="danger">{{ __('ui.delete') }}</button>
                        <x-binink-action-error name="item" />
                    </form>
                @endif
            @endcan
        </div>
    </div>
    <div class="item-overview">
        <figure class="panel item-photo-card">
            <x-binink-item-photo :item="$item" :alt="$item->name" class="item-photo-detail" />
        </figure>
        <div class="stats compact">
            <div class="stat"><span>{{ __('ui.stock') }}</span><strong>{{ Number::format($item->current_stock, locale: app()->getLocale()) }} <small>{{ $item->unit }}</small></strong></div>
            <div class="stat"><span>{{ __('ui.minimum_stock') }}</span><strong>{{ Number::format($item->minimum_stock, locale: app()->getLocale()) }}</strong></div>
            @php($status = $item->is_active ? $item->stockStatus() : 'archived')
            <div class="stat"><span>{{ __('ui.status') }}</span><span class="badge {{ $status }}">{{ __('ui.'.$status) }}</span></div>
        </div>
    </div>
    <section class="panel">
        <h2>{{ __('ui.ledger') }}</h2>
        @include('binink.movement-table', ['showReference' => true])
    </section>
@endsection
