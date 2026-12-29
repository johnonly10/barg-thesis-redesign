<?php

use App\Services\Admin\Reports\Center\FacilityReports;
use App\Services\Admin\Reports\Center\FinancialReports;
use App\Services\Admin\Reports\Center\ProductReports;

/*
|--------------------------------------------------------------------------
| Report center
|--------------------------------------------------------------------------
|
| Every report has a class and method that build it, and the filters it
| understands: dates, product, category, facility, order_status,
| reservation_status, payment, type, stock and movement. "range" is the
| period shown at first (see App\Support\Reports\DateRange).
|
*/

return [

    'Products and inventory' => [
        'inventory' => ['title' => 'Inventory', 'text' => 'Every active product with its stock, status and value.', 'icon' => 'icon-package', 'build' => [ProductReports::class, 'inventory'], 'filters' => ['product', 'category', 'stock']],
        'stock-in' => ['title' => 'Stock-In', 'text' => 'Everything that was added to the stock.', 'icon' => 'icon-log-in', 'build' => [ProductReports::class, 'stockIn'], 'filters' => ['dates', 'product', 'category']],
        'stock-out' => ['title' => 'Stock-Out', 'text' => 'Everything that left the stock, orders included.', 'icon' => 'icon-log-out', 'build' => [ProductReports::class, 'stockOut'], 'filters' => ['dates', 'product', 'category']],
        'adjustments' => ['title' => 'Inventory Adjustment', 'text' => 'Corrections after a count or a change in the product form.', 'icon' => 'icon-sliders', 'build' => [ProductReports::class, 'adjustments'], 'filters' => ['dates', 'product', 'category']],
        'stock-history' => ['title' => 'Stock Movement History', 'text' => 'All movements with the person and the reason.', 'icon' => 'icon-activity', 'build' => [ProductReports::class, 'history'], 'filters' => ['dates', 'product', 'category', 'movement']],
        'low-stock' => ['title' => 'Low Stock', 'text' => 'Items at or below their reorder level.', 'icon' => 'icon-alert-triangle', 'build' => [ProductReports::class, 'lowStock'], 'filters' => ['category']],
        'out-of-stock' => ['title' => 'Out of Stock', 'text' => 'Items that cannot be ordered right now.', 'icon' => 'icon-x-circle', 'build' => [ProductReports::class, 'outOfStock'], 'filters' => ['category']],
        'product-sales' => ['title' => 'Product Sales', 'text' => 'Items of claimed and paid orders, line by line.', 'icon' => 'icon-shopping-bag', 'build' => [ProductReports::class, 'sales'], 'filters' => ['dates', 'product', 'category']],
        'best-selling' => ['title' => 'Best-Selling Products', 'text' => 'Products ranked by pieces sold.', 'icon' => 'icon-award', 'build' => [ProductReports::class, 'bestSelling'], 'filters' => ['dates', 'category']],
        'product-performance' => ['title' => 'Product Performance', 'text' => 'Sales against stock, with slow-moving products.', 'icon' => 'icon-trending-up', 'build' => [ProductReports::class, 'performance'], 'filters' => ['dates', 'category']],
        'valuation' => ['title' => 'Inventory Valuation', 'text' => 'Value of the stock at the selling price.', 'icon' => 'icon-layers', 'build' => [ProductReports::class, 'valuation'], 'filters' => ['category']],
    ],

    'Facilities' => [
        'reservations' => ['title' => 'Reservation', 'text' => 'Reservations with a stay inside the period.', 'icon' => 'icon-calendar', 'build' => [FacilityReports::class, 'reservations'], 'filters' => ['dates', 'facility', 'reservation_status']],
        'reservation-history' => ['title' => 'Reservation History', 'text' => 'When reservations were made, changed and by whom.', 'icon' => 'icon-clock', 'build' => [FacilityReports::class, 'history'], 'filters' => ['dates', 'facility', 'reservation_status']],
        'utilization' => ['title' => 'Facility Utilization', 'text' => 'Share of the days on which a facility was in use.', 'icon' => 'icon-pie-chart', 'build' => [FacilityReports::class, 'utilization'], 'filters' => ['dates', 'facility'], 'range' => 'month'],
        'facility-revenue' => ['title' => 'Facility Revenue', 'text' => 'Income of completed reservations per facility.', 'icon' => 'icon-dollar-sign', 'build' => [FacilityReports::class, 'revenue'], 'filters' => ['dates', 'facility']],
        'most-reserved' => ['title' => 'Most Reserved Facilities', 'text' => 'Facilities ranked by reservations.', 'icon' => 'icon-award', 'build' => [FacilityReports::class, 'mostReserved'], 'filters' => ['dates']],
        'pending-reservations' => ['title' => 'Pending Reservations', 'text' => 'Reservations that wait for a decision.', 'icon' => 'icon-loader', 'build' => [FacilityReports::class, 'pending'], 'filters' => ['facility']],
        'cancelled-reservations' => ['title' => 'Cancelled Reservations', 'text' => 'Cancellations with their reason and rate.', 'icon' => 'icon-slash', 'build' => [FacilityReports::class, 'cancelled'], 'filters' => ['dates', 'facility']],
        'availability' => ['title' => 'Facility Availability', 'text' => 'Free, partly booked and full days.', 'icon' => 'icon-check-square', 'build' => [FacilityReports::class, 'availability'], 'filters' => ['dates', 'facility'], 'range' => 'month'],
    ],

    'Financial' => [
        'daily-revenue' => ['title' => 'Daily Revenue', 'text' => 'Product and rental revenue per day.', 'icon' => 'icon-bar-chart-2', 'build' => [FinancialReports::class, 'daily'], 'filters' => ['dates'], 'range' => 'month'],
        'weekly-revenue' => ['title' => 'Weekly Revenue', 'text' => 'Product and rental revenue per week.', 'icon' => 'icon-bar-chart-2', 'build' => [FinancialReports::class, 'weekly'], 'filters' => ['dates'], 'range' => 'quarter'],
        'monthly-revenue' => ['title' => 'Monthly Revenue', 'text' => 'Product and rental revenue per month.', 'icon' => 'icon-bar-chart-2', 'build' => [FinancialReports::class, 'monthly'], 'filters' => ['dates']],
        'annual-revenue' => ['title' => 'Annual Revenue', 'text' => 'Product and rental revenue of the last five years.', 'icon' => 'icon-bar-chart-2', 'build' => [FinancialReports::class, 'annual'], 'filters' => []],
        'sales-summary' => ['title' => 'Sales Summary', 'text' => 'Product sales per category and orders per status.', 'icon' => 'icon-shopping-cart', 'build' => [FinancialReports::class, 'sales'], 'filters' => ['dates']],
        'rental-summary' => ['title' => 'Rental Revenue Summary', 'text' => 'Rental revenue per facility and month.', 'icon' => 'icon-home', 'build' => [FinancialReports::class, 'rentals'], 'filters' => ['dates', 'facility']],
        'transactions' => ['title' => 'Transaction History', 'text' => 'Orders and rentals in one list.', 'icon' => 'icon-list', 'build' => [FinancialReports::class, 'transactions'], 'filters' => ['dates', 'type', 'payment']],
        'payment-status' => ['title' => 'Payment Status Summary', 'text' => 'Paid and outstanding amounts.', 'icon' => 'icon-credit-card', 'build' => [FinancialReports::class, 'paymentStatus'], 'filters' => ['dates']],
    ],
];
