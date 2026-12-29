{{-- Labelled select with its validation message. $options is a list of value => text. --}}
@props(['name', 'label', 'options' => [], 'id' => null, 'value' => null, 'placeholder' => null, 'errorId' => null])

@php
    $id ??= $name;
    $selected = (string) old($name, $value);
@endphp

<div class="field-group">
    <label class="form-label" for="{{ $id }}">{{ $label }}</label>
    <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->class(['form-select', 'is-invalid' => $errors->has($name)]) }}>
        @if ($placeholder)
            <option value="" disabled @selected($selected === '')>{{ $placeholder }}</option>
        @endif
        @foreach ($options as $key => $text)
            <option value="{{ $key }}" @selected((string) $key === $selected)>{{ $text }}</option>
        @endforeach
    </select>
    @if ($errorId)
        <p id="{{ $errorId }}" class="error-message"></p>
    @endif
    @error($name)
        <p class="error-message" role="alert">{{ $message }}</p>
    @enderror
</div>
