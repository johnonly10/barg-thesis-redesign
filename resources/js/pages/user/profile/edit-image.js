import { notify } from '@/components/notify';

const input = document.getElementById('myFile');
const preview = document.getElementById('preview-img');
const current = preview.src;

function problemWith(file) {
    if (!['image/png', 'image/jpeg'].includes(file.type)) return 'Please select a valid image file (PNG, JPG, or JPEG).';

    return file.size > 2 * 1024 * 1024 ? 'File size must be less than 2MB.' : null;
}

input.addEventListener('change', () => {
    const [file] = input.files;
    const problem = file && problemWith(file);

    if (problem) {
        input.value = '';
        notify.error(problem);
    }

    preview.src = file && !problem ? URL.createObjectURL(file) : current;
});
