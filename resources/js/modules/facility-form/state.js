/**
 * Rooms and prices of the facility that is being created or edited. They are
 * submitted as JSON, so every part of the form works on this one copy.
 */
export const state = {
    // Set by the page, because creating and editing show the fields differently.
    showFacilityTypeFields: () => {},

    rooms: [],
    prices: [],
    roomEditMode: false,
    roomEditIndex: -1,
    bulkRoomPreview: [],
    priceEditMode: false,
    priceEditIndex: -1,
    globalPriceSettings: {
        isBasedOnDays: false,
        isThereAQuantity: false,
        dateFrom: '',
        dateTo: '',
    },
};
