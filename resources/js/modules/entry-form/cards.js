/**
 * Page on which several records with a name and a code are added at once, one card each.
 * `type` is the name of the record in the class names, `plural` the name of the submitted list.
 */
export function initEntryCards({ type, plural }) {
    const label = type.charAt(0).toUpperCase() + type.slice(1);
    const cards = () => $(`.${type}-card`);

    const field = (index, key, title) => `
        <div class="field-group">
            <label class="field-label">${label} ${title} <span class="required-asterisk">*</span></label>
            <input class="field-input" type="text" placeholder="Enter ${type} ${key}" name="${plural}[${index}][${key}]" required>
        </div>`;

    const card = (index) => `
        <div class="${type}-card" id="${type}-${index}">
            <div class="${type}-header">
                <div class="${type}-number">${index + 1}</div>
                <h4 class="${type}-title">${label} #${index + 1}</h4>
                <button type="button" class="remove-${type}"><i class="icon-trash-2"></i> Remove</button>
            </div>
            <div class="${type}-fields">${field(index, 'name', 'Name')}${field(index, 'code', 'Code')}</div>
        </div>`;

    function renumber() {
        cards().each(function (index) {
            $(this).attr('id', `${type}-${index}`);
            $(this).find(`.${type}-number`).text(index + 1);
            $(this).find(`.${type}-title`).text(`${label} #${index + 1}`);
            $(this).find('input[name*="[name]"]').attr('name', `${plural}[${index}][name]`);
            $(this).find('input[name*="[code]"]').attr('name', `${plural}[${index}][code]`);
        });
    }

    $(`#add-${type}`).on('click', () => {
        $(card(cards().length)).appendTo(`#${plural}-container`).css('opacity', 0).animate({ opacity: 1 }, 300);
    });

    $(document).on('click', `.remove-${type}`, function () {
        if (cards().length === 1) {
            window.alert(`You must have at least one ${type} entry.`);
            return;
        }

        $(this).closest(`.${type}-card`).animate({ opacity: 0, height: 0, marginBottom: 0, paddingTop: 0, paddingBottom: 0 }, 300, function () {
            $(this).remove();
            renumber();
        });
    });
}
