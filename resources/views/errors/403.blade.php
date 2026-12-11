@extends('lajurin.layout')
@section('title', __('ui.forbidden'))

@section('content')
    <section class="panel">
        <h1>{{ __('ui.forbidden') }}</h1>
        <a href="{{ route('dashboard') }}" class="button secondary">{{ __('ui.dashboard') }}</a>
    </section>
@endsection
