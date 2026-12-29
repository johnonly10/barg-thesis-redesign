import { page } from '@/utils/page-data';

document.addEventListener('DOMContentLoaded', function() {
    // Initialize status elements
    initializeReservationStatusForm();
    initializeQualificationForms();
    initializeAddonPaymentForms();
});

function initializeReservationStatusForm() {
    const statusSelect = document.getElementById('status');
    const submitButton = document.getElementById('submit-button');
    const statusUpdateForm = document.getElementById('statusUpdateForm');
    const cancellationReasonTextarea = document.getElementById('cancellation_reason');
    const confirmCancelBtn = document.getElementById('confirmCancelBtn');
    const cancellationError = document.getElementById('cancellation-error');

    if (!statusSelect || !submitButton || !statusUpdateForm) {
        console.error('Required form elements not found');
        return;
    }

    const currentReservationStatus = statusSelect.dataset.currentStatus;
    const initialQualificationStatus = document.getElementById('initialQualificationStatus')?.value || 'pending';
    const hasQualifications =
        page.reservationQualificationApprovalsReservation;

    // Initialize Bootstrap modal
    const modalElement = document.getElementById('cancelReasonModal');
    const cancelModal = new bootstrap.Modal(modalElement);
    let pendingStatusChange = null;

    // Disable form if qualification is pending
    if (hasQualifications && initialQualificationStatus === 'pending') {
        statusSelect.disabled = true;
        submitButton.disabled = true;
        statusSelect.classList.add('disabled');
        submitButton.classList.add('disabled');
    }

    // Disable if reservation status is final
    if (['completed', 'canceled'].includes(currentReservationStatus)) {
        statusSelect.disabled = true;
        submitButton.disabled = true;
        statusSelect.classList.add('disabled');
        submitButton.classList.add('disabled');
    }

    // Handle status dropdown change - show modal for cancellation
    statusSelect.addEventListener('change', function(e) {
        const selectedStatus = this.value;
        const currentStatus = this.dataset.currentStatus;


        if (selectedStatus === 'canceled' && currentStatus !== 'canceled') {
            pendingStatusChange = selectedStatus;
            cancellationReasonTextarea.value = '';
            cancellationReasonTextarea.classList.remove('is-invalid');
            cancellationError.textContent = '';
            cancelModal.show();
            this.value = currentStatus; // Reset to current status
        }
    });

    if (confirmCancelBtn) {
        const newConfirmBtn = confirmCancelBtn.cloneNode(true);
        confirmCancelBtn.parentNode.replaceChild(newConfirmBtn, confirmCancelBtn);

        newConfirmBtn.addEventListener('click', function() {
            const cancellationReason = cancellationReasonTextarea.value.trim();


            // Validation
            if (!cancellationReason) {
                cancellationReasonTextarea.classList.add('is-invalid');
                cancellationError.textContent = 'Cancellation reason is required.';
                return;
            }

            if (cancellationReason.length > 500) {
                cancellationReasonTextarea.classList.add('is-invalid');
                cancellationError.textContent = 'Cancellation reason must not exceed 500 characters.';
                return;
            }

            // Close modal - compatible with Bootstrap 4 and 5
            try {
                // Try Bootstrap 5 method first
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    const bsModal = bootstrap.Modal.getInstance(modalElement);
                    if (bsModal) {
                        bsModal.hide();
                    } else {
                        cancelModal.hide();
                    }
                } else {
                    // Bootstrap 4 fallback
                    $(modalElement).modal('hide');
                }
            } catch (e) {
                cancelModal.hide();
            }

            // Submit after a short delay to ensure modal is closed
            setTimeout(() => {

                // Update select value
                statusSelect.value = 'canceled';

                // Disable button
                const originalButtonText = submitButton.textContent;
                submitButton.disabled = true;
                submitButton.textContent = 'Updating...';

                // Create form data
                const formData = new FormData();
                formData.append('_token', document.querySelector('meta[name="csrf-token"]')
                    .content);
                formData.append('_method', 'PATCH');
                formData.append('status', 'canceled');
                formData.append('cancellation_reason', cancellationReason);


                // Submit via fetch
                fetch(statusUpdateForm.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    })
                    .then(response => {
                        if (!response.ok) {
                            return response.json().then(errorData => {
                                console.error('Error response:', errorData);
                                throw new Error(errorData.error || errorData.message ||
                                    'Failed to cancel reservation');
                            });
                        }
                        return response.json();
                    })
                    .then(data => {

                        // Show success message
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: data.message || 'Reservation canceled successfully',
                            confirmButtonColor: '#3085d6',
                            timer: 2000
                        }).then(() => {
                            // Reload page to show updated status
                            location.reload();
                        });
                    })
                    .catch(error => {
                        console.error('Cancellation error:', error);

                        // Re-enable button
                        submitButton.disabled = false;
                        submitButton.textContent = originalButtonText;
                        statusSelect.value = statusSelect.dataset.currentStatus;

                        // Show error message
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: error.message ||
                                'Error canceling reservation. Please try again.',
                            confirmButtonColor: '#d33'
                        });
                    });
            }, 300);
        });
    }
    // Clear validation on input
    if (cancellationReasonTextarea) {
        cancellationReasonTextarea.addEventListener('input', function() {
            this.classList.remove('is-invalid');
            cancellationError.textContent = '';

            // Enforce max length
            if (this.value.length > 500) {
                this.value = this.value.substring(0, 500);
            }
        });
    }

    // Reset form when modal is closed without confirmation
    if (modalElement) {
        modalElement.addEventListener('hidden.bs.modal', function() {
            cancellationReasonTextarea.value = '';
            cancellationReasonTextarea.classList.remove('is-invalid');
            cancellationError.textContent = '';

            // Reset select to current status if cancellation wasn't confirmed
            if (statusSelect.value === 'canceled' && statusSelect.dataset.currentStatus !== 'canceled') {
                statusSelect.value = statusSelect.dataset.currentStatus;
            }

            pendingStatusChange = null;
        });
    }

    // Handle form submission for non-cancellation status changes
    statusUpdateForm.addEventListener('submit', function(e) {
        e.preventDefault();

        const selectedStatus = statusSelect.value;
        const currentStatus = statusSelect.dataset.currentStatus;


        // If changing to canceled, show modal first
        if (selectedStatus === 'canceled' && currentStatus !== 'canceled') {
            pendingStatusChange = selectedStatus;
            cancellationReasonTextarea.value = '';
            cancellationReasonTextarea.classList.remove('is-invalid');
            cancellationError.textContent = '';
            cancelModal.show();
            statusSelect.value = currentStatus;
            return;
        }

        // For other status changes, submit normally
        submitStatusUpdate(this, null);
    });

    // Submit status update function for non-cancellation changes
    function submitStatusUpdate(form, cancellationReason = null) {
        if (!submitButton || !statusSelect) {
            console.error('Required form elements not found');
            return;
        }

        if (submitButton.disabled) {
            return;
        }

        const originalButtonText = submitButton.textContent;
        submitButton.disabled = true;
        submitButton.textContent = 'Updating...';

        // Use FormData for better compatibility
        const formData = new FormData();
        formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);
        formData.append('_method', 'PATCH');
        formData.append('status', statusSelect.value);

        if (cancellationReason) {
            formData.append('cancellation_reason', cancellationReason);
        }


        fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    return response.json().then(errorData => {
                        console.error('Error response:', errorData);
                        throw new Error(errorData.error || errorData.message ||
                            'Failed to update status');
                    }).catch(err => {
                        if (err.message) throw err;
                        throw new Error('Server error occurred. Please check the logs.');
                    });
                }
                return response.json();
            })
            .then(data => {
                showAlert(form, 'success', data.message || 'Status updated successfully');
                updateReservationStatusBadge(data.new_status);
                statusSelect.dataset.currentStatus = data.new_status;
                updateReservationDropdown(data.new_status, data.available_next_statuses, submitButton,
                    originalButtonText);

                pendingStatusChange = null;
                setTimeout(() => {
                    location.reload();
                }, 1500);
            })
            .catch(error => {
                console.error('Status update error:', error);
                submitButton.disabled = false;
                submitButton.textContent = originalButtonText;
                showAlert(form, 'danger', error.message || 'Error updating status. Please try again.');
            });
    }
}
// FIXED: Qualification status update forms initialization
function initializeQualificationForms() {
    const qualificationForms = document.querySelectorAll('.qualification-status-form');

    if (qualificationForms.length > 0) {
        qualificationForms.forEach(form => {
            // Remove any existing listeners to prevent duplicates
            const newForm = form.cloneNode(true);
            form.parentNode.replaceChild(newForm, form);

            newForm.addEventListener('submit', function(e) {
                e.preventDefault();

                const qualificationId = this.dataset.qualificationId;
                const statusSelect = this.querySelector('.qualification-status-select');
                const updateBtn = this.querySelector('.qualification-update-btn');

                if (!statusSelect || !updateBtn) {
                    console.error('Required form elements not found');
                    return;
                }

                const newStatus = statusSelect.value;
                const currentStatus = this.dataset.currentStatus;
                const originalButtonText = updateBtn.innerHTML;

                // Prevent update if status hasn't changed
                if (newStatus === currentStatus) {
                    showAlert(this, 'info', 'Status is already ' + newStatus);
                    return;
                }

                statusSelect.disabled = true;
                updateBtn.disabled = true;
                updateBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';


                fetch(`/admin/facilities/reservations/qualification/${qualificationId}/status`, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                .content,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            status: newStatus
                        })
                    })
                    .then(response => {
                        if (!response.ok) {
                            return response.json().then(err => {
                                throw new Error(err.error ||
                                    'Network response was not ok');
                            });
                        }
                        return response.json();
                    })
                    .then(data => {

                        showAlert(this, 'success', data.message ||
                            'Qualification approval status updated successfully');

                        // Update the qualification status badge
                        updateQualificationStatusBadge(qualificationId, data
                            .qualification_status);

                        // Update the qualification form dropdown
                        statusSelect.value = data.qualification_status;
                        this.dataset.currentStatus = data.qualification_status;

                        // Update reservation form availability
                        updateReservationFormAvailability(
                            data.qualification_status,
                            data.current_reservation_status,
                            data.available_reservation_statuses,
                            data.can_update_reservation
                        );

                        // Disable qualification form if status is final
                        if (['approved', 'canceled'].includes(data.qualification_status)) {
                            statusSelect.disabled = true;
                            updateBtn.disabled = true;
                            updateBtn.innerHTML = 'Status Updated';

                            // Show lock message after a short delay
                            setTimeout(() => {
                                const lockDiv = document.createElement('div');
                                lockDiv.className = 'alert alert-info mt-2';
                                lockDiv.innerHTML =
                                    '<i class="fas fa-lock"></i> Status cannot be changed.';
                                this.parentNode.replaceChild(lockDiv, this);
                            }, 1000);
                        } else {
                            statusSelect.disabled = false;
                            updateBtn.disabled = false;
                            updateBtn.innerHTML = originalButtonText;
                        }
                    })
                    .catch(error => {
                        console.error('Error updating qualification status:', error);
                        statusSelect.disabled = false;
                        updateBtn.disabled = false;
                        updateBtn.innerHTML = originalButtonText;
                        showAlert(this, 'danger', error.message ||
                            'Error updating status. Please try again.');
                    });
            });
        });
    }
}

