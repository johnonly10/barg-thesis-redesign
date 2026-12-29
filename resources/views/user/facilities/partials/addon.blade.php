{{-- One add-on in the dialog of <x-booking.addons>, which provides $field, $suffix, $section, $type and $parent. --}}
@php
    $id = $addon->id;
    $panel = "addon-{$id}{$suffix}";
    $unit = ['per_unit' => 'per unit', 'per_night' => 'per night', 'per_item' => 'per item', 'flat_rate' => 'flat rate'][$type];
    $isNight = $type === 'per_night';
    $isItem = $type === 'per_item';
    $max = match ($type) {
        'per_night' => $addon->quantity,
        'per_item' => $addon->quantity ?? 999,
        default => $addon->capacity ?? 999,
    };
    $values = [
        'addon_values' => $addon->base_price,
        'addon_names' => $addon->name,
        'addon_types' => $addon->price_type,
        'addon_capacity' => $addon->capacity ?? 0,
        'addon_is_quantity_based' => $addon->is_based_on_quantity ? 1 : 0,
        'addon_billing_cycle' => $addon->billing_cycle,
    ];
    // Read by the page scripts to find the fields of an add-on.
    $data = new \Illuminate\View\ComponentAttributeBag(array_filter([
        'data-addon-id' => $id,
        'data-section' => $section,
        'data-price-type' => $isNight ? 'per_night' : null,
        'data-billing-cycle' => $isItem ? $addon->billing_cycle : null,
    ]));
@endphp

<div class="accordion-item addon-item">
    <h4 class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $panel }}"
            aria-expanded="false" aria-controls="{{ $panel }}">
            <span>{{ $addon->name }}
                @if ($isItem && $addon->quantity)
                    <small>({{ $addon->quantity }} available)</small>
                @endif
            </span>
            <strong>₱{{ number_format($addon->base_price, 2) }} {{ $unit }}</strong>
        </button>
    </h4>
    <div id="{{ $panel }}" class="accordion-collapse collapse" data-bs-parent="#{{ $parent }}">
        <div class="accordion-body">
            @if ($addon->description)
                <p>{{ $addon->description }}</p>
            @endif

            @foreach ($values as $name => $value)
                <input type="hidden" name="{{ $field($name) }}[{{ $id }}]" value="{{ $value }}">
            @endforeach

            @if ($addon->is_based_on_quantity)
                <div>
                    <label for="addon_quantity-{{ $id }}{{ $suffix }}" class="form-label">
                        {{ $type === 'flat_rate' ? 'Quantity' : 'How many ' . ($isItem ? 'items' : $addon->name) }}
                    </label>
                    <input id="addon_quantity-{{ $id }}{{ $suffix }}" type="number" inputmode="numeric" {{ $data }}
                        @class(['form-control', 'addon-quantity', 'quantity-input' => !$section, 'per-night-quantity' => $isNight, 'per-item-quantity' => $isItem])
                        name="{{ $field('addon_quantity') }}[{{ $id }}]" value="0" min="0" step="1"
                        @if (!is_null($max)) max="{{ $max }}" @endif @disabled($isItem)>
                </div>
            @else
                @if ($isNight)
                    <input type="hidden" id="addon_quantity-{{ $id }}{{ $suffix }}" name="{{ $field('addon_quantity') }}[{{ $id }}]"
                        value="0" {{ $data }}>
                @endif
                <label class="choice">
                    <input type="checkbox" id="addon_checkbox-{{ $id }}{{ $suffix }}" name="{{ $field('addon_checkbox') }}[{{ $id }}]"
                        value="1" @class(['addon-checkbox', 'per-night-checkbox' => $isNight]) {{ $data }} @disabled($isItem)>
                    Include this {{ $isItem ? 'item' : 'addon' }}
                </label>
            @endif

            @if ($addon->billing_cycle === 'per_day')
                <div>
                    <p class="form-label">Select Date Range</p>
                    <div id="addon_calendar-{{ $id }}{{ $suffix }}" class="addon-calendar"></div>
                    @foreach (['addon_date_from', 'addon_date_to', 'addon_selected_dates'] as $name)
                        <input type="hidden" id="{{ $name }}-{{ $id }}{{ $suffix }}" name="{{ $field($name) }}[{{ $id }}]" value="">
                    @endforeach
                    <dl class="booking-dates" id="selected_dates_display-{{ $id }}{{ $suffix }}">
                        <div><dt>Selected range</dt><dd class="selected-dates-text">None</dd></div>
                        <div><dt>Days count</dt><dd class="days-count-text">0 days</dd></div>
                    </dl>
                </div>
                <div>
                    <label for="addon_nights-{{ $id }}{{ $suffix }}" class="form-label">How many days</label>
                    <input id="addon_nights-{{ $id }}{{ $suffix }}" type="number" readonly {{ $data->except('data-billing-cycle') }}
                        @class(['form-control', 'nights-input', 'per-night-nights' => $isNight])
                        name="{{ $field('addon_nights') }}[{{ $id }}]" value="0" min="0" step="1">
                </div>
            @else
                <input type="hidden" id="addon_nights-{{ $id }}{{ $suffix }}" name="{{ $field('addon_nights') }}[{{ $id }}]" value="1">
            @endif
        </div>
    </div>
</div>
