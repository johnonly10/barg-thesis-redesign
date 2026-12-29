import { escapeHtml } from '@/utils/html';

/** Short message in the corner of the screen. Type: success, error, warning or info. */
export function notify(message, type = 'info', timeOut = 4000) {
    window.toastr[type](escapeHtml(message), '', { timeOut });
}
