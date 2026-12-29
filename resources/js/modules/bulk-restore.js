import { page } from '@/utils/page-data';

/** Archive list with checkboxes and one "restore" button for the selected rows. */
export function initBulkRestore({ url, noun }) {
    const selected = () => $('.select-item:checked').map((_, box) => box.dataset.id).get();
    const updateButton = () => {
        const count = selected().length;
        $('#restore-btn').prop('disabled', count === 0);
        $('#selected-count').text(`${count} selected`);
    };

    $('#select-all').on('change', function () {
        $('.select-item').prop('checked', this.checked);
        updateButton();
    });

    $(document).on('change', '.select-item', () => {
        $('#select-all').prop('checked', $('.select-item:not(:checked)').length === 0);
        updateButton();
    });

    $('#restore-btn').on('click', async () => {
        const ids = selected();
        const { isConfirmed } = await Swal.fire({
            icon: 'question',
            title: `Restore ${ids.length} ${noun}${ids.length > 1 ? 's' : ''}?`,
            text: 'They will be active and visible in the main list again.',
            showCancelButton: true,
            confirmButtonText: 'Yes, restore',
            reverseButtons: true,
        });

        if (!isConfirmed) return;

        $.ajax({ url, type: 'POST', data: { ids, _token: page.csrfToken } })
            .done(async (response) => {
                await Swal.fire({ icon: 'success', title: 'Restored', text: response.status });
                window.location.reload();
            })
            .fail(() => Swal.fire({
                icon: 'error',
                title: 'Not restored',
                text: `The ${noun}s could not be restored. Please try again.`,
            }));
    });

    updateButton();
}