function updateQualificationStatusBadge(qualificationId, newStatus) {
    const statusBadge = document.querySelector(`[data-qualification-id="${qualificationId}"]`);
    if (statusBadge) {
        statusBadge.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
        statusBadge.classList.remove('bg-success', 'bg-primary', 'bg-danger', 'bg-secondary', 'bg-warning',
            'bg-info');
        const badgeClass = getQualificationStatusBadgeClass(newStatus);
        statusBadge.classList.add(badgeClass);
        statusBadge.dataset.currentQualificationStatus = newStatus;

    }
}

function updateReservationFormAvailability(qualificationStatus, currentReservationStatus,
    availableReservationStatuses, canUpdate) {
    const statusSelect = document.getElementById('status');
    const submitButton = document.getElementById('submit-button');
    const alertDiv = document.getElementById('reservation-status-alert');

    if (!statusSelect || !submitButton) {
        console.error('Reservation form elements not found');
        return;
    }


    // Don't change anything if reservation is already at final status
    if (['completed', 'canceled'].includes(currentReservationStatus)) {
        if (currentReservationStatus === 'canceled' && alertDiv) {
            alertDiv.className = 'alert alert-danger mb-3';
            alertDiv.innerHTML = `
        <i class="fas fa-exclamation-circle"></i>
        <strong>Reservation Canceled:</strong> This reservation has been canceled and cannot be changed.
    `;
        }
        return;
    }

    if (qualificationStatus === 'approved') {
        // Enable reservation status form
        statusSelect.disabled = false;
        submitButton.disabled = false;
        statusSelect.classList.remove('disabled');
        submitButton.classList.remove('disabled');
        submitButton.textContent = 'Update Status';

        // Update alert message
        if (alertDiv) {
            alertDiv.className = 'alert alert-success mb-3';
            alertDiv.innerHTML = `
        <i class="fas fa-check-circle"></i>
        <strong>Qualification Approved:</strong>
        ${getStatusTransitionMessage(currentReservationStatus)}
    `;
        }

        // Update dropdown options but keep current reservation status selected
        updateReservationDropdownOptions(currentReservationStatus, availableReservationStatuses, true);

    } else if (qualificationStatus === 'canceled') {
        // Update alert message
        if (alertDiv) {
            alertDiv.className = 'alert alert-warning mb-3';
            alertDiv.innerHTML = `
        <i class="fas fa-exclamation-triangle"></i>
        <strong>Note:</strong> User qualification was canceled. Only cancellation is allowed.
    `;
        }

        if (currentReservationStatus !== 'canceled' && canUpdate) {
            // Enable form but only show cancellation option
            statusSelect.disabled = false;
            submitButton.disabled = false;
            statusSelect.classList.remove('disabled');
            submitButton.classList.remove('disabled');
            submitButton.textContent = 'Update Status';

            updateReservationDropdownOptions(currentReservationStatus, ['canceled'], true);
        } else {
            // Already canceled or cannot update
            statusSelect.disabled = true;
            submitButton.disabled = true;
            statusSelect.classList.add('disabled');
            submitButton.classList.add('disabled');
        }

    } else if (qualificationStatus === 'pending') {
        // Disable reservation status form while qualification is pending
        statusSelect.disabled = true;
        submitButton.disabled = true;
        statusSelect.classList.add('disabled');
        submitButton.classList.add('disabled');
        submitButton.textContent = 'Awaiting Approval';

        // Update alert message
        if (alertDiv) {
            alertDiv.className = 'alert alert-info mb-3';
            alertDiv.innerHTML = `
        <i class="fas fa-info-circle"></i>
        <strong>Action Required:</strong> User qualification must be approved before reservation status can be updated.
        <br><small class="text-muted">Current qualification status: <strong>Pending Review</strong></small>
    `;
        }
    }
}

