import { page } from '@/utils/page-data';

const BAR_COLOR = '#1f8a55';
const PIE_COLORS = ['#2f6fb3', '#1f8a55', '#d09a12'];
const TOOLS = { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false };

const exportAs = (filename) => ({ csv: { filename }, svg: { filename }, png: { filename } });

const barOptions = ({ series, labels }, filename) => ({
    series: [{ name: 'Reservations', data: series }],
    chart: { type: 'bar', fontFamily: 'inherit', toolbar: { show: true, tools: TOOLS, export: exportAs(filename) } },
    colors: [BAR_COLOR],
    plotOptions: { bar: { borderRadius: 4, horizontal: true } },
    dataLabels: { enabled: true },
    xaxis: { categories: labels, title: { text: 'Number of Reservations' } },
    grid: { borderColor: '#dde7e1', xaxis: { lines: { show: true } }, yaxis: { lines: { show: false } } },
    tooltip: { y: { formatter: (value) => `${value} reservations` } },
});

const pieOptions = ({ series, labels }, filename) => ({
    series,
    labels,
    chart: { type: 'pie', fontFamily: 'inherit', toolbar: { show: true, tools: TOOLS, export: exportAs(filename) } },
    colors: PIE_COLORS,
    legend: { position: 'bottom' },
    dataLabels: { formatter: (percent, { w, seriesIndex }) => `${w.config.series[seriesIndex]} (${percent.toFixed(1)}%)` },
});

const builders = {
    departmentChart: (data) => barOptions(data, 'College_reservation'),
    collegeChart: (data) => barOptions(data, 'Courses_reservation'),
    roleChart: (data) => pieOptions(data, 'role_reservation'),
};

function draw(container, name, height) {
    const options = builders[name](page.charts[name]);
    const chart = new ApexCharts(container, { ...options, chart: { ...options.chart, height } });

    chart.render();
    return chart;
}

Object.keys(builders).filter((name) => page.charts[name]).forEach((name) => {
    draw(document.getElementById(name), name, 380);
});

const modalElement = document.getElementById('chartModal');
const modal = new bootstrap.Modal(modalElement);
let selected;
let largeChart;

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-expand-chart]');

    if (!button) return;

    selected = button.dataset.expandChart;
    document.getElementById('chartModalTitle').textContent = button.dataset.title;
    modal.show();
});

// Drawn after the dialog is visible, because the chart takes its width from it.
modalElement.addEventListener('shown.bs.modal', () => {
    largeChart = draw(document.getElementById('fullscreenChart'), selected, Math.round(window.innerHeight * 0.7));
});
modalElement.addEventListener('hidden.bs.modal', () => largeChart?.destroy());
