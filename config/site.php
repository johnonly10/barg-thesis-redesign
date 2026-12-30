<?php

return [

    // Cancel unpaid orders that were not claimed, see orders:cancel-unpaid-orders. Every customer gets an email.
    // Switch it off with AUTO_CANCEL_UNPAID_ORDERS=false, for example on a computer with sample data.
    'auto_cancel_orders' => env('AUTO_CANCEL_UNPAID_ORDERS', true),

    // Public pages in the navigation bar and the footer: label, route, routes that mark it as active.
    'pages' => [
        ['Home', 'home.index', 'home.index'],
        ['Shop', 'shop.index', 'shop.*'],
        ['Facilities', 'user.facilities.index', 'user.facilities.*'],
        ['About Us', 'about.index', 'about.index'],
        ['Contact', 'home.contact', 'home.contact'],
    ],

];
