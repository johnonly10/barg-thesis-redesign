import { page } from '@/utils/page-data';
import { initListPage } from '@/modules/list-page';

initListPage({
    url: page.adminUsersUrl,
    name: 'users',
    noun: 'user',
    search: '#user-search',
    filters: {
        year_level: 'Year Level',
        college_id: 'College',
        course_id: 'Course',
        email_filter: 'Email',
        sort_by: 'Sort',
    },
});

// The course filter only offers courses of the chosen college.
$('#college_id').on('change', function () {
    const $courses = $('#course_id').html('<option value="">All Courses</option>');

    if (!this.value) return;

    $.get(`/admin/courses-by-college/${this.value}`, (courses) => {
        courses.forEach((course) => $courses.append(new Option(`${course.code} - ${course.name}`, course.id)));
    });
});
