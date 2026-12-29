import { debounce } from '@/utils/debounce';

/** Submit a search form while the user types, from two characters on or when it is cleared. */
export function autoSubmitSearch(selector = 'input[name="search"]') {
    document.querySelectorAll(selector).forEach((input) => {
        input.addEventListener('input', debounce(() => {
            if (input.value.trim().length !== 1) input.form.submit();
        }));
    });
}
