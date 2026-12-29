const UNITS = [['d', 86400], ['h', 3600], ['m', 60], ['s', 1]];

/** Time left until a promotion ends. The prices themselves are always decided by the server. */
export function initCountdowns(root = document) {
    root.querySelectorAll('[data-countdown]').forEach((element) => {
        const end = new Date(element.dataset.countdown).getTime();
        const time = element.querySelector('[data-countdown-time]');

        function tick() {
            let left = Math.floor((end - Date.now()) / 1000);

            if (!element.isConnected) return clearInterval(timer);

            if (left <= 0) {
                clearInterval(timer);
                element.textContent = 'This promotion has ended.';
                return undefined;
            }

            time.textContent = UNITS.map(([name, size]) => {
                const count = Math.floor(left / size);

                left %= size;
                return `${String(count).padStart(2, '0')}${name}`;
            }).join(' ');
            time.hidden = false;
            return undefined;
        }

        const timer = setInterval(tick, 1000);
        tick();
    });
}
