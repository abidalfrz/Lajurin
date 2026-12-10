@props(['name', 'label', 'id' => null, 'bag' => 'default', 'as' => 'input', 'value' => null])

@php
    $fieldId = $id ?? $name;
    $message = $errors->getBag($bag)->first($name);
    $control = $attributes->merge(['id' => $fieldId, 'name' => $name]);

    if ($message !== '') {
        $description = trim($control->get('aria-describedby', '').' '.$fieldId.'-error');
        $control = $control->except(['aria-invalid', 'aria-describedby'])->merge([
            'aria-invalid' => 'true',
            'aria-describedby' => $description,
        ]);
    }
@endphp

<div class="form-field">
    <label for="{{ $fieldId }}">{{ $label }}</label>
    @if (isset($action))
        <div class="password-field">
    @endif
    @if ($as === 'select')
        <select {{ $control }}>{{ $slot }}</select>
    @elseif ($as === 'textarea')
        <textarea {{ $control }}>{{ $value }}</textarea>
    @else
        <input {{ $control }} @if ($value !== null) value="{{ $value }}" @endif>
    @endif
    @if (isset($action))
            {{ $action }}
        </div>
    @endif
    @if ($message !== '')
        <p class="field-message" id="{{ $fieldId }}-error">{{ $message }}</p>
    @endif
</div>