function updateReservationDropdownOptions(currentStatus, availableStatuses, keepCurrentSelection = true) {
    const statusSelect = document.getElementById('status');
    if (!statusSelect) return;


    // Store the currently selected value if we want to keep it
    const currentSelection = keepCurrentSelection ? statusSelect.value : currentStatus;

    // Clear existing options
    statusSelect.innerHTML = '';

    // Always add current status as first option (selected)
    const currentOption = document.createElement('option');
    currentOption.value = currentStatus;
    currentOption.textContent = currentStatus.charAt(0).toUpperCase() + currentStatus.slice(1) + ' (Current)';
    currentOption.selected = (currentSelection === currentStatus);
    statusSelect.appendChild(currentOption);

    // Add available transition options
    if (availableStatuses && availableStatuses.length > 0) {
        availableStatuses.forEach(status => {
            if (status !== currentStatus) {
                const option = document.createElement('option');
                option.value = status;
                option.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                option.selected = (currentSelection === status);
                statusSelect.appendChild(option);
            }
        });
    }

    // If no options available, show as final status
    if (!availableStatuses || availableStatuses.length === 0) {
        currentOption.textContent = currentStatus.charAt(0).toUpperCase() + currentStatus.slice(1) + ' (Final)';
        statusSelect.disabled = true;
        const submitButton = document.getElementById('submit-button');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.textContent = 'Cannot Change';
        }
    }
}

