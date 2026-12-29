import { page } from '@/utils/page-data';


const chartEl = document.querySelector("#revenueChart");

let chart;
let filterOptions = {};


async function loadFilterOptions() {
    try {
        const response = await fetch(page.adminFacilityReportsFilterOptionsUrl);
        filterOptions = await response.json();

        populateFilterDropdowns();
    } catch (error) {
        console.error('Error loading filter options:', error);
    }
}


function populateFilterDropdowns() {

    const dailyWeekSelect = document.getElementById('dailyWeek');
    if (dailyWeekSelect && filterOptions.weekly) {
        filterOptions.weekly.forEach(week => {
            const option = document.createElement('option');
            option.value = week.week_number;
            option.textContent = week.name;
            dailyWeekSelect.appendChild(option);
        });
    }
    
    const dailyMonthSelect = document.getElementById('dailyMonth');
    const weeklyMonthSelect = document.getElementById('weeklyMonth');
    
    if (filterOptions.monthly) {
        filterOptions.monthly.forEach(month => {

            if (dailyMonthSelect) {
                const option = document.createElement('option');
                option.value = getMonthNumber(month.name);
                option.textContent = month.name;
                dailyMonthSelect.appendChild(option);
            }
            

            if (weeklyMonthSelect) {
                const option = document.createElement('option');
                option.value = getMonthNumber(month.name);
                option.textContent = month.name;
                weeklyMonthSelect.appendChild(option);
            }
        });
    }
    const yearSelects = ['dailyYear', 'weeklyYear', 'monthlyYear'];
    if (filterOptions.years) {
        yearSelects.forEach(selectId => {
            const select = document.getElementById(selectId);
            if (select) {
                filterOptions.years.forEach(year => {
                    const option = document.createElement('option');
                    option.value = year.value;
                    option.textContent = year.label;
                    select.appendChild(option);
                });
            }
        });
    }
}

function getMonthNumber(monthName) {
    const months = {
        'January': 1, 'February': 2, 'March': 3, 'April': 4, 'May': 5, 'June': 6,
        'July': 7, 'August': 8, 'September': 9, 'October': 10, 'November': 11, 'December': 12
    };
    return months[monthName] || 1;
}

function toggleFilters() {
    const filterType = document.getElementById('filter').value;
    const filterGroups = ['dailyFilters', 'weeklyFilters', 'monthlyFilters', 'yearlyFilters'];
    
    filterGroups.forEach(groupId => {
        const group = document.getElementById(groupId);
        if (group) {
            group.style.display = groupId === filterType + 'Filters' ? 'block' : 'none';
        }
    });
}

function getFilterParams() {
    const filterType = document.getElementById('filter').value;
    let params = `filter=${filterType}`;
    
    switch (filterType) {
        case 'daily':
            const dailyWeek = document.getElementById('dailyWeek').value;
            const dailyMonth = document.getElementById('dailyMonth').value;
            const dailyYear = document.getElementById('dailyYear').value;
            if (dailyWeek) params += `&week=${dailyWeek}`;
            if (dailyMonth) params += `&month=${dailyMonth}`;
            if (dailyYear) params += `&year=${dailyYear}`;
            break;
        case 'weekly':
            const weeklyMonth = document.getElementById('weeklyMonth').value;
            const weeklyYear = document.getElementById('weeklyYear').value;
            if (weeklyMonth) params += `&month=${weeklyMonth}`;
            if (weeklyYear) params += `&year=${weeklyYear}`;
            break;
        case 'monthly':
            const monthlyYear = document.getElementById('monthlyYear').value;
            if (monthlyYear) params += `&year=${monthlyYear}`;
            break;
    }
    
    return params;
}

