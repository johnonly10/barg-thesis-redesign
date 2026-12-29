import { initEntryAccordion } from '@/modules/entry-form/accordion';

initEntryAccordion({
    type: 'college',
    plural: 'colleges',
    submit: '#submitBtn',
    examples: { name: 'College of Engineering', code: 'COE' },
    fieldName: (index, key) => `colleges[${index}][${key}]`,
    payload: (form) => form.serialize(),
    explain: (errors) => (Object.keys(errors).some((key) => /^colleges\.\d+\.name$/.test(key))
        ? 'A college with this name already exists in the system. Please use a unique name for each college.'
        : undefined),
});
