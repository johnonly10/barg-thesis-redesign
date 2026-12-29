{{-- Dialog with the prices that are booked for a number of persons, and the list of the chosen ones. --}}
@props(['prices', 'modalId', 'displayId', 'handler', 'save', 'capacity' => null])

<x-booking.section icon="fa-user-tag" title="Client Type">
    <div class="client-types" id="{{ $displayId }}" style="display: none"></div>
    <button type="button" class="btn btn-outline-primary w-100" data-bs-toggle="modal" data-bs-target="#{{ $modalId }}">
        <i class="fa fa-user-tag" aria-hidden="true"></i> Select Client Types and Quantities
    </button>
</x-booking.section>

<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="{{ $modalId }}Label">Select Client Types and Quantities</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <div>Maximum capacity for this facility: <strong class="capacity-value">{{ $capacity }}</strong> persons</div>
                </div>
                @foreach ($prices as $price)
                    <x-booking.quantity-price :price="$price" :max="$capacity" :handler="$handler" />
                @endforeach
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal" onclick="{{ $save }}">Save Changes</button>
            </div>
        </div>
    </div>
</div>
