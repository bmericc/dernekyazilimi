<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'lists_domain' => env('MAILGUN_LISTS_DOMAIN'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // NetGSM SMS API v3 (HTTPS, Bearer token); the token is fetched with the API key.
    'netgsm' => [
        'base_url'   => env('NETGSM_BASE_URL', 'https://ext-api.netgsm.com.tr'),
        'auth_url'   => env('NETGSM_AUTH_URL', 'https://ext-api.netgsm.com.tr'),
        'api_key'    => env('NETGSM_API_KEY'),
        'originator' => env('NETGSM_ORGINATOR'), // Sender name (msgheader), exactly as registered.
        'timeout'    => 30,
    ],

    // Human check of the public payment forms; off while either key is empty.
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    'postfixadmin' => [
        'server' => env('POSTFIXADMIN_SERVER'),
        'username' => env('POSTFIXADMIN_USERNAME'),
        'password' => env('POSTFIXADMIN_PASSWORD'),
    ],

];
