@extends('lajurin.layout')
@section('title', __('ui.movements'))

@section('content')
    @php($selectedType = old('type', in_array(request('type'), ['in', 'out'], true) ? request('type') : 'in'))
    <div class="heading">
        <div>
            <h1>{{ __('ui.movements') }}</h1>
            <p class="muted">{{ __('ui.movements_description') }}</p>
        </div>
    </div>

    <div class="movement-workspace" data-movement-workspace
         data-msg-healthy="{{ __('ui.preview_healthy') }}"
         data-msg-low="{{ __('ui.preview_low') }}"
         data-msg-out="{{ __('ui.preview_out') }}"
         data-msg-insufficient="{{ __('ui.preview_insufficient') }}"
         data-msg-empty="{{ __('ui.live_preview_hint') }}">
        <section class="panel">
            <div class="panel-heading">
                <div class="panel-title-row">
                    <span class="icon-tile tone-teal"><x-lajurin-icon name="movement" /></span>
                    <div>
                        <h2>{{ __('ui.record') }}</h2>
                    </div>
                </div>
            </div>
            <form method="post" action="{{ route('movements.store') }}" class="form-stack" data-movement-form>
                @csrf
                <input type="hidden" name="request_id" value="{{ old('request_id', (string) Str::uuid()) }}">

                <fieldset class="segment-group">
                    <legend>{{ __('ui.type') }}</legend>
                    <div class="segment-control">
                        <label class="segment-option segment-in">
                            <input type="radio" name="type" value="in" @checked($selectedType === 'in')>
                            <span class="segment-face">
                                <x-lajurin-icon name="stock-in" />
                                <span>{{ __('ui.type_in') }}</span>
                            </span>
                        </label>
                        <label class="segment-option segment-out">
                            <input type="radio" name="type" value="out" @checked($selectedType === 'out')>
                            <span class="segment-face">
                                <x-lajurin-icon name="stock-out" />
                                <span>{{ __('ui.type_out') }}</span>
                            </span>
                        </label>
                    </div>
                    @error('type')<span class="field-message" role="alert">{{ $message }}</span>@enderror
                </fieldset>

                <x-lajurin-field name="item_id" :label="__('ui.item')" as="select" required>
                    <option value="">{{ __('ui.choose_item') }}</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}"
                                data-stock="{{ Number::format($item->current_stock, locale: app()->getLocale()) }} {{ $item->unit }}"
                                data-stock-qty="{{ $item->current_stock }}"
                                data-min-stock="{{ $item->minimum_stock }}"
                                data-unit="{{ $item->unit }}"
                                data-sku="{{ $item->sku }}"
                                data-name="{{ $item->name }}"
                                data-category="{{ $item->category->name }}"
                                @selected((string) old('item_id', request('item')) === (string) $item->id)>{{ $item->sku }} · {{ $item->name }}</option>
                    @endforeach
                </x-lajurin-field>

                <div class="field-row">
                    <div class="quantity-field-wrap">
                        <x-lajurin-field name="quantity" :label="__('ui.quantity')" type="number" min="1" max="2147483647" :value="old('quantity')" required />
                        <div class="quick-qty" aria-label="{{ __('ui.quantity') }}">
                            @foreach ([1, 5, 10, 25] as $step)
                                <button type="button" class="qty-chip" data-qty-add="{{ $step }}">+{{ $step }}</button>
                            @endforeach
                        </div>
                    </div>
                    <x-lajurin-field name="counterparty" :label="__('ui.counterparty')" maxlength="160" :value="old('counterparty')" required />
                </div>

                <div class="field-row">
                    <x-lajurin-field name="reference" :label="__('ui.reference')" maxlength="120" :value="old('reference')" />
                    <x-lajurin-field name="reason" :label="__('ui.reason')" maxlength="500" :value="old('reason')" :placeholder="__('ui.opening_reason')" />
                </div>

                <x-lajurin-action-error name="request_id" />
                <div class="form-actions">
                    <button type="submit">
                        <x-lajurin-icon name="movement" />
                        <span>{{ __('ui.record') }}</span>
                    </button>
                </div>
            </form>
        </section>

        <aside class="panel movement-preview" aria-live="polite">
            <div class="panel-heading">
                <div class="panel-title-row">
                    <span class="icon-tile tone-blue"><x-lajurin-icon name="layers" /></span>
                    <div>
                        <h2>{{ __('ui.live_preview') }}</h2>
                        <p data-preview-subtitle>{{ __('ui.live_preview_hint') }}</p>
                    </div>
                </div>
            </div>

            <div class="preview-item-banner" data-preview-item hidden>
                <span class="sku-chip"><x-lajurin-icon name="hash" /> <span data-preview-sku></span></span>
                <strong data-preview-name></strong>
                <span class="muted"><x-lajurin-icon name="tag" /> <span data-preview-category></span></span>
            </div>

            <div class="projection-box">
                <div class="projection-metric">
                    <span class="muted">{{ __('ui.available') }}</span>
                    <strong data-stock-display>—</strong>
                </div>
                <span class="projection-arrow" aria-hidden="true"><x-lajurin-icon name="arrow" /></span>
                <div class="projection-metric">
                    <span class="muted">{{ __('ui.projected_stock') }}</span>
                    <div class="projection-after">
                        <strong data-projected-display>—</strong>
                        <span class="delta-pill" data-delta-display hidden></span>
                    </div>
                </div>
            </div>

            <div class="level-meter" data-preview-meter hidden>
                <div class="level-meter-head">
                    <span class="muted">{{ __('ui.minimum_stock') }}: <strong data-min-display>0</strong></span>
                    <span class="badge" data-preview-status></span>
                </div>
                <div class="level-track" role="presentation">
                    <div class="level-fill" data-preview-bar style="width: 0%"></div>
                </div>
            </div>

            <p class="preview-notice" data-preview-message>{{ __('ui.live_preview_hint') }}</p>

            <ul class="guardrail-list">
                <li><x-lajurin-icon name="shield-check" /> <span>{{ __('ui.guardrail_lock') }}</span></li>
                <li><x-lajurin-icon name="history" /> <span>{{ __('ui.guardrail_ledger') }}</span></li>
            </ul>
        </aside>
    </div>

    <section class="panel">
        <div class="panel-heading">
            <div class="panel-title-row">
                <span class="icon-tile tone-amber"><x-lajurin-icon name="history" /></span>
                <div>
                    <h2>{{ __('ui.recent') }}</h2>
                </div>
            </div>
        </div>
        @include('lajurin.movement-table')
    </section>
@endsection
