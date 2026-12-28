<?php

return [
    'tracking' => [
        'gtm_id' => env('GTM_ID'),
        'meta_pixel_id' => env('META_PIXEL_ID'),
    ],

    'meta_capi' => [
        'dataset_id' => env('META_CAPI_DATASET_ID', env('META_PIXEL_ID')),
        'access_token' => env('META_CAPI_ACCESS_TOKEN'),
        'graph_version' => env('META_CAPI_GRAPH_VERSION'),
        'test_event_code' => env('META_CAPI_TEST_EVENT_CODE'),
    ],

    'ga4_server' => [
        'measurement_id' => env('GA4_MEASUREMENT_ID'),
        'api_secret' => env('GA4_API_SECRET'),
        'enabled' => env('GA4_SERVER_ENABLED', false),
    ],

    'steadfast' => [
        'api_key' => env('STEADFAST_API_KEY'),
        'secret_key' => env('STEADFAST_SECRET_KEY'),
        'webhook_token' => env('STEADFAST_BEARER_TOKEN'),
    ],

    'pathao' => [
        'webhook_secret' => env('PATHAO_WEBHOOK_SECRET'),
    ],

    'droploo' => [
        'app_key' => env('DROPLOO_APP_KEY'),
        'app_secret' => env('DROPLOO_APP_SECRET'),
        'username' => env('DROPLOO_USERNAME'),
    ],

    'fraud_checker' => [
        'url' => env('FRAUD_CHECKER_URL', 'https://smsoft.net/fraud/api/v1/check'),
        'api_key' => env('FRAUD_CHECKER_API_KEY'),
        'origin' => env('APP_URL'),
    ],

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
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect' => env('FACEBOOK_REDIRECT_URI'),
    ],


    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],


];
