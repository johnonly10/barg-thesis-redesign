<?php

/*
|--------------------------------------------------------------------------
| Admin sidebar
|--------------------------------------------------------------------------
|
| Sections of the admin sidebar. "roles" lists the user types that see a
| section (ADM = admin, DIR = director). An item has a route, or children
| that have one. "active" adds route names that belong to the same item.
| This only decides what is shown; access is checked by the middleware.
|
*/

return [

    [
        'heading' => 'Overview',
        'roles' => ['ADM', 'DIR'],
        'items' => [
            ['label' => 'Dashboard', 'icon' => 'icon-grid', 'route' => 'admin.index'],
            ['label' => 'Facilities Dashboard', 'icon' => 'icon-home', 'route' => 'admin.facilities.dashboard'],
        ],
    ],
    [
        'heading' => 'Shop',
        'roles' => ['ADM'],
        'items' => [
            ['label' => 'Product Orders', 'icon' => 'icon-shopping-cart', 'route' => 'admin.orders', 'active' => ['admin.order.*']],
            ['label' => 'Products', 'icon' => 'icon-shopping-bag', 'children' => [
                ['label' => 'View Products', 'route' => 'admin.products', 'active' => ['admin.products.show', 'admin.product.edit', 'admin.archived-products', 'admin.archived-variants']],
                ['label' => 'Add Product', 'route' => 'admin.product.add'],
                ['label' => 'Product Attributes', 'route' => 'admin.product-attributes', 'active' => ['admin.product.attribute.edit', 'admin.archived-attributes']],
                ['label' => 'Add Product Attribute', 'route' => 'admin.product-attribute-add'],
            ]],
            ['label' => 'Stock Movements', 'icon' => 'icon-package', 'route' => 'admin.stock.index'],
            ['label' => 'Categories', 'icon' => 'icon-layers', 'children' => [
                ['label' => 'View Categories', 'route' => 'admin.categories', 'active' => ['admin.category.edit', 'admin.archived-categories']],
                ['label' => 'Add Category', 'route' => 'admin.category.add'],
            ]],
            ['label' => 'Promotions', 'icon' => 'icon-tag', 'route' => 'admin.promotions.index', 'active' => ['admin.promotions.*']],
        ],
    ],
    [
        'heading' => 'Facilities',
        'roles' => ['ADM'],
        'items' => [
            ['label' => 'Facility Reservations', 'icon' => 'icon-calendar', 'route' => 'admin.facilities.reservations', 'active' => ['admin.facilities.reservations.*']],
            ['label' => 'Reservation Calendar', 'icon' => 'icon-grid', 'route' => 'admin.facilities.calendar'],
            ['label' => 'Facilities', 'icon' => 'icon-map-pin', 'children' => [
                ['label' => 'View Facilities', 'route' => 'admin.facilities.index', 'active' => ['admin.facilities.show', 'admin.facilities.edit', 'admin.facilities.archive*']],
                ['label' => 'Add Facility', 'route' => 'admin.facility.create'],
                ['label' => 'Manage Add-ons', 'route' => 'admin.addons', 'active' => ['admin.addons.edit', 'admin.addons.archive']],
                ['label' => 'Create Add-on', 'route' => 'admin.addons.create'],
            ]],
        ],
    ],
    [
        'heading' => 'Website',
        'roles' => ['ADM'],
        'items' => [
            ['label' => 'Messages', 'icon' => 'icon-mail', 'route' => 'admin.contacts', 'active' => ['admin.contact*']],
            ['label' => 'Reviews', 'icon' => 'icon-star', 'route' => 'admin.reviews'],
            ['label' => 'Slides', 'icon' => 'icon-image', 'route' => 'admin.slides', 'active' => ['admin.slide.*']],
        ],
    ],
    [
        'heading' => 'People',
        'roles' => ['ADM'],
        'items' => [
            ['label' => 'Users', 'icon' => 'icon-users', 'route' => 'admin.users', 'active' => ['admin.users.*']],
            ['label' => 'Colleges', 'icon' => 'icon-book', 'children' => [
                ['label' => 'Manage Colleges', 'route' => 'admin.colleges.index', 'active' => ['admin.colleges.edit', 'admin.colleges.archive']],
                ['label' => 'Add Colleges', 'route' => 'admin.colleges.create'],
            ]],
            ['label' => 'Courses', 'icon' => 'icon-book-open', 'children' => [
                ['label' => 'Manage Courses', 'route' => 'admin.courses.index', 'active' => ['admin.courses.edit', 'admin.courses.archive']],
                ['label' => 'Add Courses', 'route' => 'admin.courses.create'],
            ]],
            ['label' => 'Positions', 'icon' => 'icon-briefcase', 'children' => [
                ['label' => 'Manage Positions', 'route' => 'positions.index', 'active' => ['positions.edit', 'positions.archive']],
                ['label' => 'Add Positions', 'route' => 'positions.create'],
            ]],
            ['label' => 'Signatures', 'icon' => 'icon-pen-tool', 'children' => [
                ['label' => 'Manage Signatures', 'route' => 'admin.signatures.index', 'active' => ['admin.signatures.edit', 'admin.signatures.archive']],
                ['label' => 'Add Signature', 'route' => 'admin.signatures.create'],
            ]],
        ],
    ],
    [
        'heading' => 'Reports',
        'roles' => ['ADM', 'DIR'],
        'items' => [
            ['label' => 'Report Center', 'icon' => 'icon-file-text', 'route' => 'admin.report-center.index', 'active' => ['admin.report-center.*']],
            ['label' => 'Visitor Conversion', 'icon' => 'icon-trending-up', 'route' => 'admin.reports.conversions'],
            ['label' => 'Product Reports', 'icon' => 'icon-bar-chart-2', 'children' => [
                ['label' => 'Sales Charts', 'route' => 'admin.reports'],
                ['label' => 'Sales', 'route' => 'admin.report-statements', 'active' => ['admin.report-statement']],
                ['label' => 'Products', 'route' => 'admin.report-product'],
                ['label' => 'Product List', 'route' => 'admin.report.product-list'],
                ['label' => 'Inventory', 'route' => 'admin.report-inventory'],
            ]],
            ['label' => 'Facility Reports', 'icon' => 'icon-pie-chart', 'children' => [
                ['label' => 'Sales', 'route' => 'admin.facility-statement'],
            ]],
        ],
    ],
];
