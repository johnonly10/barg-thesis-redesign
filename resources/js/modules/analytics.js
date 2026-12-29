const KEY = 'analytics-consent';

function loadScript(src) {
    const script = document.createElement('script');

    script.async = true;
    script.src = src;
    document.head.append(script);
}

function start({ ga4, clarity, events }) {
    if (ga4) {
        window.dataLayer = window.dataLayer ?? [];
        // Google reads the arguments object itself, an array is ignored.
        window.gtag = function gtag() { window.dataLayer.push(arguments); };
        window.gtag('js', new Date());
        window.gtag('config', ga4);
        events.forEach(({ name, details }) => window.gtag('event', name, details));
        loadScript(`https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(ga4)}`);
    }

    if (clarity) {
        window.clarity = window.clarity ?? function queue() { (window.clarity.q = window.clarity.q ?? []).push(arguments); };
        loadScript(`https://www.clarity.ms/tag/${encodeURIComponent(clarity)}`);
    }
}

/** Google Analytics and Clarity, only when they are configured and the visitor agreed. */
export function initAnalytics() {
    const element = document.querySelector('#analyticsData');

    if (!element) return;

    const data = JSON.parse(element.textContent);
    const banner = document.querySelector('#consent');
    const choice = localStorage.getItem(KEY);

    if (choice === 'yes') start(data);

    banner.hidden = choice !== null;
    banner.addEventListener('click', ({ target }) => {
        if (!target.dataset.consent) return;

        localStorage.setItem(KEY, target.dataset.consent);
        banner.hidden = true;
        if (target.dataset.consent === 'yes') start(data);
    });
}
