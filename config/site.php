<?php

return [

    // Public pages in the navigation bar and the footer: label, route, routes that mark it as active.
    'pages' => [
        ['Home', 'home.index', 'home.index'],
        ['Shop', 'shop.index', 'shop.*'],
        ['Facilities', 'user.facilities.index', 'user.facilities.*'],
        ['About Us', 'about.index', 'about.index'],
        ['Contact', 'home.contact', 'home.contact'],
    ],

];