async function renderChart() {
    try {
        const params = getFilterParams();
        const url = `${page.adminFacilityReportsDataUrl}?${params}`;
        
        const res = await fetch(url);
        
        const json = await res.json();

        const filterType = json.filter;
        const reportData = json.data;

        const labels = [];
        const values = [];

        if (filterType === 'daily') {
            const daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            daysOfWeek.forEach(day => {
                const dataPoint = reportData.find(item => item.label === day);
                labels.push(day);
                values.push(dataPoint ? parseFloat(dataPoint.total) : 0);
            });
        } else if (filterType === 'weekly') {
            reportData.forEach(item => {
                labels.push(`Week ${item.week}`);
                values.push(parseFloat(item.total));
            });
        } else if (filterType === 'monthly') {
            const months = ['January', 'February', 'March', 'April', 'May', 'June', 
                           'July', 'August', 'September', 'October', 'November', 'December'];
            months.forEach(month => {
                const dataPoint = reportData.find(item => item.label === month);
                labels.push(month);
                values.push(dataPoint ? parseFloat(dataPoint.total) : 0);
            });
        } else {
            reportData.forEach(item => {
                labels.push(item.label);
                values.push(parseFloat(item.total));
            });
        }


        const options = {
            chart: {
                type: 'bar',
                height: 400
            },
            series: [{
                name: 'Revenue',
                data: values
            }],
            xaxis: {
                categories: labels,
                title: { text: filterType.charAt(0).toUpperCase() + filterType.slice(1) }
            },
            yaxis: {
                title: { text: '₱ Revenue' }
            },
            tooltip: {
                y: {
                    formatter: val => `₱ ${val.toFixed(2)}`
                }
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '55%',
                    endingShape: 'rounded'
                }
            },
            dataLabels: {
                enabled: false
            },
            stroke: {
                show: true,
                width: 2,
                colors: ['transparent']
            },
            fill: {
                opacity: 1
            }
        };


        if (chart) {
            chart.updateOptions(options);
        } else {
            chart = new ApexCharts(chartEl, options);
            chart.render();
        }
    } catch (error) {
        console.error('Error rendering chart:', error);
    }
}

document.getElementById('filter').addEventListener('change', function () {
    toggleFilters();
    renderChart();
});

['dailyWeek', 'dailyMonth', 'dailyYear', 'weeklyMonth', 'weeklyYear', 'monthlyYear'].forEach(selectId => {
    const select = document.getElementById(selectId);
    if (select) {
        select.addEventListener('change', renderChart);
    }
});

async function loadSummary() {
    try {
        const response = await fetch(page.adminFacilityReportsSummaryUrl);
        const summary = await response.json();
        document.getElementById('total-reservations').textContent = summary.total_reservations;
        document.getElementById('total-amount-reserved').textContent = `₱${parseFloat(summary.total_amount_reserved).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
        document.getElementById('total-completed').textContent = summary.total_completed;
        document.getElementById('total-canceled').textContent = summary.total_canceled;
        document.getElementById('total-pending').textContent = summary.total_pending;
        document.getElementById('total-facilities-reserved').textContent = summary.total_facilities_reserved;
    } catch (error) {
        console.error('Error loading summary:', error);
    }
}

loadFilterOptions().then(() => {
    toggleFilters();
    renderChart();
});
loadSummary();

function getDownloadFacilityPdfUrl() {
    const filterType = document.getElementById('filter').value;
    let url = `${page.adminFacilityReportsDownloadFacilityPdfUrl}?filter=${filterType}`;
    if (filterType === 'daily') {
        const week = document.getElementById('dailyWeek').value;
        const month = document.getElementById('dailyMonth').value;
        const year = document.getElementById('dailyYear').value;
        if (week) url += `&week=${week}`;
        if (month) url += `&month=${month}`;
        if (year) url += `&year=${year}`;
    } else if (filterType === 'weekly') {
        const month = document.getElementById('weeklyMonth').value;
        const year = document.getElementById('weeklyYear').value;
        if (month) url += `&month=${month}`;
        if (year) url += `&year=${year}`;
    } else if (filterType === 'monthly') {
        const year = document.getElementById('monthlyYear').value;
        if (year) url += `&year=${year}`;
    } else if (filterType === 'yearly') {
        const year = document.getElementById('monthlyYear').value;
        if (year) url += `&year=${year}`;
    }
    return url;
}

document.getElementById('downloadFacilityPdfBtn').addEventListener('click', function(e) {
    e.preventDefault();
    window.open(getDownloadFacilityPdfUrl(), '_blank');
});
