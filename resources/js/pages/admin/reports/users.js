import { page } from '@/utils/page-data';

function resetDateFilter() {
    document.getElementById('start_date').value = '';
    document.getElementById('end_date').value = '';
    document.getElementById('user-form').submit();
}

document.addEventListener('DOMContentLoaded', function() {
    // Hide loading indicators initially (they'll be shown if needed)
    document.getElementById('loading-monthly').style.display = 'none';
    document.getElementById('loading-weekly').style.display = 'none';
    document.getElementById('loading-daily').style.display = 'none';

    const chartTheme = {
        chart: {
            type: 'bar',
            height: '100%',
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
            fontFamily: 'inherit'
        },
        plotOptions: {
            bar: {
                horizontal: false,
                columnWidth: '55%',
                borderRadius: 4,
                dataLabels: {
                    position: 'top'
                }
            }
        },
        dataLabels: {
            enabled: true,
            formatter: function(val) {
                return val;
            },
            offsetY: -20,
            style: {
                fontSize: '12px',
                colors: ["#304758"]
            }
        },
        stroke: {
            show: true,
            width: 2,
            colors: ['transparent']
        },
        grid: {
            borderColor: '#f1f1f1',
            padding: {
                top: 30
            }
        },
        xaxis: {
            labels: {
                style: {
                    fontSize: '12px'
                }
            },
            axisBorder: {
                show: false
            },
            axisTicks: {
                show: false
            }
        },
        yaxis: {
            labels: {
                style: {
                    fontSize: '12px'
                },
                formatter: function(val) {
                    return Math.round(val);
                }
            }
        },
        fill: {
            opacity: 0.85,
            type: 'gradient',
            gradient: {
                shade: 'light',
                type: "vertical",
                shadeIntensity: 0.5,
                opacityFrom: 0.9,
                opacityTo: 0.6,
                stops: [0, 90, 100]
            }
        },
        tooltip: {
            y: {
                formatter: function(val) {
                    return val + " Users";
                }
            },
            theme: 'light',
            style: {
                fontSize: '12px'
            }
        }
    };

    // Monthly Chart
    const monthlyChart = new ApexCharts(document.querySelector("#user-registration-chart-monthly"), {
        ...chartTheme,
        series: [{
            name: 'Users Registered',
            data: page.userRegistrationsByMonth
        }],
        xaxis: {
            ...chartTheme.xaxis,
            categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct',
                'Nov', 'Dec'
            ]
        },
        colors: ['#0d6efd'],
        title: {
            text: 'Monthly Registration Trends for ' + page.selectedYear,
            align: 'center',
            style: {
                fontSize: '16px',
                fontWeight: 600,
                color: '#2c5282'
            },
            margin: 20
        }
    });
    monthlyChart.render();

    // Weekly Chart
    const weeklyChart = new ApexCharts(document.querySelector("#user-registration-chart-weekly"), {
        ...chartTheme,
        series: [{
            name: 'Users Registered',
            data: page.weeklyChartData
        }],
        xaxis: {
            ...chartTheme.xaxis,
            categories: ['Week 1', 'Week 2', 'Week 3', 'Week 4', 'Week 5', 'Week 6']
        },
        colors: ['#198754'],
        title: {
            text: 'Weekly Registration Distribution for ' + page.createFromFormatMSelectedMonth + ' ' + page.selectedYear,
            align: 'center',
            style: {
                fontSize: '16px',
                fontWeight: 600,
                color: '#2c5282'
            },
            margin: 20
        }
    });
    weeklyChart.render();

    // Daily Chart
    const dailyChart = new ApexCharts(document.querySelector("#user-registration-chart-daily"), {
        ...chartTheme,
        series: [{
            name: 'Users Registered',
            data: page.dailyChartData
        }],
        xaxis: {
            ...chartTheme.xaxis,
            categories: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday',
                'Sunday'
            ]
        },
        colors: ['#6610f2'],
        title: {
            text: 'Daily Registration Patterns for Week ' + page.selectedWeekId,
            align: 'center',
            style: {
                fontSize: '16px',
                fontWeight: 600,
                color: '#2c5282'
            },
            margin: 20
        }
    });
    dailyChart.render();

    // Handle PDF download with loading state
    document.querySelector('#pdfForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const form = this;

        // Show loading overlay
        document.getElementById('loadingOverlay').classList.remove('d-none');

        try {
            const chartImages = await Promise.all([
                monthlyChart.dataURI(),
                weeklyChart.dataURI(),
                dailyChart.dataURI()
            ]);

            form.querySelector('input[name="monthlyChartImage"]').value = chartImages[0].imgURI;
            form.querySelector('input[name="weeklyChartImage"]').value = chartImages[1].imgURI;
            form.querySelector('input[name="dailyChartImage"]').value = chartImages[2].imgURI;

            form.submit();
        } catch (error) {
            console.error('Error generating PDF:', error);
            alert('There was an error generating the PDF. Please try again.');
        } finally {
            // Hide loading overlay
            document.getElementById('loadingOverlay').classList.add('d-none');
        }
    });

    // Refresh recent users function
    // window.refreshRecentUsers = function() {
    //     const button = event.target;
    //     const originalContent = button.innerHTML;
    //     button.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Refreshing...';
    //     button.disabled = true;

    //     // Simulate refresh (in a real app, this would be an AJAX call)
    //     setTimeout(() => {
    //         button.innerHTML = originalContent;
    //         button.disabled = false;
    //         showToast('Recent users list has been refreshed');
    //     }, 1000);
    // };

    // Toast notification function
    function showToast(message) {
        const toastHtml = `
    <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1050">
        <div class="toast align-items-center text-white bg-success border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="fas fa-check-circle me-2"></i>${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>
`;

        document.body.insertAdjacentHTML('beforeend', toastHtml);
        const toastElement = document.querySelector('.toast:last-child');
        const toast = new bootstrap.Toast(toastElement, {
            delay: 3000
        });
        toast.show();

        toastElement.addEventListener('hidden.bs.toast', function() {
            this.parentElement.remove();
        });
    }
});

// Called from the markup of the page.
Object.assign(window, { resetDateFilter });
