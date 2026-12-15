@extends('lajurin.layout')
@section('title', __('ui.sign_in'))

@section('content')
    <section class="login-main">
        <header class="login-bar">
            <span class="brand"><x-lajurin-brand :size="39" /></span>
            @include('lajurin.locale')
        </header>
        <div class="login-body">
            <span class="icon-tile tone-teal login-symbol"><x-lajurin-icon name="warehouse" /></span>
            <h1>{{ __('ui.sign_in') }}</h1>
            <p class="muted">{{ __('ui.login_intro') }}</p>
            @include('lajurin.notices')
            <form method="post" action="{{ route('login.store') }}" class="form-stack">
                @csrf
                <x-lajurin-field name="email" :label="__('ui.email')" type="email" :value="old('email')" autocomplete="username" required />
                <x-lajurin-field name="password" id="login-password" :label="__('ui.password')" type="password" autocomplete="current-password" required>
                    <x-slot:action>
                        <button type="button" class="icon-button password-toggle" data-password-toggle data-show="{{ __('ui.show_password') }}" data-hide="{{ __('ui.hide_password') }}" aria-label="{{ __('ui.show_password') }}" aria-controls="login-password" hidden><x-lajurin-icon name="eye" /></button>
                    </x-slot:action>
                </x-lajurin-field>
                <button type="submit">{{ __('ui.sign_in') }} <x-lajurin-icon name="arrow" /></button>
            </form>
        </div>
    </section>
    <aside class="login-art">
        <div class="login-art-copy">
            <x-lajurin-icon name="warehouse" />
            <h2>{{ __('ui.login_headline') }}</h2>
            <p>{{ __('ui.login_caption') }}</p>
        </div>
    </aside>
@endsection
