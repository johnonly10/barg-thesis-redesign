document.addEventListener('DOMContentLoaded', function() {
    // Form elements
    const userTypeSelection = document.getElementById('user-type-selection');
    const userForm = document.getElementById('user-form');
    const adminForm = document.getElementById('admin-form');
    const selectUserBtn = document.getElementById('select-user');
    const selectAdminBtn = document.getElementById('select-admin');
    const backToSelectionUserBtn = document.getElementById('back-to-selection-user');
    const backToSelectionAdminBtn = document.getElementById('back-to-selection-admin');
    const pageTitle = document.getElementById('page-title');
    const breadcrumbTitle = document.getElementById('breadcrumb-title');

    // User form specific elements
    const emailInput = document.querySelector('#user-form input[name="email"]');
    const nameInput = document.querySelector('#user-form input[name="name"]');
    const phoneInput = document.querySelector('#user-form input[name="phone_number"]');
    const roleSelect = document.getElementById('roleSelect');
    const yearLevelSelect = document.getElementById('yearLevel');
    const yearLevelFieldset = document.getElementById('yearLevelFieldset');
    const collegeFieldset = document.getElementById('collegeFieldset');
    const courseFieldset = document.getElementById('courseFieldset');
    const positionFieldset = document.getElementById('positionFieldset');
    const collegeSelect = document.getElementById('college_id');
    const courseSelect = document.getElementById('course_id');
    const positionInput = document.getElementById('positionInput');
    const saveUserBtn = userForm.querySelector('button[type="submit"]');

    // Admin form specific elements
    const adminEmailInput = document.querySelector('#admin-form input[name="email"]');
    const adminNameInput = document.querySelector('#admin-form input[name="name"]');
    const adminPhoneInput = document.querySelector('#admin-form input[name="phone_number"]');
    const adminSexInputs = document.querySelectorAll('#admin-form input[name="sex"]');
    const saveAdminBtn = adminForm.querySelector('button[type="submit"]');
    const adminPositionInput = document.querySelector('#admin-form input[name="position"]');

    // Show user form
    selectUserBtn.addEventListener('click', function() {
        userTypeSelection.style.display = 'none';
        userForm.style.display = 'block';
        adminForm.style.display = 'none';
        pageTitle.textContent = 'Add User';
        breadcrumbTitle.textContent = 'Add User';
        validateUserForm();
    });

    // Show admin form
    selectAdminBtn.addEventListener('click', function() {
        userTypeSelection.style.display = 'none';
        userForm.style.display = 'none';
        adminForm.style.display = 'block';
        pageTitle.textContent = 'Add Admin';
        breadcrumbTitle.textContent = 'Add Admin';
        validateAdminForm();
    });

    // Back to selection from user form
    backToSelectionUserBtn.addEventListener('click', function() {
        userTypeSelection.style.display = 'block';
        userForm.style.display = 'none';
        adminForm.style.display = 'none';
        pageTitle.textContent = 'Add User';
        breadcrumbTitle.textContent = 'Add User';
        // Reset user form
        userForm.reset();
        resetStudentFields();
    });

    // Back to selection from admin form
    backToSelectionAdminBtn.addEventListener('click', function() {
        userTypeSelection.style.display = 'block';
        userForm.style.display = 'none';
        adminForm.style.display = 'none';
        pageTitle.textContent = 'Add User';
        breadcrumbTitle.textContent = 'Add User';
        // Reset admin form
        adminForm.reset();
    });

    // User Form Logic
    if (emailInput && userForm) {
        // Email Validation for "@cvsu.edu.ph" Domain
        userForm.addEventListener('submit', function(e) {
            const emailValue = emailInput.value;
            const emailDomain = '@cvsu.edu.ph';
            if (!emailValue.endsWith(emailDomain)) {
                e.preventDefault();
                alert('The email must be a @cvsu.edu.ph email.');
            }
        });
    }

    if (adminEmailInput && adminForm) {
        adminForm.addEventListener('submit', function(e) {
            const emailValue = adminEmailInput.value;
            const emailDomain = '@cvsu.edu.ph';
            if (!emailValue.endsWith(emailDomain)) {
                e.preventDefault();
                alert('The email must be a @cvsu.edu.ph email.');
            }
        });
    }
    // Role change handler
    if (roleSelect) {
        roleSelect.addEventListener('change', function() {
            const positionFieldset = document.getElementById('positionFieldset');
            const positionInput = document.getElementById('positionInput');

            if (this.value === 'student') {
                yearLevelFieldset.style.display = 'block';
                collegeFieldset.style.display = 'block';
                courseFieldset.style.display = 'block';
                positionFieldset.style.display = 'none';

                yearLevelSelect.required = true;
                collegeSelect.required = true;
                courseSelect.required = true;
                positionInput.required = false;
                positionInput.value = '';
            } else if (this.value === 'employee') {
                yearLevelFieldset.style.display = 'none';
                collegeFieldset.style.display = 'none';
                courseFieldset.style.display = 'none';
                positionFieldset.style.display = 'block';

                yearLevelSelect.required = false;
                collegeSelect.required = false;
                courseSelect.required = false;
                positionInput.required = true;

                yearLevelSelect.value = '';
                collegeSelect.value = '';
                courseSelect.value = '';
            } else { // non-employee
                yearLevelFieldset.style.display = 'none';
                collegeFieldset.style.display = 'none';
                courseFieldset.style.display = 'none';
                positionFieldset.style.display = 'none';

                yearLevelSelect.required = false;
                collegeSelect.required = false;
                courseSelect.required = false;
                positionInput.required = false;

                yearLevelSelect.value = '';
                collegeSelect.value = '';
                courseSelect.value = '';
                positionInput.value = '';
            }
            validateUserForm();
        });

        // Trigger change event on page load
        roleSelect.dispatchEvent(new Event('change'));
    }

    // College change handler - filter courses
    if (collegeSelect && courseSelect) {
        collegeSelect.addEventListener('change', function() {
            const collegeId = this.value;
            const courseOptions = courseSelect.querySelectorAll('option');

            // Show all options initially
            courseOptions.forEach(option => {
                option.style.display = 'block';
            });

            // Hide options that don't belong to the selected college
            if (collegeId) {
                courseOptions.forEach(option => {
                    if (option.value && option.dataset.college !== collegeId) {
                        option.style.display = 'none';
                    }
                });

                // Reset course selection
                courseSelect.value = '';
            }
            validateUserForm();
        });
    }

    // Phone number formatting for both forms
    const phoneInputs = document.querySelectorAll('input[name="phone_number"]');
    phoneInputs.forEach(function(input) {
        input.addEventListener('input', function() {
            let value = this.value.replace(/\D/g, '');

            if (value && !value.startsWith('9')) {
                value = '9' + value.substring(1);
            }

            if (value.length > 10) {
                value = value.substring(0, 10);
            }

            this.value = value;

            // Validate form after phone input
            if (this.closest('#user-form')) {
                validateUserForm();
            } else if (this.closest('#admin-form')) {
                validateAdminForm();
            }
        });
    });

    // Add event listeners for form validation
    if (nameInput) {
        nameInput.addEventListener('input', validateUserForm);
    }

    if (emailInput) {
        emailInput.addEventListener('input', validateUserForm);
    }

    if (yearLevelSelect) {
        yearLevelSelect.addEventListener('change', validateUserForm);
    }

    if (collegeSelect) {
        collegeSelect.addEventListener('change', validateUserForm);
    }

    if (courseSelect) {
        courseSelect.addEventListener('change', validateUserForm);
    }

    if (positionInput) {
        positionInput.addEventListener('input', validateUserForm);
    }

    // Admin form validation listeners
    if (adminNameInput) {
        adminNameInput.addEventListener('input', validateAdminForm);
    }

    if (adminEmailInput) {
        adminEmailInput.addEventListener('input', validateAdminForm);
    }

    if (adminSexInputs) {
        adminSexInputs.forEach(input => {
            input.addEventListener('change', validateAdminForm);
        });
    }

    if (adminPositionInput) {
        adminPositionInput.addEventListener('input', validateAdminForm);
    }


    function validateUserForm() {
        if (!saveUserBtn) return;

        const name = nameInput ? nameInput.value.trim() : '';
        const email = emailInput ? emailInput.value.trim() : '';
        const phone = phoneInput ? phoneInput.value.trim() : '';
        const role = roleSelect ? roleSelect.value : '';
        const yearLevel = yearLevelSelect ? yearLevelSelect.value : '';
        const college = collegeSelect ? collegeSelect.value : '';
        const course = courseSelect ? courseSelect.value : '';
        const position = positionInput ? positionInput.value.trim() : '';


        let isValid = true;

        // Basic validation for all roles
        if (!name || !email) {
            isValid = false;
        }

        // Phone validation (must be exactly 10 digits if provided)
        if (phone && phone.length !== 10) {
            isValid = false;
        }

        // Additional validation for students
        if (role === 'student') {
            if (!yearLevel || !college || !course) {
                isValid = false;
            }
        }

        // Additional validation for employees
        if (role === 'employee') {
            if (!position) {
                isValid = false;
            }
        }

        saveUserBtn.disabled = !isValid;

        // Update button style based on validation
        if (isValid) {
            saveUserBtn.classList.remove('disabled');
            saveUserBtn.style.opacity = '1';
            saveUserBtn.style.cursor = 'pointer';
        } else {
            saveUserBtn.classList.add('disabled');
            saveUserBtn.style.opacity = '0.6';
            saveUserBtn.style.cursor = 'not-allowed';
        }

        return isValid;
    }

    function validateAdminForm() {
        if (!saveAdminBtn) return;

        const name = adminNameInput ? adminNameInput.value.trim() : '';
        const email = adminEmailInput ? adminEmailInput.value.trim() : '';
        const phone = adminPhoneInput ? adminPhoneInput.value.trim() : '';
        const position = adminPositionInput ? adminPositionInput.value.trim() : '';

        // Check if at least one sex option is selected
        let sexSelected = false;
        if (adminSexInputs) {
            sexSelected = Array.from(adminSexInputs).some(input => input.checked);
        }

        let isValid = true;

        // Basic validation for admin
        if (!name || !email || !sexSelected || !position) {
            isValid = false;
        }

        // Phone validation (must be exactly 10 digits if provided)
        if (phone && phone.length !== 10) {
            isValid = false;
        }

        if (adminPositionInput) {
            adminPositionInput.addEventListener('input', validateAdminForm);
        }
        saveAdminBtn.disabled = !isValid;

        // Update button style based on validation
        if (isValid) {
            saveAdminBtn.classList.remove('disabled');
            saveAdminBtn.style.opacity = '1';
            saveAdminBtn.style.cursor = 'pointer';
        } else {
            saveAdminBtn.classList.add('disabled');
            saveAdminBtn.style.opacity = '0.6';
            saveAdminBtn.style.cursor = 'not-allowed';
        }

        return isValid;
    }

    function resetStudentFields() {
        if (yearLevelSelect) yearLevelSelect.value = '';
        if (collegeSelect) collegeSelect.value = '';
        if (courseSelect) courseSelect.value = '';
        if (positionInput) positionInput.value = '';
        if (yearLevelSelect) yearLevelSelect.required = false;
        if (collegeSelect) collegeSelect.required = false;
        if (courseSelect) courseSelect.required = false;
        if (positionInput) positionInput.required = false;

        validateUserForm();
    }

    // Initial validation
    validateUserForm();
    validateAdminForm();
});
