/** Name, type and size check of <x-form.file>. */
export function initFileFields() {
    document.querySelectorAll('[data-file-field]').forEach((field) => {
        const input = field.querySelector('input[type="file"]');
        const chosen = field.querySelector('.file-field__chosen');
        const allowed = input.accept.split(',').map((extension) => extension.trim().toLowerCase());
        const maxMb = Number(field.dataset.maxMb);

        function show(file) {
            chosen.hidden = !file;
            chosen.querySelector('span').textContent = file?.name ?? '';
        }

        function reject(title, text) {
            input.value = '';
            show(null);
            window.Swal.fire({ icon: 'error', title, text, confirmButtonText: 'OK' });
        }

        input.addEventListener('change', () => {
            const [file] = input.files;

            if (file && !allowed.some((extension) => file.name.toLowerCase().endsWith(extension))) {
                reject('Invalid File Type', `Please upload only ${allowed.join(', ').replaceAll('.', '').toUpperCase()} files`);
            } else if (file && file.size > maxMb * 1024 * 1024) {
                reject('File too large', `File size exceeds ${maxMb}MB limit`);
            } else {
                show(file);
            }
        });

        chosen.querySelector('button').addEventListener('click', () => {
            input.value = '';
            show(null);
            input.focus();
        });
    });
}
