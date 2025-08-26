<?php
return [
    'odoo15_servers' => [
        'server1' => [
            'url' => env('ODOO15_SERVER1_URL'),
            'db' => env('ODOO15_SERVER1_DB'),
            'username' => env('ODOO15_SERVER1_USERNAME'),
            'password' => env('ODOO15_SERVER1_PASSWORD'),
        ],
        'server2' => [
            'url' => env('ODOO15_SERVER2_URL'),
            'db' => env('ODOO15_SERVER2_DB'),
            'username' => env('ODOO15_SERVER2_USERNAME'),
            'password' => env('ODOO15_SERVER2_PASSWORD'),
        ],
        'server3' => [
            'url' => env('ODOO15_SERVER3_URL'),
            'db' => env('ODOO15_SERVER3_DB'),
            'username' => env('ODOO15_SERVER3_USERNAME'),
            'password' => env('ODOO15_SERVER3_PASSWORD'),
        ],
    ],
    'v17' => [
        'url' => env('ODOO17_URL'),
        'db' => env('ODOO17_DB'),
        'username' => env('ODOO17_USERNAME'),
        'password' => env('ODOO17_PASSWORD'),
    ],
    'v18' => [
        'url' => env('ODOO18_URL'),
        'db' => env('ODOO18_DB'),
        'username' => env('ODOO18_USERNAME'),
        'password' => env('ODOO18_PASSWORD'),
    ],
    
];
