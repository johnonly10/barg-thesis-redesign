import { initEntryAccordion } from '@/modules/entry-form/accordion';

initEntryAccordion({
    type: 'course',
    plural: 'courses',
    prefix: 'course',
    submit: '#courseSubmitBtn',
    examples: { name: 'Bachelor of Science in Computer Science', code: 'BSCS' },
    fieldName: (index, key) => `courses[${index}][${key}]`,
    payload: (form) => form.serialize(),
    select: { field: '#course_college_id', message: 'Please select a college' },
});
