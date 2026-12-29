import { page } from '@/utils/page-data';

$(document).ready(function() {
    const amountInput = document.getElementById('amount_paid');
    const changeDisplay = document.getElementById('change_display');
    const total = parseFloat(page.orderTotal);


    // Single event listener for amount input
    if (amountInput && changeDisplay) {
        amountInput.addEventListener('input', function(e) {
            // Get raw value and remove commas
            let rawValue = this.value.replace(/,/g, '');

            // Convert to number
            const numericValue = parseFloat(rawValue) || 0;


            // Format with thousand separators
            if (numericValue > 0) {
                this.value = numericValue.toLocaleString('en-US');
            }

            // Calculate change
            const change = numericValue - total;

            changeDisplay.textContent = change >= 0 ?
                '₱' + change.toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }) :
                '₱0.00';

            // Remove validation error if amount is sufficient
            if (numericValue >= total) {
                $(amountInput).removeClass('is-invalid');
                const feedback = amountInput.nextElementSibling;
                if (feedback && feedback.classList.contains('invalid-feedback')) {
                    feedback.remove();
                }
            }
        });

        // Trigger on page load if there's a value
        if (amountInput.value) {
            amountInput.dispatchEvent(new Event('input'));
        }
    }

    // Payment form submission
    $('#payment-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const submitBtn = form.find('button[type="submit"]');

        // Disable button to prevent double submission
        submitBtn.prop('disabled', true).html(
            '<i class="fas fa-spinner fa-spin"></i> Processing...');

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(response) {
                toastr.clear();
                toastr.success(response.message, 'Success');

                // Show PDF download if container exists
                if ($('#pdf-download-container').length) {
                    $('#pdf-download-container').show();
                }

                // Reload after delay
                setTimeout(() => {
                    location.reload();
                }, 1500);
            },
            error: function(xhr) {
                // Re-enable button on error
                submitBtn.prop('disabled', false).html('Complete Payment');

                if (xhr.status === 422) {
                    const errors = xhr.responseJSON.errors;
                    if (errors.amount_paid) {
                        $('#amount_paid').addClass('is-invalid');
                        $('#amount_paid').next('.invalid-feedback').remove();
                        $('<div class="invalid-feedback">' + errors.amount_paid[0] +
                                '</div>')
                            .insertAfter('#amount_paid');
                    }
                } else {
                    toastr.clear();
                    toastr.error('Something went wrong. Please try again.', 'Error');
                }
            }
        });
    });

    // Cancel order form submission
    $('#cancel-order-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);

        $.ajax({
            url: form.attr('action'),
            method: form.attr('method'),
            data: form.serialize(),
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                $('#cancelReasonModal').modal('hide');
                toastr.success('Order cancelled successfully', 'Success');
                setTimeout(() => {
                    location.reload();
                }, 1500);
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    const errors = xhr.responseJSON.errors;
                    if (errors.canceled_reason) {
                        $('#canceled_reason').addClass('is-invalid');
                        $('#canceled_reason').next('.invalid-feedback').remove();
                        $('<div class="invalid-feedback">' + errors.canceled_reason[0] +
                                '</div>')
                            .insertAfter('#canceled_reason');
                    }
                } else {
                    toastr.error('Something went wrong. Please try again.', 'Error');
                }
            }
        });
    });

    // Cancel reason character limit
    $('#canceled_reason').on('input', function() {
        const maxLength = 255;
        const currentLength = $(this).val().length;

        if (currentLength > maxLength) {
            $(this).val($(this).val().substring(0, maxLength));
        }
    });
});
