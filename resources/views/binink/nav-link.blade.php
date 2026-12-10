<a href="{{ route($route) }}" @if (request()->routeIs($pattern ?? $route)) aria-current="page" @endif>
    <x-binink-icon :name="$icon" />
    <span>{{ __($label) }}</span>
</a>
