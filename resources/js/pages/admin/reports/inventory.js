document.addEventListener('DOMContentLoaded', function() {
    const stockStatus = document.getElementById('stock_status');
    if (stockStatus) {
        stockStatus.addEventListener('change', function() {
            document.getElementById('filterForm').submit();
        });
    }

    const downloadStockStatus = document.getElementById('download_stock_status');
    if (downloadStockStatus) {
        downloadStockStatus.value = stockStatus.value;
    }
});
