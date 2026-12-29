import { page } from '@/utils/page-data';

document.addEventListener('DOMContentLoaded', function() {
    var options = {
        chart: {
            type: 'area',
            height: 400,
            fontFamily: 'inherit',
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
            }
        },
        dataLabels: {
            enabled: false
        },
        stroke: {
            curve: 'smooth',
            width: 2
        },
        colors: ['#0d6efd', '#ffc107', '#198754', '#dc3545'],
        series: [{
                name: 'Total Sales',
                data: page.chartDataTotalSales
            },
            {
                name: 'Reserved Sales',
                data: page.chartDataReservedSales
            },
            {
                name: 'Picked Up Sales',
                data: page.chartDataPickedupSales
            },
            {
                name: 'Canceled Sales',
                data: page.chartDataCanceledSales
            }
        ],
        xaxis: {
            categories: page.chartDataDates,
            axisBorder: {
                show: false
            },
            axisTicks: {
                show: false
            }
        },
        yaxis: {
            labels: {
                formatter: function(val) {
                    return `₱${val.toFixed(2)}`;
                }
            }
        },
        fill: {
            type: 'gradient',
            gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.7,
                opacityTo: 0.3
            }
        },
        tooltip: {
            y: {
                formatter: function(val) {
                    return `₱${val.toFixed(2)}`;
                }
            }
        },
        title: {
            text: 'Sales Report',
            align: 'center',
            style: {
                fontSize: '18px',
                fontWeight: 700,
                color: '#2c5282'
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
    };

    var chart = new ApexCharts(document.querySelector("#sales-chart"), options);
    chart.render();

    document.getElementById('pdf-export-btn').addEventListener('click', function() {
        chart.dataURI().then(({
            imgURI
        }) => {
            document.getElementById('chart_image').value = imgURI;
            document.getElementById('download-form').submit();
        });
    });
});

function resetDateFilter() {
    document.getElementById('start_date').value = '';
    document.getElementById('end_date').value = '';

    const startDateInput = document.getElementById('start_date');
    const originalRequired = startDateInput.hasAttribute('required');

    if (originalRequired) {
        startDateInput.removeAttribute('required');
    }

    document.getElementById('sales-form').submit();


    if (originalRequired) {
        setTimeout(() => {
            startDateInput.setAttribute('required', 'required');
        }, 100);
    }
}

// Called from the markup of the page.
Object.assign(window, { resetDateFilter });
