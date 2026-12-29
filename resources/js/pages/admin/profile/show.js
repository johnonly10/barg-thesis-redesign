import { page } from '@/utils/page-data';

document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML =
                    '<div class="loading-spinner me-2"></div>Processing...';
                submitBtn.disabled = true;
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 5000);
            }
        });
    });
    document.getElementById('phone_number').addEventListener('input', (e) => {
        let input = e.target.value;

        input = input.replace(/\D/g, '');
        if (!input.startsWith('9')) {
            input = '';
        } else if (input.length > 10) {
            input = input.slice(0, 10);
        }

        e.target.value = input;
    });
    const profileImage = document.getElementById('profile-image');
    const fileInput = document.getElementById('profile_image');
    const uploadStatus = document.getElementById('image-upload-status');
    const form = document.getElementById('profile-image-form');

    profileImage.addEventListener('click', function() {
        fileInput.click();
    });

    fileInput.addEventListener('change', function(e) {
        if (e.target.files && e.target.files[0]) {
            const file = e.target.files[0];

            const reader = new FileReader();
            reader.onload = function(e) {
                profileImage.src = e.target.result;
            };
            reader.readAsDataURL(file);

            uploadImage(file);
        }
    });

    function uploadImage(file) {
        const formData = new FormData();
        formData.append('profile_image', file);
        formData.append('_token', page.csrfToken);

        uploadStatus.style.display = 'block';
        uploadStatus.innerHTML =
            '<div class="alert alert-info"><i class="fas fa-spinner fa-spin"></i> Uploading image...</div>';

        fetch(page.adminProfileUpdateImageUrl, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    uploadStatus.innerHTML =
                        '<div class="alert alert-success"><i class="fas fa-check"></i> ' + data
                        .message + '</div>';
                    profileImage.src = data.image_url;

                    setTimeout(() => {
                        uploadStatus.style.display = 'none';
                    }, 3000);
                } else {
                    uploadStatus.innerHTML =
                        '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> Upload failed!</div>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                uploadStatus.innerHTML =
                    '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> Upload failed!</div>';
            });
    }
});
