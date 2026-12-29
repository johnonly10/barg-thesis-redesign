import { page } from '@/utils/page-data';
import { notify } from '@/components/notify';
import { initListPage } from '@/modules/list-page';

const $from = $('#date_from');
const $to = $('#date_to');

function keepDateOrder(changed) {
    if ($from.val() && $to.val() && $from.val() > $to.val()) {
        const $other = changed === $from[0] ? $to : $from;
        $other.val(changed.value);
        notify('The other date was adjusted to match.', 'warning', 3000);
    }

    $to.attr('min', $from.val());
    $from.attr('max', $to.val());
}

// Runs before the list module reads the dates.
$from.add($to).on('change', function () { keepDateOrder(this); });
$to.attr('min', $from.val());
$from.attr('max', $to.val());

initListPage({
    url: page.adminFacilitiesReservationsUrl,
    name: 'reservations',
    noun: 'reservation',
    search: '#facility-search',
    status: 'status',
    filters: { date_from: 'From', date_to: 'To', facility: 'Facility', sort_by: 'Sort' },
});
