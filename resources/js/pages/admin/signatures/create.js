const categorySelect = document.getElementById('category');
const reportTypeSelect = document.getElementById('report_type');

function updateReportTypeOptions() {
    const selectedCategory = categorySelect.value;
    reportTypeSelect.innerHTML = "";

    if (selectedCategory === "facility") {
        reportTypeSelect.innerHTML = `
            <option value="sales">Sales</option>
        `;
    } else {
        reportTypeSelect.innerHTML = `
            <option value="">Select Report Type</option>
            <option value="sales">Sales</option>
            <option value="product">Product</option>
           
            <option value="inventory">Inventory</option>
        
            <option value="all">All</option>
        `;
    }
}

categorySelect.addEventListener('change', updateReportTypeOptions);
window.addEventListener('DOMContentLoaded', updateReportTypeOptions);
