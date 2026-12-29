{{--
    Add-on button and dialog of a booking form.
    section: "shared" or "whole" on forms with both bookings; its fields are then grouped by that name.
    script:  page script that runs the dialog
    always:  render the dialog, and charge refundable fees, even without other add-ons
--}}
@props(['facility', 'script', 'section' => null, 'attributeId' => null, 'always' => false])
@inject('service', 'App\Services\User\Reservations\FacilityAddonOptionsService')

@php
    ['regular' => $regular, 'groups' => $groups, 'refundable' => $refundable, 'pageData' => $pageData]
        = $service->options($facility, $section, $attributeId);
    $suffix = $section ? "-{$section}" : '';
    $field = fn ($name) => $section ? "{$section}_addons[{$name}]" : $name;
    $types = [
        'per_unit' => ['Per Unit Add-ons', 'fa-calculator'],
        'per_night' => ['Per Night / Per Day Add-ons', 'fa-moon'],
        'per_item' => ['Per Item Add-ons', 'fa-cubes'],
        'flat_rate' => ['Fixed Price Add-ons', 'fa-tag'],
    ];
    $hasButton = $regular->isNotEmpty() || ($always && $refundable->isNotEmpty());
@endphp

@if ($hasButton)
    <x-booking.section icon="fa-plus-circle" title="Add-ons">
        <div class="d-none" id="selected-addons-display{{ $suffix }}"></div>
        <button type="button" class="btn btn-outline-primary w-100" data-bs-toggle="modal" data-bs-target="#addonsModal{{ $suffix }}">
            <i class="fa fa-plus" aria-hidden="true"></i> Select Add-ons
        </button>
    </x-booking.section>
@endif

@if ($regular->isNotEmpty() || $always)
    <div class="modal fade" id="addonsModal{{ $suffix }}" tabindex="-1" aria-labelledby="addonsModalLabel{{ $suffix }}" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="addonsModalLabel{{ $suffix }}">Select Add-ons</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @foreach ($types as $type => [$title, $icon])
                        @if ($groups->has($type))
                            <section class="addon-group">
                                <h3><i class="fa {{ $icon }}" aria-hidden="true"></i> {{ $title }}</h3>
                                <div class="accordion" id="{{ $type }}_addons{{ $suffix }}">
                                    @foreach ($groups[$type] as $addon)
                                        @include('user.facilities.partials.addon', ['parent' => $type . '_addons' . $suffix])
                                    @endforeach
                                </div>
                            </section>
                        @endif
                    @endforeach

                    @if ($regular->isEmpty())
                        <p>No add-ons are currently available for this facility.</p>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal"
                        @if ($section) onclick="saveAddonsChanges('{{ $section }}')" @endif>Save Changes</button>
                </div>

                @foreach ($refundable as $addon)
                    <input type="hidden" name="{{ $field('refundable_addon_ids') }}[]" value="{{ $addon->id }}">
                    <input type="hidden" name="{{ $field('refundable_addon_names') }}[{{ $addon->id }}]" value="{{ $addon->name }}">
                    <input type="hidden" name="{{ $field('refundable_addon_prices') }}[{{ $addon->id }}]" value="{{ $addon->base_price }}">
                @endforeach
            </div>
        </div>
    </div>
@endif

@push('scripts')
    @pageData($pageData + ['hasAnyAddons' => $hasButton])
@endpush

@pushOnce('scripts', $script)
    @vite($script)
@endPushOnce
