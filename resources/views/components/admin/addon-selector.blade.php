{{-- resources/views/components/addons/addon-selector.blade.php --}}
@props(['addons' => collect(), 'facility' => null])

@php
    $preselected =
        isset($facility) && $facility !== null
            ? $facility->addons->pluck('id')->map(fn($id) => (string) $id)->toArray()
            : [];

    $hiddenValue = isset($facility) && $facility !== null ? $facility->addons->pluck('id')->implode(',') : '';
@endphp

    @vite('resources/css/pages/components/admin/addon-selector.css')

<div class="mt-3 addon-selector-container">
    <h3 class="addon-title">Available Addons</h3>

    @if ($addons->isEmpty())
        <p class="addon-instruction alert alert-warning">No addons available.</p>
        {{-- <a href="{{ route('admin.addons') }}" class="btn btn-primary">
            <i class="icon-plus"></i> Add New Addon
        </a> --}}
    @else
        <div class="addon-checkbox-container">
            @foreach ($addons ?? collect() as $a)
                <div class="form-check addon-checkbox-item">
                    <input class="form-check-input addon-checkbox" type="checkbox" value="{{ $a->id }}"
                        id="addon_{{ $a->id }}" {{ in_array((string) $a->id, $preselected) ? 'checked' : '' }}
                        data-name="{{ $a->name }}" data-price="{{ number_format($a->base_price, 2) }}"
                        data-type="{{ $a->price_type === 'flat_rate' ? 'Flat Rate' : ucfirst(str_replace('_', ' ', $a->price_type)) }}">
                    <label class="form-check-label" for="addon_{{ $a->id }}">
                        {{ $a->name }} — ₱{{ number_format($a->base_price, 2) }}
                        ({{ $a->price_type === 'flat_rate' ? 'Flat Rate' : ucfirst(str_replace('_', ' ', $a->price_type)) }})
                    </label>
                </div>
            @endforeach
        </div>
    @endif

    <input type="hidden" name="selected_addons" id="selected_addons" value="{{ $hiddenValue }}">

    <div id="selectedAddonsPreview" style="display:none;">
        <h3 class="selected-title">Selected Addons</h3>
        <div class="selected-addons-box">
            <ul id="selectedAddonsList"></ul>
        </div>
    </div>
</div>
