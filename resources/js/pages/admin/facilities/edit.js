import { page } from '@/utils/page-data';
import { state } from '@/modules/facility-form/state';
import { setupFormValidation } from '@/modules/facility-form/validation';
import { setupRoomsManagement, renderRoomList } from '@/modules/facility-form/rooms';
import { setupPricingManagement, renderPriceList } from '@/modules/facility-form/pricing';
import { setupAddonsUi } from '@/modules/facility-form/addons';
import '@/modules/facility-form/visibility';
import '@/modules/facility-form/uploads';

state.showFacilityTypeFields = showFacilityTypeFields;

window.facilityFormConfig = {
    hasValidationErrors: page.hasValidationErrors,
    isEditMode: page.isEditMode,
    existingRooms: page.facilityAttributes,
    existingPrices: page.prices
};

$(document).ready(function() {
    initializeForm();
    setupRadioButtonHandlers();

    // Add form submission debug
    $('#facilityForm').on('submit', function(e) {
        const facilityType = $('#rentalType').val();
        if (facilityType === 'both') {

            // Check all facility_selection_both fields
            $('input[name="facility_selection_both"]').each(function(i, field) {
            });

            // Ensure we have at least one non-disabled field with a value
            const activeField = $('input[name="facility_selection_both"]:not([disabled])').first();
            const hiddenField = $('input[name="facility_selection_both"][type="hidden"]').first();


            // Emergency backup - ensure we have a value
            if (!activeField.val() && !hiddenField.val()) {
                const hasWholeCapacity = $('#roomCapacityWhole').val() !== '';
                const hasRooms = state.rooms && state.rooms.length > 0;

                let emergencyValue = '';
                if (hasWholeCapacity && !hasRooms) {
                    emergencyValue = 'whole';
                } else if (hasRooms) {
                    emergencyValue = 'room';
                }

                if (emergencyValue) {
                    // Remove existing hidden fields and create new one
                    $('input[name="facility_selection_both"][type="hidden"]').remove();
                    $(this).append(
                        `<input type="hidden" name="facility_selection_both" value="${emergencyValue}">`
                    );
                }
            }
        }
    });
});

function initializeForm() {

    if (window.facilityFormConfig && window.facilityFormConfig.isEditMode) {
        loadExistingData();
    }

    preserveFormData();
    setupFormValidation();
    setupRoomsManagement();
    setupPricingManagement();
    handleInitialUIState();
    setupAddonsUi();
}

function loadExistingData() {
    try {

        // Load rooms data
        let roomsRaw = $('#facilityAttributesJson').val();
        if (roomsRaw) {
            state.rooms = typeof roomsRaw === 'string' ? JSON.parse(roomsRaw) : roomsRaw;
            state.rooms = state.rooms.filter(room => room !== null && room !== undefined);


            // Check for whole_capacity in room data and populate field if empty
            const roomWithWholeCapacity = state.rooms.find(room => room.whole_capacity && room.whole_capacity > 0);
            const wholeCapacityField = $('#roomCapacityWhole');

            if (roomWithWholeCapacity && !wholeCapacityField.val()) {
                wholeCapacityField.val(roomWithWholeCapacity.whole_capacity);
            }
        }

        // Helper function to format date from database to yyyy-MM-dd
        function formatDateForInput(dateString) {
            if (!dateString) return '';

            // If already in correct format, return as-is
            if (/^\d{4}-\d{2}-\d{2}$/.test(dateString)) {
                return dateString;
            }

            // Parse ISO 8601 format and convert to yyyy-MM-dd
            try {
                const date = new Date(dateString);
                if (isNaN(date.getTime())) return '';

                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');

                return `${year}-${month}-${day}`;
            } catch (e) {
                console.error('Error formatting date:', dateString, e);
                return '';
            }
        }

        // Load prices data
        let pricesRaw = $('#pricesJson').val();
        if (pricesRaw) {
            state.prices = typeof pricesRaw === 'string' ? JSON.parse(pricesRaw) : pricesRaw;

            state.prices = state.prices.map(price => ({
                id: price.id || null,
                priceName: price.priceName || price.name || '',
                priceValue: price.priceValue || price.value || '',
                priceType: price.priceType || price.price_type || 'individual',
                isBasedOnDays: price.isBasedOnDays != null ? price.isBasedOnDays : (price
                    .is_based_on_days == 1 ? '1' : '0'),
                isThereAQuantity: price.isThereAQuantity != null ? price.isThereAQuantity : (price
                    .is_there_a_quantity == 1 ? '1' : '0'),
                isThisADiscount: price.isThisADiscount != null ? price.isThisADiscount : (price
                    .is_this_a_discount == 1 ? '1' : '0'),
                dateFrom: formatDateForInput(price.dateFrom || price.date_from || ''),
                dateTo: formatDateForInput(price.dateTo || price.date_to || '')
            }));

            if (state.prices.length > 0) {
                const firstPrice = state.prices[0];
                state.globalPriceSettings.isBasedOnDays = firstPrice.isBasedOnDays === '1';
                state.globalPriceSettings.isThereAQuantity = firstPrice.isThereAQuantity === '1';
                state.globalPriceSettings.dateFrom = firstPrice.dateFrom;
                state.globalPriceSettings.dateTo = firstPrice.dateTo;

                $('#isBasedOnDaysGlobal').prop('checked', state.globalPriceSettings.isBasedOnDays);
                $('#isThereAQuantityGlobal').prop('checked', state.globalPriceSettings.isThereAQuantity);

                if (state.globalPriceSettings.isBasedOnDays) {
                    $('#dateFieldsContainerGlobal').show();
                    $('#date_from_global').val(state.globalPriceSettings.dateFrom);
                    $('#date_to_global').val(state.globalPriceSettings.dateTo);
                }
            }
        }


    } catch (error) {
        console.error('Failed to parse room/price JSON:', error);
        state.rooms = [];
        state.prices = [];
    }
}

