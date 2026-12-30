import { notify } from '@/components/notify';
import { GRID, STATUS_COLORS, initCharts } from '@/modules/charts';
import { initRangeFilter } from '@/modules/range-filter';

initCharts();
initRangeFilter();

const TITLES = {
    monthly: 'Order value by status per month',
    weekly: 'Order value by status per week',
    daily: 'Order value by status per day',
};

const element = (id) => document.getElementById(id);
const [view, year, month, week] = ['view', 'year', 'month', 'week'].map((name) => element(`${name}-select`));
const peso = (amount) => `₱${Number(amount || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const getJson = async (url) => {
    const response = await fetch(url, { headers: { Accept: 'application/json' } });
    if (!response.ok) throw new Error(`${url} answered ${response.status}`);
    return response.json();
};

let chart;

function drawChart({ series, categories }) {
    chart?.destroy();
    chart = new ApexCharts(element('dashboard-chart'), {
        series,
        chart: { type: 'bar', height: 325, toolbar: { show: false }, fontFamily: 'inherit' },
        colors: ['all', 'reserved', 'completed', 'canceled'].map((status) => STATUS_COLORS[status]),
        plotOptions: { bar: { columnWidth: '60%', borderRadius: 3 } },
        dataLabels: { enabled: false },
        legend: { position: 'bottom' },
        grid: { borderColor: GRID },
        xaxis: { categories },
        yaxis: { labels: { formatter: (value) => `₱${Number(value).toLocaleString('en-PH', { notation: 'compact' })}` } },
        tooltip: { y: { formatter: peso } },
        noData: { text: 'No data for this period' },
    });
    chart.render();
}

async function load() {
    const query = new URLSearchParams({ view: view.value, year: year.value });
    if (view.value !== 'monthly') query.set('month', month.value);
    if (view.value === 'daily') query.set('week', week.value || 1);

    element('loading-spinner').hidden = false;

    try {
        const { totals, chartData } = await getJson(`/admin/api/dashboard-data?${query}`);

        element('total-amount').textContent = peso(totals.total);
        element('reserved-amount').textContent = peso(totals.reserved);
        element('pickedup-amount').textContent = peso(totals.pickedUp);
        element('canceled-amount').textContent = peso(totals.canceled);
        drawChart(chartData);
    } catch (error) {
        console.error(error);
        notify('The chart could not be loaded. Please try again.', 'error');
    } finally {
        element('loading-spinner').hidden = true;
    }
}

async function loadWeeks() {
    const { weeks } = await getJson(`/admin/api/weeks?year=${year.value}&month=${month.value}`);
    week.replaceChildren(...weeks.map(({ number, label }) => new Option(label, number)));
}

async function update() {
    element('chart-title').textContent = TITLES[view.value];
    month.hidden = view.value === 'monthly';
    week.hidden = view.value !== 'daily';

    await load();
}

async function updateWithWeeks() {
    if (view.value === 'daily') await loadWeeks();
    await update();
}

[view, year, month].forEach((select) => select.addEventListener('change', updateWithWeeks));
week.addEventListener('change', load);

getJson('/admin/api/months').then(({ months }) => {
    const current = new Date().getMonth() + 1;
    month.replaceChildren(...months.map(({ id, name }) => new Option(name, id, false, Number(id) === current)));
});

load();
