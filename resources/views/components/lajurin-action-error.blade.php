@props(['name', 'bag' => 'default'])

@error($name, $bag)
    <p class="field-message action-error">{{ $message }}</p>
@enderror
