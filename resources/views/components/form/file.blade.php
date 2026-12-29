{{-- File field that shows the chosen file; types and size are checked by resources/js/components/file-field.js. --}}
@props(['name', 'label', 'hint' => null, 'accept', 'maxMb' => 1])

<div class="file-field" data-file-field data-max-mb="{{ $maxMb }}">
    <label for="{{ $name }}">
        <i class="fas fa-cloud-upload-alt" aria-hidden="true"></i>
        <span><strong>{{ $label }}</strong><small>{{ $hint }}</small></span>
    </label>
    <input type="file" id="{{ $name }}" name="{{ $name }}" accept="{{ $accept }}"
        {{ $attributes->class(['is-invalid' => $errors->has($name)]) }}>
    <p class="file-field__chosen" hidden>
        <span></span>
        <button type="button" class="icon-button" aria-label="Remove file"><i class="fas fa-xmark" aria-hidden="true"></i></button>
    </p>
    @error($name)
        <p class="error-message" role="alert">{{ $message }}</p>
    @enderror
</div>
