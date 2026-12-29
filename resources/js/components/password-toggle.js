/** Eye buttons that show or hide a password: <button data-toggle-password="#field">. */
export function initPasswordToggles() {
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-toggle-password]');

        if (!button) return;

        const input = document.querySelector(button.dataset.togglePassword);
        const show = input.type === 'password';

        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.querySelector('i')?.classList.toggle('fa-eye', !show);
        button.querySelector('i')?.classList.toggle('fa-eye-slash', show);
    });
}
