/** Run a function only after calls to it have stopped for `wait` milliseconds. */
export function debounce(callback, wait = 500) {
    let timer;

    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => callback(...args), wait);
    };
}
