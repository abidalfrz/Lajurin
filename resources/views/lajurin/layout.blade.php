<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="turbo-cache-control" content="no-preview">
    <title>@yield('title', __('ui.dashboard')) · Lajurin</title>
    <link rel="preload" href="{{ asset('fonts/ibm-plex-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('lajurin.css') }}">
    <link rel="icon" href="{{ asset('lajurin-mark.svg') }}" type="image/svg+xml">
    <script src="{{ asset('vendor/turbo.es2017-umd.js') }}" defer></script>
    <script src="{{ asset('lajurin.js') }}" defer></script>
</head>
<body>
<a class="skip-link" href="#content">{{ __('ui.skip') }}</a>
@auth
    <div class="shell">
        <header class="topbar">
            <button type="button" class="nav-toggle icon-button" data-nav-toggle aria-controls="main-nav" aria-expanded="false" aria-label="{{ __('ui.navigation') }}">
                <x-lajurin-icon name="menu" />
            </button>
            <a class="brand mobile-brand" href="{{ route('dashboard') }}"><x-lajurin-brand :size="29" /></a>
            <form action="{{ route('items.index') }}" method="get" role="search" class="global-search">
                <label class="sr-only" for="warehouse-search">{{ __('ui.search') }}</label>
                <button type="submit" class="search-button icon-button" aria-label="{{ __('ui.search') }}"><x-lajurin-icon name="search" /></button>
                <input type="search" name="q" id="warehouse-search" placeholder="{{ __('ui.search') }}" maxlength="120">
            </form>
            <div class="header-tools">
                @include('lajurin.locale')
                <div class="top-account">
                    <span class="avatar" aria-hidden="true">{{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}</span>
                    <div><strong>{{ auth()->user()->name }}</strong><small>{{ __('ui.'.auth()->user()->role) }}</small></div>
                </div>
            </div>
        </header>
        <aside class="sidebar" id="main-nav">
            <a class="brand sidebar-brand" href="{{ route('dashboard') }}"><x-lajurin-brand :size="37" /></a>
            <nav aria-label="{{ __('ui.navigation') }}">
                <div class="nav-group">
                    @include('lajurin.nav-link', ['route' => 'dashboard', 'label' => 'ui.dashboard', 'icon' => 'dashboard'])
                </div>
                <div class="nav-group">
                    <p>{{ __('ui.inventory') }}</p>
                    @include('lajurin.nav-link', ['route' => 'items.index', 'pattern' => 'items.*', 'label' => 'ui.items', 'icon' => 'box'])
                    @include('lajurin.nav-link', ['route' => 'categories.index', 'pattern' => 'categories.*', 'label' => 'ui.categories', 'icon' => 'tag'])
                    @can('move-stock')
                        @include('lajurin.nav-link', ['route' => 'movements.index', 'pattern' => 'movements.*', 'label' => 'ui.movements', 'icon' => 'movement'])
                        @if (Route::has('counts.index'))
                            @include('lajurin.nav-link', ['route' => 'counts.index', 'pattern' => 'counts.*', 'label' => 'ui.counts', 'icon' => 'count'])
                        @endif
                    @endcan
                </div>
                @canany(['reports', 'manage'])
                    <div class="nav-group">
                        <p>{{ __('ui.administration') }}</p>
                        @can('reports')
                            @include('lajurin.nav-link', ['route' => 'reports.index', 'pattern' => 'reports.*', 'label' => 'ui.reports', 'icon' => 'report'])
                        @endcan
                        @can('manage')
                            @include('lajurin.nav-link', ['route' => 'users.index', 'pattern' => 'users.*', 'label' => 'ui.users', 'icon' => 'users'])
                        @endcan
                    </div>
                @endcanany
            </nav>
            <form method="post" action="{{ route('logout') }}" class="sign-out">
                @csrf
                <button type="submit"><x-lajurin-icon name="logout" /> {{ __('ui.sign_out') }}</button>
            </form>
        </aside>
        <main id="content" class="content">
            @include('lajurin.notices')
            @yield('content')
        </main>
    </div>
@else
    <main id="content" class="login-shell">
        @yield('content')
    </main>
@endauth
</body>
</html>
