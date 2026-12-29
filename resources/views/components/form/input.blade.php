{{-- Labelled text field with its validation message. A password field gets a show/hide button. --}}
@props(['name', 'label', 'type' => 'text', 'id' => null, 'value' => null])

@php($id ??= $name)

<div class="field-group">
    <label class="form-label" for="{{ $id }}">{{ $label }}</label>
    <div class="field-control">
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}"
            @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
            {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>
        @if ($type === 'password')
            <button type="button" class="field-control__toggle" data-toggle-password="#{{ $id }}" aria-label="Show password"
                aria-pressed="false"><i class="fa fa-eye" aria-hidden="true"></i></button>
        @endif
    </div>
    @error($name)
        <p class="error-message" role="alert">{{ $message }}</p>
    @enderror
</div>
