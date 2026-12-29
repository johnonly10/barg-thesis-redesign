import { page } from '@/utils/page-data';

document.addEventListener('DOMContentLoaded', function() {
    const studentDepartmentSelect = document.getElementById('studentDepartment');
    const courseSelect = document.getElementById('course');

    // Courses based on department
    const courses = {
        CEIT: ['BS Agricultural and Biosystems Engineering', 'BS Architecture', 'BS Civil Engineering',
            'BS Computer Engineering', 'BS Computer Science', 'BS Electrical Engineering',
            'BS Electronics Engineering', 'BS Industrial Technology Major in Automotive Technology',
            'BS Industrial Technology Major in Electrical Technology',
            'BS Industrial Technology Major in Electronics Technology', 'BS Information Technology'
        ],
        GSOLC: ['PhD in Agriculture', 'PhD in Education', 'PhD in Management',
            'Master in Business Administration', 'Master in Agriculture',
            'Master of Arts in Education', 'Master in Engineering', 'Master of Management',
            'Master of Professional Studies', 'MS Agriculture', 'MS Biology', 'MS Food Science',
            'Master in Information Technology'
        ],
        CAFENR: ['Bachelor of Agricultural Entrepreneurship', 'BS Agriculture',
            'BS Environmental Science', 'BS Food Technology'
        ],
        CAS: ['BA English Language Studies', 'BA Journalism', 'BA Political Science',
            'BA Applied Mathematics', 'BS Biology', 'BS Psychology', 'BS Social Work'
        ],
        CCJ: ['BS Criminology', 'BS Industrial Security Management'],
        CEMDS: ['BS Accountancy', 'BS Business Management', 'BS Economics', 'BS International Studies',
            'BS Office Administration'
        ],
        CED: ['Bachelor of Early Childhood Education', 'Bachelor of Elementary Education',
            'Bachelor of Secondary Education', 'Bachelor of Special Needs Education',
            'Bachelor of Technology and Livelihood Education', 'BS Hospitality Management',
            'BS Tourism Management', 'Teacher Certificate Program', 'Science High School',
            'Elementary Education', 'Pre-Elementary Education'
        ],
        CON: ['BS Medical Technology', 'BS Midwifery', 'BS Nursing', 'Diploma in Midwifery'],
        CVMBS: ['Doctor of Veterinary Medicine']
    };

    // Update courses dropdown
    function updateCourseOptions() {
        const department = studentDepartmentSelect.value;
        courseSelect.innerHTML = '<option value="" disabled selected>Select Course</option>';

        if (courses[department]) {
            courses[department].forEach(function(course) {
                const option = document.createElement('option');
                option.value = course;
                option.textContent = course;
                courseSelect.appendChild(option);
            });

            const oldValue = page.oldCourse;
            if (oldValue) {
                courseSelect.value = oldValue;
            }
        }
    }

    if (studentDepartmentSelect) {
        studentDepartmentSelect.addEventListener('change', updateCourseOptions);
        updateCourseOptions();
    }
});
