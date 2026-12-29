import { page } from '@/utils/page-data';
import { confirmForm } from '@/components/confirm-form';
import { notify } from '@/components/notify';
import { initListPage } from '@/modules/list-page';

initListPage({
    url: page.adminFacilitiesIndexUrl,
    name: 'facilities',
    noun: 'facility',
    search: '#facility-search',
});

confirmForm('.archive', {
    action: 'archive',
    noun: 'facility',
    submit(form, trigger) {
        const failed = () => notify('The facility could not be archived. Please try again.', 'error');

        $.post(form.action, $(form).serialize())
            .done((response) => {
                if (!response.success) return failed();

                notify(response.message, 'success');
                $(trigger).closest('tr').fadeOut(300, function () { $(this).remove(); });
            })
            .fail(failed);
    },
});

$(document).on('mouseenter mouseleave', '.facility-name', function (event) {
    $(`#tooltip-${this.dataset.id}`).toggleClass('show', event.type === 'mouseenter');
});