function preserveFormData() {
    // Only override with old data if there were validation errors
    if (window.facilityFormConfig && window.facilityFormConfig.hasValidationErrors) {
        const oldRooms = page.oldFacilityAttributesJson;
        if (oldRooms && oldRooms !== '[]') {
            try {
                state.rooms = JSON.parse(oldRooms);
            } catch (e) {
                console.error("Failed to parse old rooms data:", e);
            }
        }

        const oldPrices = page.oldPricesJson;
        if (oldPrices && oldPrices !== '[]') {
            try {
                state.prices = JSON.parse(oldPrices);
            } catch (e) {
                console.error("Failed to parse old prices data:", e);
            }
        }
    }

    const facilityType = $('#rentalType').val();
    if (facilityType) {
        showFacilityTypeFields(facilityType);
    }
}

function setupRadioButtonHandlers() {
    $('input[name="facility_selection_both"]').on('change', function() {
        const selectedValue = $(this).val();
        const hiddenField = $('input[name="facility_selection_both"][type="hidden"]');

        if (hiddenField.length > 0) {
            hiddenField.val(selectedValue);
        }

        if (selectedValue === 'whole') {
            $('#selectionContent').hide();
            $('#hideRoomBox').show();
            $('#dormitoryRooms').hide();
        } else if (selectedValue === 'room') {
            $('#selectionContent').hide();
            $('#hideRoomBox').hide();
            $('#dormitoryRooms').show();
        }
    });

    $('#rentalType').on('change', function() {
        const facilityType = $(this).val();
        showFacilityTypeFields(facilityType);
    });
}

function handleInitialUIState() {
    const facilityType = $('#rentalType').val();
    if (!facilityType) {
        resetToDefaultState();
        return;
    }

    $('#roomBox').show();
    $('#priceBox').show();

    if (facilityType === 'both' || facilityType === 'whole_place') {
        $('#discountBox').show();
    } else {
        $('#discountBox').hide();
    }

    if (facilityType === 'both') {
        handleBothTypeInitialization();
    } else if (facilityType === 'individual') {
        handleIndividualTypeInitialization();
    } else if (facilityType === 'whole_place') {
        handleWholePlaceTypeInitialization();
    }

    // if (facilityType === 'individual' || facilityType === 'both' || facilityType === 'whole_place') {
    // $('#isBasedOnDaysContainer, #isThereAQuantityContainer').show();
    // }

    renderRoomList();
    renderPriceList();
}

