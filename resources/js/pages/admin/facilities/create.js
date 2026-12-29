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
});

function initializeForm() {
    preserveFormData();
    setupFormValidation();
    setupRoomsManagement();
    setupPricingManagement();
    setupAddonsUi();
}

function preserveFormData() {
    const oldRooms = page.oldFacilityAttributesJson;
    if (oldRooms && oldRooms !== '[]') {
        try {
            state.rooms = JSON.parse(oldRooms);
        } catch (e) {
            state.rooms = [];
        }
    }

    const oldPrices = page.oldPricesJson;
    if (oldPrices && oldPrices !== '[]') {
        try {
            state.prices = JSON.parse(oldPrices);
        } catch (e) {
            state.prices = [];
        }
    }

    const facilityType = $('#rentalType').val();
    if (facilityType) {
        showFacilityTypeFields(facilityType);
    }

    // Show price and room control options
    if (facilityType && (facilityType === 'individual' || facilityType === 'both')) {
        $('#isBasedOnDaysContainer, #isThereAQuantityContainer').show();
    }

    renderRoomList();
    renderPriceList();
}

function showFacilityTypeFields(facilityType) {
    if (facilityType === 'both') {
        $('#selectionBothType').show();
        $('#roomBox').show();
        $('#priceBox').show();
        $('#hideRoomBox').hide();
        $('#dormitoryRooms').hide();
        $('#selectionContent').show();
        // $('#isBasedOnDaysContainer, #isThereAQuantityContainer').show();
        $('#discountBox').show();
        $('#addonBox').show();
    } else if (facilityType === 'individual') {
        $('#selectionBothType').hide();
        $('#roomBox').show();
        $('#hideRoomBox').hide();
        $('#dormitoryRooms').show();
        $('#selectionContent').hide();
        $('#priceBox').show();
        $('#discountBox').hide();
        $('#addonBox').show();
        // $('#isBasedOnDaysContainer, #isThereAQuantityContainer').show();
    } else if (facilityType === 'whole_place') {
        $('#selectionBothType').hide();
        $('#roomBox').show();
        $('#hideRoomBox').show();
        $('#dormitoryRooms').hide();
        $('#selectionContent').hide();
        $('#priceBox').show();
        // $('#isBasedOnDaysContainer, #isThereAQuantityContainer').show();
        $('#addonBox').show();
        $('#discountBox').show();
    } else {
        $('#roomBox').hide();
        $('#priceBox').hide();
        $('#discountBox').hide();
        $('#addonBox').hide();
    }
}
