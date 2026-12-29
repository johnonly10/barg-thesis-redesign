import { page } from '@/utils/page-data';

// Shared by the calendar, price and validation scripts of this booking form.
window.facilityData = {
    facility: page.facility,
    availabilities: page.availabilities,
    facilityAttributes: page.facilityAttributes,
    wholeAttr: page.wholeAttr,
    authUserType: page.authUserType
};