function updateReservationStatusBadge(newStatus) {
    const statusBadge = document.querySelector('.status-badge:not(.qualification-status-badge)');
    if (statusBadge) {
        statusBadge.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
        statusBadge.className = 'badge status-badge ' + getStatusBadgeClass(newStatus);
    }
}

function updateReservationDropdown(newStatus, availableNextStatuses, submitButton, originalButtonText) {
    const statusSelect = document.getElementById('status');

    statusSelect.innerHTML = '';

    if (newStatus === 'canceled' || newStatus === 'completed') {
        const option = document.createElement('option');
        option.value = newStatus;
        option.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1) + ' (Final)';
        option.selected = true;
        statusSelect.appendChild(option);
        statusSelect.disabled = true;
        submitButton.disabled = true;
        submitButton.textContent = 'Cannot Change';
    } else if (availableNextStatuses && availableNextStatuses.length > 0) {
        // Add current status as first option
        const currentOption = document.createElement('option');
        currentOption.value = newStatus;
        currentOption.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1) + ' (Current)';
        currentOption.selected = true;
        statusSelect.appendChild(currentOption);

        // Add available next statuses
        availableNextStatuses.forEach(status => {
            const option = document.createElement('option');
            option.value = status;
            option.textContent = status.charAt(0).toUpperCase() + status.slice(1);
            statusSelect.appendChild(option);
        });

        statusSelect.disabled = false;
        submitButton.disabled = false;
        submitButton.textContent = originalButtonText;
    } else {
        const option = document.createElement('option');
        option.value = newStatus;
        option.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1) + ' (Final)';
        option.selected = true;
        statusSelect.appendChild(option);
        statusSelect.disabled = true;
        submitButton.disabled = true;
        submitButton.textContent = 'Cannot Change';
    }
}

