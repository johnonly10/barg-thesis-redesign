import { page } from '@/utils/page-data';

// Guests are sent to the login page after trying to send a message.
Swal.fire({
    icon: 'warning',
    title: "You Don't Have an Account!",
    text: page.message,
    confirmButtonText: 'Login',
}).then(() => {
    window.location.href = page.loginUrl;
});
