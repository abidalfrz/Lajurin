@extends('lajurin.layout')
@section('title', __('ui.users'))

@section('content')
    <h1>{{ __('ui.users') }}</h1>
    <section class="panel">
        <h2>{{ __('ui.add_user') }}</h2>
        <form action="{{ route('users.store') }}" method="post" class="filters">
            @csrf
            @php
                $createFailed = $errors->getBag('default')->any();
            @endphp
            <x-lajurin-field name="name" id="user-create-name" :label="__('ui.name')" :value="$createFailed ? old('name') : null" maxlength="120" required />
            <x-lajurin-field name="email" id="user-create-email" :label="__('ui.email')" :value="$createFailed ? old('email') : null" type="email" required />
            <x-lajurin-field name="password" id="user-create-password" :label="__('ui.password')" type="password" minlength="12" maxlength="72" autocomplete="new-password" required />
            <x-lajurin-field name="role" id="user-create-role" :label="__('ui.role')" as="select">
                @foreach ($roles as $role)
                    <option value="{{ $role }}" @selected($role === ($createFailed ? old('role', 'warehouse_staff') : 'warehouse_staff'))>{{ __('ui.'.$role) }}</option>
                @endforeach
            </x-lajurin-field>
            <button type="submit">{{ __('ui.add_user') }}</button>
        </form>
    </section>
    <section class="panel">
        <ul class="record-list">
            @foreach ($users as $account)
                <li>
                    <div><strong>{{ $account->name }}</strong> <span class="badge">{{ __($account->is_active ? 'ui.active' : 'ui.inactive') }}</span><small class="cell-detail">{{ $account->email }} · {{ __('ui.'.$account->role) }}</small></div>
                    @php
                        $bag = 'user-'.$account->id;
                        $hasErrors = $errors->getBag($bag)->any();
                        $selectedRole = $hasErrors ? old('role', $account->role) : $account->role;
                        $active = $hasErrors ? old('is_active', $account->is_active) : $account->is_active;
                    @endphp
                    <details @if ($hasErrors) open @endif>
                        <summary>{{ __('ui.edit') }}</summary>
                        <form action="{{ route('users.update', $account) }}" method="post" class="filters">
                            @csrf @method('PUT')
                            <x-lajurin-field name="role" id="{{ $bag }}-role" :bag="$bag" :label="__('ui.role')" as="select">
                                @foreach ($roles as $role)
                                    <option value="{{ $role }}" @selected($selectedRole === $role)>{{ __('ui.'.$role) }}</option>
                                @endforeach
                            </x-lajurin-field>
                            <x-lajurin-field name="is_active" id="{{ $bag }}-status" :bag="$bag" :label="__('ui.status')" as="select">
                                <option value="1" @selected((bool) $active)>{{ __('ui.active') }}</option>
                                <option value="0" @selected(! (bool) $active)>{{ __('ui.inactive') }}</option>
                            </x-lajurin-field>
                            <button type="submit">{{ __('ui.save') }}</button>
                        </form>
                    </details>
                </li>
            @endforeach
        </ul>
        {{ $users->links('lajurin.pagination') }}
    </section>
@endsection