function showAlert(parentElement, type, message) {
    // Remove existing alerts
    const existingAlerts = parentElement.querySelectorAll('.alert');
    existingAlerts.forEach(alert => {
        if (alert.classList.contains('alert-success') || alert.classList.contains('alert-danger') || alert
            .classList.contains('alert-info')) {
            alert.remove();
        }
    });

    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} mt-3`;
    alertDiv.textContent = message;
    parentElement.parentNode.insertBefore(alertDiv, parentElement.nextSibling);

    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.remove();
        }
    }, 3000);
}

function getStatusBadgeClass(status) {
    switch (status) {
        case 'completed':
            return 'bg-success';
        case 'pending':
            return 'bg-primary';
        case 'canceled':
            return 'bg-danger';
        case 'reserved':
            return 'bg-warning';
        default:
            return 'bg-secondary';
    }
}

function getQualificationStatusBadgeClass(status) {
    switch (status) {
        case 'approved':
            return 'bg-success';
        case 'pending':
            return 'bg-primary';
        case 'canceled':
            return 'bg-danger';
        default:
            return 'bg-secondary';
    }
}

function getStatusTransitionMessage(currentStatus) {
    switch (currentStatus) {
        case 'pending':
            return 'Pending reservations can be changed to: Reserved, Completed, or Canceled.';
        case 'reserved':
            return 'Reserved reservations can be changed to: Completed or Canceled.';
        case 'completed':
            return 'Completed reservations can only be changed to: Canceled.';
        default:
            return 'Status transitions are now available.';
    }
}

// Initialize addon payment forms
function initializeAddonPaymentForms() {
    // Handle payment received input - calculate change
    document.querySelectorAll('.payment-received-input').forEach(function(input) {
        input.addEventListener('input', function() {
            calculateChange(this);
        });

        input.addEventListener('blur', function() {
            validatePaymentInput(this);
        });
    });

    // Handle status dropdown changes
    document.querySelectorAll('.addon-status-select').forEach(function(select) {
        select.addEventListener('change', handleAddonStatusChange);
    });

    // Handle form submissions
    document.querySelectorAll('.addon-payment-form').forEach(function(form) {
        form.addEventListener('submit', handleAddonPaymentSubmit);
    });
}

function calculateChange(input) {
    const addonPaymentId = input.getAttribute('data-addon-payment-id');
    const remainingBalance = parseFloat(input.getAttribute('data-remaining-balance')) || 0;
    const paymentReceived = parseFloat(input.value) || 0;

    const changeDisplay = document.querySelector('.change-display[data-addon-payment-id="' + addonPaymentId + '"]');
    const changeAmount = document.querySelector('.change-amount[data-addon-payment-id="' + addonPaymentId + '"]');

    if (paymentReceived > remainingBalance) {
        const change = paymentReceived - remainingBalance;
        if (changeDisplay && changeAmount) {
            changeAmount.textContent = '₱' + change.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            changeDisplay.style.display = 'block';
        }
    } else {
        if (changeDisplay) {
            changeDisplay.style.display = 'none';
        }
    }

    const remainingBalanceDisplay = document.querySelector('.remaining-balance-display-' + addonPaymentId);
    if (remainingBalanceDisplay) {
        const newRemaining = Math.max(0, remainingBalance - paymentReceived);
        remainingBalanceDisplay.value = newRemaining.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }
}

function validatePaymentInput(input) {
    const addonPaymentId = input.getAttribute('data-addon-payment-id');
    const paymentReceived = parseFloat(input.value) || 0;
    const errorDiv = document.querySelector('.invalid-feedback-custom[data-addon-payment-id="' + addonPaymentId +
        '"]');

    let isValid = true;
    let errorMessage = '';

    if (paymentReceived < 0) {
        isValid = false;
        errorMessage = 'Payment amount cannot be negative';
    }

    if (!isValid) {
        input.classList.add('is-invalid');
        input.style.borderColor = '#dc3545';
        if (errorDiv) {
            errorDiv.textContent = errorMessage;
            errorDiv.style.display = 'block';
        }
    } else {
        input.classList.remove('is-invalid');
        input.style.borderColor = '';
        if (errorDiv) {
            errorDiv.style.display = 'none';
        }
    }

    return isValid;
}

function handleAddonStatusChange(e) {
    const select = e.target;
    const addonPaymentId = select.getAttribute('data-addon-payment-id');
    const selectedStatus = select.value;
    const currentStatus = select.getAttribute('data-current-status');

    const paymentDetails = document.querySelector('.payment-details-section[data-addon-payment-id="' +
        addonPaymentId + '"]');

    if (paymentDetails) {
        if (selectedStatus === 'downpayment') {
            paymentDetails.style.display = 'block';
        } else {
            paymentDetails.style.display = 'none';
        }
    }

    const paymentInput = document.querySelector('.payment-received-input[data-addon-payment-id="' + addonPaymentId +
        '"]');

    if (paymentInput) {
        if (selectedStatus === 'downpayment') {
            paymentInput.removeAttribute('readonly');
            if (currentStatus === 'unpaid') {
                paymentInput.value = '0';
            }
        } else {
            paymentInput.setAttribute('readonly', 'readonly');
            paymentInput.value = '0';
            paymentInput.classList.remove('is-invalid');
            paymentInput.style.borderColor = '';

            const errorDiv = document.querySelector('.invalid-feedback-custom[data-addon-payment-id="' +
                addonPaymentId + '"]');
            if (errorDiv) {
                errorDiv.style.display = 'none';
            }

            const changeDisplay = document.querySelector('.change-display[data-addon-payment-id="' +
                addonPaymentId + '"]');
            if (changeDisplay) {
                changeDisplay.style.display = 'none';
            }
        }
    }
}

function handleAddonPaymentSubmit(e) {
    e.preventDefault();

    const form = e.target;
    const statusSelect = form.querySelector('.addon-status-select');
    const selectedStatus = statusSelect.value;
    const currentStatus = statusSelect.getAttribute('data-current-status');
    const paymentInput = form.querySelector('.payment-received-input');
    const paymentReceived = parseFloat(paymentInput.value) || 0;
    const currentDownpayment = parseFloat(form.getAttribute('data-current-downpayment')) || 0;
    const remainingBalance = parseFloat(form.getAttribute('data-remaining-balance')) || 0;
    const total = parseFloat(form.getAttribute('data-total'));
    const formAction = form.action;

    if (selectedStatus === 'downpayment') {
        const isValid = validatePaymentInput(paymentInput);

        if (!isValid) {
            Swal.fire({
                icon: 'error',
                title: 'Validation Error',
                text: 'Please fix the validation errors before submitting.',
                confirmButtonColor: '#d33'
            });
            return;
        }

        if (paymentReceived <= 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Invalid Payment',
                text: 'Please enter a payment amount greater than 0.',
                confirmButtonColor: '#3085d6'
            });
            paymentInput.focus();
            return;
        }
    }

    let confirmTitle = 'Update Addon Payment?';
    let confirmText = 'Are you sure you want to update this addon payment?';
    let confirmIcon = 'question';

    if (selectedStatus === 'forfeit') {
        confirmTitle = 'Mark as Forfeit?';
        confirmText = 'Are you sure you want to mark this as FORFEIT? This action will:\n\n' +
            '• Lock the addon payment status\n' +
            '• Automatically CANCEL the main reservation\n' +
            '• Update all related transactions to CANCELED\n\n' +
            'This action cannot be undone.';
        confirmIcon = 'warning';
    } else if (selectedStatus === 'paid') {
        if (currentStatus === 'unpaid') {
            confirmTitle = 'Mark as Paid?';
            confirmText =
                'Are you sure you want to mark this as PAID (full payment)? This action will lock the payment status.';
        } else if (currentStatus === 'downpayment') {
            confirmTitle = 'Mark as Paid?';
            confirmText = 'Are you sure you want to mark this as PAID? This action will lock the payment status.';
        }
        confirmIcon = 'success';
    } else if (selectedStatus === 'refunded') {
        confirmTitle = 'Refund Payment?';
        confirmText = 'Are you sure you want to REFUND this payment? This action will lock the payment status.';
        confirmIcon = 'warning';
    } else if (selectedStatus === 'downpayment' && paymentReceived > 0) {
        const newTotalPaid = currentDownpayment + Math.min(paymentReceived, remainingBalance);
        const newRemaining = Math.max(0, remainingBalance - paymentReceived);
        const change = Math.max(0, paymentReceived - remainingBalance);

        confirmTitle = 'Process Payment?';
        confirmText = 'Payment Received: ₱' + paymentReceived.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',') +
            '\n' +
            'Total Paid: ₱' + newTotalPaid.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',') + '\n' +
            'New Remaining Balance: ₱' + newRemaining.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');

        if (change > 0) {
            confirmText += '\n\nChange to Return: ₱' + change.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        }

        confirmIcon = 'info';
    }

    Swal.fire({
        title: confirmTitle,
        text: confirmText,
        icon: confirmIcon,
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, proceed',
        cancelButtonText: 'Cancel',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Processing...',
                text: 'Please wait while we update the payment.',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            const formData = new FormData();
            formData.append('_method', 'PUT');
            formData.append('status', selectedStatus);
            if (selectedStatus === 'downpayment') {
                formData.append('payment_received', paymentReceived);
            }

            fetch(formAction, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                            'content'),
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        return response.json().then(err => {
                            throw err;
                        });
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        if (data.reservation_status_changed && data.new_reservation_status ===
                            'canceled') {
                            updateReservationStatusUIOnForfeit();

                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                html: `<div style="text-align: left;">
                            <p><strong>${data.message}</strong></p>
                            <hr>
                            <p style="color: #dc3545; font-weight: 600;">
                                <i class="fas fa-exclamation-circle"></i>
                                Main Reservation Status Updated
                            </p>
                            <p>The reservation has been automatically canceled due to the forfeit status.</p>
                            <p><small class="text-muted">The page will refresh to show all changes.</small></p>
                        </div>`,
                                confirmButtonColor: '#3085d6',
                                confirmButtonText: 'Okay, Refresh Page'
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: data.message,
                                confirmButtonColor: '#3085d6',
                                timer: 3000
                            }).then(() => {
                                window.location.reload();
                            });
                        }
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Update Failed',
                            text: data.message ||
                                'An error occurred while updating the payment.',
                            confirmButtonColor: '#d33'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);

                    if (error.errors) {
                        let errorMessages = Object.values(error.errors).flat().join('\n');
                        Swal.fire({
                            icon: 'error',
                            title: 'Validation Error',
                            text: errorMessages,
                            confirmButtonColor: '#d33'
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: error.message ? 'Error' : 'Network Error',
                            text: error.message ||
                                'An error occurred while processing your request. Please try again.',
                            confirmButtonColor: '#d33'
                        });
                    }
                });
        }
    });
}

function updateReservationStatusUIOnForfeit() {

    // 1. Update the main reservation status badge
    const mainStatusBadge = document.querySelector('.status-badge:not(.qualification-status-badge)');
    if (mainStatusBadge) {
        mainStatusBadge.textContent = 'Canceled';
        mainStatusBadge.className = 'badge status-badge bg-danger';
    }

    // 2. Update the status dropdown
    const statusSelect = document.getElementById('status');
    if (statusSelect) {
        statusSelect.innerHTML = '';
        const option = document.createElement('option');
        option.value = 'canceled';
        option.textContent = 'Canceled (Final)';
        option.selected = true;
        statusSelect.appendChild(option);

        statusSelect.disabled = true;
        statusSelect.classList.add('disabled');
        statusSelect.dataset.currentStatus = 'canceled';
    }

    // 3. Update the submit button
    const submitButton = document.getElementById('submit-button');
    if (submitButton) {
        submitButton.disabled = true;
        submitButton.classList.add('disabled');
        submitButton.textContent = 'Cannot Change';
    }

    // 4. Update the alert message
    const alertDiv = document.getElementById('reservation-status-alert');
    if (alertDiv) {
        alertDiv.className = 'alert alert-danger mb-3';
        alertDiv.innerHTML = `
    <i class="fas fa-exclamation-circle"></i>
    <strong>Reservation Canceled:</strong> This reservation was automatically canceled due to addon payment forfeit. Status is now locked and cannot be changed.
`;
    }

    // 5. Add visual indicator
    const updateReservationSection = document.querySelector('.wg-box.mt-5:has(#statusUpdateForm)');
    if (updateReservationSection) {
        updateReservationSection.style.border = '2px solid #dc3545';
        updateReservationSection.style.backgroundColor = '#fff5f5';

        setTimeout(() => {
            updateReservationSection.style.transition = 'all 0.3s ease';
        }, 100);
    }

}

// Listen for custom qualification status change events
document.addEventListener('qualificationStatusChanged', function(e) {
    const qualificationId = e.detail.qualificationId;
    const newStatus = e.detail.newStatus;

    updateQualificationStatusBadge(qualificationId, newStatus);

    const form = document.querySelector(`form[data-qualification-id="${qualificationId}"]`);
    if (form) {
        const lockDiv = document.createElement('div');
        lockDiv.className = 'alert alert-info mt-2';
        lockDiv.innerHTML = '<i class="fas fa-lock"></i> Status cannot be changed.';
        form.parentNode.replaceChild(lockDiv, form);
    }
});
