import { page } from '@/utils/page-data';

// Shown when ordering or reserving was stopped because the profile is incomplete.
Swal.fire({
    title: 'Incomplete Profile',
    text: page.flashMessage,
    icon: 'warning',
    confirmButtonText: 'Complete Profile',
}).then(({ isConfirmed }) => {
    if (isConfirmed) window.location.href = page.editUrl;
});
