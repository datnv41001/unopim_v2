<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Stripe, Mailgun, SparkPost and others. This file provides a sane
    | default location for this type of information, allowing packages
    | to have a conventional place to find your various credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
    ],

    'ses' => [
        'key'    => env('SES_KEY'),
        'secret' => env('SES_SECRET'),
        'region' => env('SES_REGION', 'us-east-1'),
    ],

    'sparkpost' => [
        'secret' => env('SPARKPOST_SECRET'),
    ],

    'bulk' => [
        'chunk_size' => env('BULK_CHUNK_SIZE', 500),
    ],
    'media' => [
        'base_url' => rtrim(env('MEDIA_BASE_URL', ''), '/'),
    ],
    'defaults' => [
        'website' => env('DEFAULT_WEBSITE', 'https://daisanstore.com'),
        'display_url' => env('DEFAULT_DISPLAY_URL', 'https://daisanstore.com'),
    ],
];
