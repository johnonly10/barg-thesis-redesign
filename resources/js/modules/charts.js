import { page } from '@/utils/page-data';

/** CvSU green and gold, then the colours of a status; checked for colour blindness in this order. */
export const COLORS = ['#1f8a55', '#d09a12'];
export const STATUS_COLORS = { pending: '#d09a12', reserved: '#2f6fb3', completed: '#2f9e64', canceled: '#b3362c', all: '#6b7c72' };
export const GRID = '#dde7e1';

export const formats = {
    number: (value) => Number(value || 0).toLocaleString('en-PH'),
    percent: (value) => `${Number(value || 0).toLocaleString('en-PH', { maximumFractionDigits: 1 })}%`,
    money: (value) => `₱${Number(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`,
};

const short = {
    ...formats,
    money: (value) => `₱${Number(value || 0).toLocaleString('en-PH', { notation: 'compact', maximumFractionDigits: 1 })}`,
};

const base = (type, height) => ({
    chart: { type, height, toolbar: { show: false }, zoom: { enabled: false }, fontFamily: 'inherit', animations: { speed: 350 } },
    grid: { borderColor: GRID },
    dataLabels: { enabled: false },
});

const builders = {
    /** Amounts over time; the series add up to the whole bar. */
    stacked: ({ labels, series, format }) => ({
        ...base('bar', 320),
        series,
        colors: COLORS,
        chart: { ...base('bar', 320).chart, stacked: true },
        plotOptions: { bar: { columnWidth: labels.length > 20 ? '80%' : '46%', borderRadius: 3, borderRadiusApplication: 'end' } },
        stroke: { show: true, width: 1, colors: ['#fff'] },
        legend: { show: series.length > 1, position: 'top', horizontalAlign: 'left' },
        xaxis: { categories: labels, tickAmount: 12, labels: { rotate: -45, hideOverlappingLabels: true, trim: false, maxHeight: 90 } },
        yaxis: { labels: { formatter: short[format] }, forceNiceScale: true, min: 0 },
        tooltip: { shared: true, intersect: false, y: { formatter: formats[format] } },
    }),

    /** Longest bar first, for a comparison of names. */
    ranking: ({ labels, series, format }) => ({
        ...base('bar', Math.max(150, labels.length * 38 + 40)),
        series,
        colors: COLORS,
        plotOptions: { bar: { horizontal: true, barHeight: '58%', borderRadius: 3, borderRadiusApplication: 'end', dataLabels: { position: 'top' } } },
        grid: { borderColor: GRID, padding: { right: 44 }, xaxis: { lines: { show: true } }, yaxis: { lines: { show: false } } },
        dataLabels: { enabled: true, textAnchor: 'start', offsetX: 6, formatter: short[format], style: { colors: ['#43534a'], fontWeight: 600 }, background: { enabled: false } },
        // Room for the value behind the longest bar
        xaxis: { categories: labels, max: (largest) => largest * 1.25, labels: { formatter: short[format] }, tickAmount: 4 },
        yaxis: { labels: { maxWidth: 170 } },
        tooltip: { y: { formatter: formats[format] } },
    }),

    /** Parts of a whole that have a state colour. */
    states: ({ labels, series, colors }) => ({
        ...base('donut', 300),
        series: series[0].data,
        labels,
        colors,
        stroke: { width: 2, colors: ['#fff'] },
        plotOptions: { pie: { donut: { size: '68%', labels: { show: true, total: { show: true, label: 'Total', formatter: ({ globals }) => formats.number(globals.seriesTotals.reduce((sum, value) => sum + value, 0)) } } } } },
        legend: { position: 'bottom', formatter: (name, { w, seriesIndex }) => `${name}: ${formats.number(w.globals.series[seriesIndex])}` },
        tooltip: { y: { formatter: formats.number } },
    }),
};

/** Draw a chart, or say that there is nothing to show. */
export function drawChart(element, { type, labels, series, format = 'number', colors }) {
    if (!series.some(({ data }) => data.some((value) => Number(value) > 0))) {
        element.classList.add('chart--empty');
        element.textContent = element.dataset.empty || 'There is no data to show.';
        return null;
    }

    const chart = new window.ApexCharts(element, builders[type]({ labels, series, format, colors }));
    chart.render();

    return chart;
}

/** Draw every [data-chart] of the page with the data the view handed over. */
export function initCharts() {
    document.querySelectorAll('[data-chart]').forEach((element) => {
        const options = page.charts?.[element.dataset.chart];

        if (options) drawChart(element, options);
    });
}
