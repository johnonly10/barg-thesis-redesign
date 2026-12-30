import { page } from '@/utils/page-data';

function resetDateFilter() {
    document.getElementById('start_date').value = '';
    document.getElementById('end_date').value = '';
    document.getElementById('sales-form').submit();
}

document.addEventListener('DOMContentLoaded', function() {
    try {
        const monthlyData = {
            series: [{
                name: 'Total',
                data: page.amountM
            }, {
                name: 'Reserved',
                data: page.reservationAmountM
            }, {
                name: 'Picked Up',
                data: page.pickedUpAmountM
            }, {
                name: 'Canceled',
                data: page.canceledAmountM
            }]
        };

        const weeklyData = {
            series: [{
                name: 'Total ',
                data: page.amountW
            }, {
                name: 'Reserved',
                data: page.reservationAmountW
            }, {
                name: 'Picked Up ',
                data: page.pickedUpAmountW
            }, {
                name: 'Canceled',
                data: page.canceledAmountW
            }]
        };

        const dailyData = {
            series: [{
                name: 'Total ',
                data: page.amountD
            }, {
                name: 'Reserved ',
                data: page.reservationAmountD
            }, {
                name: 'Picked Up ',
                data: page.pickedUpAmountD
            }, {
                name: 'Canceled ',
                data: page.canceledAmountD
            }]
        };

        const chartOptions = {
            chart: {
                type: 'bar',
                height: 400,
                toolbar: {
                    show: true,
                    tools: {
                        download: true,
                        selection: false,
                        zoom: false,
                        zoomin: false,
                        zoomout: false,
                        pan: false,
                        reset: false
                    }
                },
                animations: {
                    enabled: true,
                    easing: 'easeinout',
                    speed: 800
                },
                background: 'transparent',
                fontFamily: 'inherit'
            },
            dataLabels: {
                enabled: false
            },
            colors: ['#6b7c72', '#2f6fb3', '#2f9e64', '#b3362c'],
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    columnWidth: '60%',
                    dataLabels: {
                        position: 'top'
                    }
                }
            },
            xaxis: {
                categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct',
                    'Nov', 'Dec'
                ],
                labels: {
                    style: {
                        colors: '#5b6c62',
                        fontSize: '12px'
                    }
                }
            },
            yaxis: {
                labels: {
                    style: {
                        colors: '#5b6c62',
                        fontSize: '12px'
                    },
                    formatter: function(val) {
                        return '₱' + val.toLocaleString();
                    }
                }
            },
            title: {
                text: 'Monthly Sales Report for ' + page.selectedYear,
                align: 'center',
                style: {
                    fontSize: '18px',
                    fontWeight: 700,
                    color: '#1c2b23'
                },
                margin: 20
            },
            legend: {
                position: 'top',
                horizontalAlign: 'right',
                fontSize: '12px',
                fontWeight: 500,
                markers: {
                    radius: 4
                }
            },
            grid: {
                borderColor: '#dde7e1',
                strokeDashArray: 3
            },
            tooltip: {
                theme: 'light',
                style: {
                    fontSize: '12px'
                },
                y: {
                    formatter: function(val) {
                        return '₱' + val.toLocaleString();
                    }
                }
            },
            noData: {
                text: 'No data available',
                align: 'center',
                verticalAlign: 'middle',
                style: {
                    color: '#5b6c62',
                    fontSize: '14px'
                }
            }
        };

        const monthlyChart = new ApexCharts(document.querySelector("#line-chart-8"), {
            ...chartOptions,
            series: monthlyData.series
        });
        monthlyChart.render().then(() => {
            document.getElementById('loading-monthly').style.display = 'none';
            document.getElementById('monthly-chart-container').style.display = 'block';
        });

        const weeklyChart = new ApexCharts(document.querySelector("#line-chart-8-weekly"), {
            ...chartOptions,
            series: weeklyData.series,
            xaxis: {
                categories: ['Week 1', 'Week 2', 'Week 3', 'Week 4', 'Week 5'],
                title: {
                    text: 'Weeks of the Month'
                }
            },
            title: {
                text: 'Weekly Sales Report for ' + page.selectedMonthName + ' ' + page.selectedYear,
                align: 'center'
            }
        });
        weeklyChart.render().then(() => {
            document.getElementById('loading-weekly').style.display = 'none';
            document.getElementById('weekly-chart-container').style.display = 'block';
        });

        const dailyChart = new ApexCharts(document.querySelector("#line-chart-8-daily"), {
            ...chartOptions,
            series: dailyData.series,
            xaxis: {
                categories: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday',
                    'Sunday'
                ],
                title: {
                    text: 'Day of the Week'
                }
            },
            title: {
                text: 'Daily Sales Report for ' + page.selectedMonthName + ' ' + page.selectedYear + ' (Week ' + page.selectedWeekId + ')',
                align: 'center'
            }
        });
        dailyChart.render().then(() => {
            document.getElementById('loading-daily').style.display = 'none';
            document.getElementById('daily-chart-container').style.display = 'block';
        });

    } catch (error) {
        console.error('Error rendering charts:', error);
        document.querySelectorAll('[id^="loading-"]').forEach(el => {
            el.innerHTML =
                '<div class="alert alert-light border-0 text-center">Error loading chart data</div>';
        });
    }
});

// Called from the markup of the page.
Object.assign(window, { resetDateFilter });
