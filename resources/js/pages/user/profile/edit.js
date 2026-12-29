const byId = (id) => document.getElementById(id);

const form = byId('profileForm');
const phone = byId('phoneNumber');
const sex = byId('sex');
const role = byId('role');
const college = byId('college_id');
const course = byId('course_id');

/** Fields that a role must fill in, with the place and text of their message. */
const REQUIRED_BY_ROLE = {
    student: [
        [byId('yearLevel'), byId('yearLevelError'), 'Year level is required for students'],
        [college, byId('collegeError'), 'College is required for students'],
        [course, byId('courseError'), 'Course is required for students'],
    ],
    employee: [[byId('position_id'), byId('positionError'), 'Position is required for employees']],
};

function setError(field, target, message) {
    target.textContent = message;
    field.classList.toggle('is-invalid', message !== '');

    return message === '';
}

function phoneMessage() {
    if (!phone.value) return 'Phone number is required';

    return /^9\d{9}$/.test(phone.value) ? '' : 'Please enter a valid 10-digit phone number starting with 9';
}

function validate() {
    const checks = [setError(phone, byId('phoneError'), phoneMessage()), sex.value !== ''];

    for (const [field, target, message] of REQUIRED_BY_ROLE[role.value] ?? []) {
        checks.push(setError(field, target, field.value ? '' : message));
    }

    byId('updateProfileBtn').disabled = checks.includes(false);
}

/** University addresses belong to students and employees, Gmail addresses to everybody else. */
function limitRoles() {
    const email = byId('email').value;
    const hidden = email.includes('@cvsu.edu.ph') ? ['non-employee']
        : email.includes('@gmail.com') ? ['student', 'employee'] : [];

    for (const option of role.options) {
        if (!option.value) continue;

        option.hidden = hidden.includes(option.value);
        option.disabled = option.hidden;
    }

    if (hidden.includes(role.value)) role.value = '';
}

function showRoleFields() {
    form.querySelectorAll('[data-role-fields]').forEach((group) => {
        group.hidden = group.dataset.roleFields !== role.value;
    });
}

async function loadCourses() {
    course.replaceChildren(new Option('Select Course', '', true, true));
    course.options[0].disabled = true;

    try {
        const response = await fetch(`/colleges/${college.value}/courses`);

        if (!response.ok) throw new Error(`Courses could not be loaded (${response.status})`);

        (await response.json()).forEach(({ id, name }) => course.add(new Option(name, id)));
    } catch (error) {
        console.error(error);
        course.options[0].textContent = 'Error loading courses';
    }

    validate();
}

phone.addEventListener('input', () => {
    phone.value = phone.value.replace(/\D/g, '').slice(0, 10).replace(/^[^9]/, '9');
});
role.addEventListener('change', showRoleFields);
college.addEventListener('change', loadCourses);
form.addEventListener('input', validate);
form.addEventListener('change', validate);

limitRoles();
showRoleFields();
validate();