function handleBothTypeInitialization() {
    $('#selectionBothType').show();

    let hasWholeCapacity = $('#roomCapacityWhole').val() !== '';
    if (!hasWholeCapacity && window.facilityFormConfig && window.facilityFormConfig.isEditMode) {
        // Check if any existing room data has whole_capacity
        const existingRooms = window.facilityFormConfig.existingRooms || [];
        hasWholeCapacity = existingRooms.some(room => room.whole_capacity && room.whole_capacity > 0);

        if (hasWholeCapacity) {
            const wholeCapacityValue = existingRooms.find(room => room.whole_capacity && room.whole_capacity > 0)
                ?.whole_capacity;
            if (wholeCapacityValue) {
                $('#roomCapacityWhole').val(wholeCapacityValue);
            }
        }
    }
    const hasRooms = state.rooms.length > 0;
    const isEditMode = window.facilityFormConfig && window.facilityFormConfig.isEditMode;

    let selectedMode = $('input[name="facility_selection_both"]:checked').val();
    if (!selectedMode) {
        if (hasWholeCapacity && !hasRooms) {
            selectedMode = 'whole';
            $('#hasWholeCapacity').prop('checked', true);
        } else if (hasRooms && !hasWholeCapacity) {
            selectedMode = 'room';
            $('#hasRooms').prop('checked', true);
        } else if (hasRooms) {

            selectedMode = 'room';
            $('#hasRooms').prop('checked', true);
        }
    }
    if (isEditMode && selectedMode) {
        $('input[name="facility_selection_both"]').prop('disabled', true);
        $('input[name="facility_selection_both"][type="hidden"]').remove();

        $('#facilityForm').append(
            `<input type="hidden" name="facility_selection_both" value="${selectedMode}" id="hiddenFacilitySelection">`
        );

        if (!$('#edit-mode-notice').length) {
            $('#selectionBothType').append(`
        <small class="text-muted mt-2 d-block" id="edit-mode-notice">
            <i class="fas fa-info-circle me-1"></i>
            Selection is locked in edit mode to preserve facility structure.
        </small>
    `);
        }
    }
    if (selectedMode === 'whole') {
        $('#selectionContent').hide();
        $('#hideRoomBox').show();
        $('#dormitoryRooms').hide();
    } else if (selectedMode === 'room') {
        $('#selectionContent').hide();
        $('#hideRoomBox').hide();
        $('#dormitoryRooms').show();
    } else {
        // No selection made yet
        $('#selectionContent').show();
        $('#hideRoomBox').hide();
        $('#dormitoryRooms').hide();
    }
}

function handleIndividualTypeInitialization() {
    $('#selectionBothType').hide();
    $('#selectionContent').hide();
    $('#hideRoomBox').hide();
    $('#dormitoryRooms').show();
}

function handleWholePlaceTypeInitialization() {
    $('#selectionBothType').hide();
    $('#selectionContent').hide();
    $('#hideRoomBox').show();
    $('#dormitoryRooms').hide();
}

function showFacilityTypeFields(facilityType) {
    if (facilityType === 'both') {
        $('#selectionBothType').show();
        $('#roomBox').show();
        $('#priceBox').show();
        // $('#isBasedOnDaysContainer, #isThereAQuantityContainer').show();
        $('#discountBox').show();
        $('#addonBox').show();

        const hasWholeCapacity = $('#roomCapacityWhole').val() !== '';
        const hasRooms = state.rooms.length > 0;

        if (hasWholeCapacity) {
            $('#hasWholeCapacity').prop('checked', true);
            $('#selectionContent').hide();
            $('#hideRoomBox').show();
            $('#dormitoryRooms').hide();
            $('#addonBox').show();
        } else if (hasRooms) {
            $('#hasRooms').prop('checked', true);
            $('#selectionContent').hide();
            $('#hideRoomBox').hide();
            $('#dormitoryRooms').show();
            $('#addonBox').show();
        } else {
            $('#selectionContent').show();
            $('#hideRoomBox').hide();
            $('#dormitoryRooms').hide();
            $('#addonBox').hide();
        }

    } else if (facilityType === 'individual') {
        $('#selectionBothType').hide();
        $('#roomBox').show();
        $('#hideRoomBox').hide();
        $('#dormitoryRooms').show();
        $('#selectionContent').hide();
        $('#priceBox').show();
        $('#isBasedOnDaysContainer, #isThereAQuantityContainer').show();
        $('#discountBox').hide();
        $('#addonBox').show();
    } else if (facilityType === 'whole_place') {
        $('#selectionBothType').hide();
        $('#roomBox').show();
        $('#hideRoomBox').show();
        $('#dormitoryRooms').hide();
        $('#selectionContent').hide();
        $('#priceBox').show();
        $('#isBasedOnDaysContainer, #isThereAQuantityContainer').show();
        $('#discountBox').show();
        $('#addonBox').show();
    } else {
        $('#roomBox').hide();
        $('#priceBox').hide();
        $('#discountBox').hide();
        $('#addonBox').hide();
    }

    renderRoomList();
    renderPriceList();
}

function resetToDefaultState() {
    $('#roomBox').hide();
    $('#priceBox').hide();
    $('#selectionBothType').hide();
    $('#selectionContent').hide();
    $('#hideRoomBox').hide();
    $('#dormitoryRooms').hide();
    $('#isBasedOnDaysContainer, #isThereAQuantityContainer').hide();
    $('#discountBox').hide();
}
