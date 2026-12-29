/**
 * Values that a view hands to its script with the @pageData Blade directive.
 */
const blocks = [...document.querySelectorAll('script[data-page-data]')].map((element) => JSON.parse(element.textContent));

export const page = Object.assign({}, ...blocks);

/**
 * Join a value that several partials on the same page provide, such as the
 * add-ons of the shared and the whole booking.
 */
export function mergedPageData(key) {
    const values = blocks.map((block) => block[key]).filter(Boolean);

    if (values.some((value) => !Array.isArray(value))) {
        return Object.assign({}, ...values);
    }

    return [...new Set(values.flat())];
}
