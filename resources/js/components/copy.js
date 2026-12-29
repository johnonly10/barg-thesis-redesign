import { notify } from '@/components/notify';

/** Buttons with data-copy put that text on the clipboard. */
export function initCopyButtons() {
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-copy]');

        if (!button) return;

        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            notify('Copied to the clipboard.', 'success');
        } catch {
            notify(`Could not copy. Please select it yourself: ${button.dataset.copy}`, 'error');
        }
    });
}
