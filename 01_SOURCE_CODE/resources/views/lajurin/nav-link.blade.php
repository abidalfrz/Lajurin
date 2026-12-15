<a href="{{ route($route) }}" @if (request()->routeIs($pattern ?? $route)) aria-current="page" @endif>
    <x-lajurin-icon :name="$icon" />
    <span>{{ __($label) }}</span>
</a>
