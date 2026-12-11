@props(['item', 'alt' => ''])

@php($url = $item->photoUrl())

<span {{ $attributes->class(['item-photo']) }}>
    <span class="item-photo-placeholder" aria-hidden="true"><x-lajurin-icon name="box" /></span>
    @if ($url)
        <img src="{{ $url }}" alt="{{ $alt }}" loading="lazy" decoding="async" data-item-photo>
    @endif
</span>
