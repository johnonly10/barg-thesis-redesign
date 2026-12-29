/** The server answers with the next page; its message tells whether the records were saved. */
function readAnswer(response) {
    if (typeof response !== 'string') return response;

    const message = new DOMParser().parseFromString(response, 'text/html').querySelector('.alert-success, .alert-danger');

    return { success: !message?.matches('.alert-danger'), message: message?.querySelector('div')?.textContent.trim() };
}

/**
 * Dialog in which several records with a name and a code are added, each in its own accordion item.
 *
 * type       name of the record in class names and element ids
 * plural     the same, for the form, the dialog and the submitted list
 * prefix     start of the heading and collapse ids, so that two dialogs fit on one page
 * examples   placeholders of the name and the code
 * fieldName  name attribute of a field, from its position and key
 * payload    data to send, from the form
 * select     optional list that needs a choice, with the message for when it has none
 * explain    optional message for the validation errors of the server
 */
export function initEntryAccordion({ type, plural, prefix = '', submit, examples, fieldName, payload, select, explain }) {
    const capital = (text) => text.charAt(0).toUpperCase() + text.slice(1);
    const label = capital(type);
    const accordion = $(`#${plural}Accordion`);
    const form = $(`#add${capital(plural)}Form`);
    const modal = $(`#add${capital(plural)}Modal`);
    const id = (part, number) => (prefix ? `${prefix}${capital(part)}${number}` : `${part}${number}`);
    const items = () => accordion.find(`.${type}-accordion-item`);

    const alert = (icon, title, text) => window.Swal.fire({
        icon,
        title,
        text,
        confirmButtonText: 'OK',
        width: '50rem',
        padding: '2.5rem',
        customClass: { confirmButton: 'tf-button', popup: 'large-swal-popup', title: 'large-swal-title', content: 'large-swal-content' },
        buttonsStyling: false,
        allowOutsideClick: false,
        showCloseButton: true,
        heightAuto: false,
    });

    const field = (number, key, extra = '') => `
        <div class="col-md-6">
            <label for="${type}_${key}_${number}" class="form-label">${label} ${capital(key)} *</label>
            <input type="text" class="form-control ${type}-${key}" id="${type}_${key}_${number}" name="${fieldName(number - 1, key)}"
                placeholder="e.g., ${examples[key]}" ${extra} required>
        </div>`;

    const item = (number) => `
        <div class="accordion-item ${type}-accordion-item" data-index="${number}">
            <h2 class="accordion-header" id="${id('heading', number)}">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#${id('collapse', number)}"
                    aria-expanded="false" aria-controls="${id('collapse', number)}">
                    <span class="${type}-counter">${number}</span>
                    <span class="${type}-title">New ${label}</span>
                </button>
            </h2>
            <div id="${id('collapse', number)}" class="accordion-collapse collapse" aria-labelledby="${id('heading', number)}"
                data-bs-parent="#${plural}Accordion">
                <div class="accordion-body">
                    <button type="button" class="remove-${type}-btn" title="Remove this ${type}"><i class="icon-trash-2"></i></button>
                    <div class="row">${field(number, 'name')}${field(number, 'code', 'style="text-transform: uppercase;"')}</div>
                </div>
            </div>
        </div>`;

    /** Numbers, ids and field names always follow the order on the screen. */
    function renumber() {
        const count = items().length;

        items().each(function (index) {
            const number = index + 1;
            const heading = id('heading', number);
            const collapse = id('collapse', number);

            $(this).attr('data-index', number).find(`.${type}-counter`).text(number);
            $(this).find('.accordion-header').attr('id', heading);
            $(this).find('.accordion-button').attr({ 'data-bs-target': `#${collapse}`, 'aria-controls': collapse });
            $(this).find('.accordion-collapse').attr({ id: collapse, 'aria-labelledby': heading });

            ['name', 'code'].forEach((key) => {
                const input = $(this).find(`.${type}-${key}`).attr({ id: `${type}_${key}_${number}`, name: fieldName(index, key) });
                input.prev('label').attr('for', `${type}_${key}_${number}`);
            });
        });

        $(`#${type}Count`).text(`${count} ${label}${count === 1 ? '' : 's'}`);
        $(`.remove-${type}-btn`).toggle(count > 1);
    }

    function reset() {
        items().slice(1).remove();
        items().find('input').val('').removeClass('is-invalid');
        items().find(`.${type}-title`).text(`New ${label}`);
        items().find('.accordion-collapse').addClass('show');
        items().find('.accordion-button').removeClass('collapsed').attr('aria-expanded', 'true');
        if (select) $(select.field).val('').removeClass('is-invalid');
        renumber();
    }

    function validate() {
        const errors = [];
        const seen = { name: [], code: [] };
        const report = (input, message) => {
            input.addClass('is-invalid');
            errors.push(message);
        };

        form.find('.form-control').removeClass('is-invalid');

        if (select && !$(select.field).val()) report($(select.field), select.message);

        items().each(function (index) {
            ['name', 'code'].forEach((key) => {
                const input = $(this).find(`.${type}-${key}`);
                const value = input.val().trim();

                if (!value) {
                    report(input, `${label} ${index + 1}: ${capital(key)} is required`);
                } else if (seen[key].includes(value.toLowerCase())) {
                    report(input, `${label} ${index + 1}: ${capital(key)} "${value}" is already used in this form`);
                } else {
                    seen[key].push(value.toLowerCase());
                }
            });
        });

        if (errors.length) alert('error', 'Validation Error', `Please fix the following errors:\n\n${errors.join('\n')}`);

        return !errors.length;
    }

    $(`#addAnother${label}`).on('click', () => {
        const added = $(item(items().length + 1)).appendTo(accordion);

        renumber();
        new window.bootstrap.Collapse(added.find('.accordion-collapse')[0]);
    });

    accordion.on('click', `.remove-${type}-btn`, function () {
        if (items().length === 1) return;

        $(this).closest(`.${type}-accordion-item`).fadeOut(300, function () {
            $(this).remove();
            renumber();
        });
    });

    // The initials of the name are suggested as the code.
    accordion.on('input', `.${type}-name`, function () {
        const name = $(this).val();
        const code = $(this).closest('.accordion-body').find(`.${type}-code`);

        if (!code.val()) {
            code.val(name.split(' ').filter((word) => word.length > 2).map((word) => word.charAt(0)).join('').toUpperCase().substring(0, 5));
        }

        $(this).closest(`.${type}-accordion-item`).find(`.${type}-title`).text(name.trim() || `New ${label}`);
    });

    form.on('submit', (event) => {
        event.preventDefault();

        if (!validate()) return;

        const button = $(submit).addClass('btn-loading').prop('disabled', true);

        $.ajax({ url: form.attr('action'), type: 'POST', data: payload(form) })
            .done((page) => {
                const response = readAnswer(page);

                if (response.success) {
                    alert('success', 'Success!', response.message || `${label}s have been added successfully to the system.`).then(() => {
                        reset();
                        modal.modal('hide');
                        window.location.reload();
                    });
                } else {
                    const details = Object.values(response.errors ?? {}).flat().join('\n');

                    alert('error', 'Operation Failed', [response.message || 'An error occurred while processing your request.', details].filter(Boolean).join('\n\n'));
                }
            })
            .fail(({ status, responseJSON }) => {
                const errors = status === 422 ? responseJSON?.errors : null;

                alert('error', 'Error Occurred', errors
                    ? explain?.(errors) ?? Object.values(errors).flat().join('\n\n')
                    : (status !== 422 && responseJSON?.message) || `An error occurred while saving ${plural} to the system.`);
            })
            .always(() => button.removeClass('btn-loading').prop('disabled', false));
    });

    modal.on('hidden.bs.modal', () => {
        if (!$(submit).hasClass('btn-loading')) reset();
    });

    renumber();
}
