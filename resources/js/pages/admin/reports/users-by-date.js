import { page } from '@/utils/page-data';

function resetDateFilter() {
    document.getElementById('start_date').value = '';
    document.getElementById('end_date').value = '';
    document.getElementById('user-form').submit();
}

function downloadPDF() {
    document.getElementById('download_start_date').value = document.getElementById('start_date').value;
    document.getElementById('download_end_date').value = document.getElementById('end_date').value;

    if (typeof chart !== 'undefined') {
        chart.dataURI().then(({
            imgURI
        }) => {
            document.getElementById('chart_image').value = imgURI;
            document.getElementById('download-form').submit();
        });
    } else {
        document.getElementById('download-form').submit();
    }
}

if (page.chartDataEmptyChartData) {
    document.addEventListener('DOMContentLoaded', function() {
        var options = {
            chart: {
                type: 'area',
                height: 400,
                fontFamily: '"Inter", "Helvetica Neue", Arial, sans-serif',
                background: '#ffffff',
                animations: {
                    enabled: true,
                    easing: 'easeinout',
                    speed: 800
                },
                toolbar: {
                    show: true,
                    offsetX: 0,
                    offsetY: 0,
                    tools: {
                        download: true,
                        selection: false,
                        zoom: false,
                        zoomin: false,
                        zoomout: false,
                        pan: false,
                        reset: false
                    },
                    export: {
                        csv: {
                            filename: 'user-report',
                            columnDelimiter: ',',
                            headerCategory: 'Date',
                            headerValue: 'Value'
                        },
                        svg: {
                            filename: 'user-report'
                        },
                        png: {
                            filename: 'user-report'
                        }
                    },
                    autoSelected: 'zoom'
                },
                dropShadow: {
                    enabled: true,
                    top: 3,
                    left: 2,
                    blur: 4,
                    opacity: 0.1
                }
            },
            dataLabels: {
                enabled: false
            },
            stroke: {
                curve: 'smooth',
                width: 3,
                lineCap: 'round'
            },
            colors: ['#2f6fb3', '#1f8a55', '#d09a12'],
            series: [{
                name: 'Total Users',
                data: page.chartDataTotalUsers,
            }, ],
            xaxis: {
                categories: page.chartDataDates,
                labels: {
                    style: {
                        colors: '#5b6c62',
                        fontSize: '12px',
                        fontWeight: 400
                    },
                    formatter: function(value) {
                        return new Date(value).toLocaleDateString('en-US', {
                            month: 'short',
                            day: 'numeric'
                        });
                    }
                },
                title: {
                    text: 'Date Range',
                    offsetY: 80,
                    style: {
                        fontSize: '14px',
                        fontWeight: 600,
                        color: '#1c2b23'
                    }
                },
                axisBorder: {
                    show: true,
                    color: '#dde7e1'
                },
                axisTicks: {
                    show: true,
                    color: '#dde7e1'
                },
                crosshairs: {
                    show: true,
                    position: 'back',
                    stroke: {
                        color: '#5b6c62',
                        width: 1,
                        dashArray: 3
                    }
                }
            },
            yaxis: {
                labels: {
                    style: {
                        colors: '#5b6c62',
                        fontSize: '12px',
                        fontWeight: 400
                    },
                    formatter: function(value) {
                        return value.toLocaleString();
                    }
                },
                title: {
                    text: 'User Count',
                    style: {
                        fontSize: '14px',
                        fontWeight: 600,
                        color: '#1c2b23'
                    }
                },
                min: function(min) {
                    return min > 0 ? 0 : min;
                },
                tickAmount: 5,
                forceNiceScale: true
            },
            grid: {
                borderColor: '#dde7e1',
                strokeDashArray: 4,
                padding: {
                    top: 0,
                    right: 20,
                    bottom: 0,
                    left: 20
                },
                xaxis: {
                    lines: {
                        show: true
                    }
                }
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shade: 'light',
                    type: 'vertical',
                    shadeIntensity: 0.4,
                    opacityFrom: 0.7,
                    opacityTo: 0.1,
                    stops: [0, 90, 100]
                }
            },
            legend: {
                show: true,
                position: 'top',
                horizontalAlign: 'right',
                fontSize: '14px',
                fontFamily: '"Inter", sans-serif',
                fontWeight: 500,
                offsetY: -10,
                markers: {
                    width: 12,
                    height: 12,
                    strokeWidth: 0,
                    radius: 12,
                    offsetX: -5
                },
                itemMargin: {
                    horizontal: 10,
                    vertical: 0
                }
            },
            responsive: [{
                breakpoint: 768,
                options: {
                    chart: {
                        height: 300
                    },
                    legend: {
                        position: 'bottom',
                        horizontalAlign: 'center',
                        offsetY: 0
                    }
                }
            }]
        };

        var chart = new ApexCharts(document.querySelector("#user-chart"), options);
        chart.render();

        window.addEventListener('resize', function() {
            chart.updateOptions({
                chart: {
                    height: window.innerWidth < 768 ? 300 : 400
                }
            });
        });
    });
}

// Called from the markup of the page.
Object.assign(window, { resetDateFilter, downloadPDF });
