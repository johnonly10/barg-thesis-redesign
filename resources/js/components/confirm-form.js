import { escapeHtml, capitalize } from '@/utils/html';

const ACTIONS = {
    archive: {
        button: 'Yes, archive it',
        busy: 'Archiving…',
        note: (noun) => `The ${noun} will be hidden from the main list. It can be restored later.`,
    },
    restore: {
        button: 'Yes, restore it',
        busy: 'Restoring…',
        note: (noun) => `The ${noun} will be active and visible in the main list again.`,
        icon: 'question',
    },
    delete: {
        button: 'Yes, delete it',
        busy: 'Deleting…',
        note: () => 'This action cannot be undone.',
        danger: true,
    },
};

const NAME = '.name, .mobile-card-title, [data-item-name]';

/** Ask before an action. Resolves to true when the user agrees. */
export async function confirmAction({ action, noun, name = '', note }) {
    const settings = ACTIONS[action];
    const subject = name ? `<strong>${escapeHtml(name)}</strong><br>` : '';

    const { isConfirmed } = await window.Swal.fire({
        icon: settings.icon ?? 'warning',
        title: `${capitalize(action)} this ${noun}?`,
        html: `${subject}${escapeHtml(note ?? settings.note(noun))}`,
        showCancelButton: true,
        confirmButtonText: settings.button,
        cancelButtonText: 'Cancel',
        focusCancel: true,
        reverseButtons: true,
        customClass: { confirmButton: settings.danger ? 'swal2-danger' : '' },
    });

    return isConfirmed;
}

function showBusy(action) {
    window.Swal.fire({
        title: ACTIONS[action].busy,
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        didOpen: () => window.Swal.showLoading(),
    });
}

/**
 * Ask for confirmation before the form around a button is submitted.
 * The listener is delegated, so it also works for rows loaded later.
 *
 * @param {string} selector buttons that need a confirmation
 * @param {object} options action (archive, restore, delete), noun, and optionally
 *                         note and submit(form), which replaces the normal submit
 */
export function confirmForm(selector, { submit, ...options }) {
    document.addEventListener('click', async (event) => {
        const trigger = event.target.closest(selector);
        const form = trigger?.closest('form') ?? document.getElementById(trigger?.dataset.form);

        if (!form) return;

        event.preventDefault();

        const name = trigger.closest('tr, .mobile-card, .card')?.querySelector(NAME)?.textContent.trim();

        if (!(await confirmAction({ ...options, name }))) return;

        if (submit) {
            submit(form, trigger);
        } else {
            showBusy(options.action);
            form.submit();
        }
    });
}
