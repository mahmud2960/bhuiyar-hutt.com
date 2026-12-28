<?php

return [
    'turnstile_required' => env('CHECKOUT_TURNSTILE_REQUIRED', false),
    'site_key' => env('CHECKOUT_TURNSTILE_SITE_KEY'),
    'secret_key' => env('CHECKOUT_TURNSTILE_SECRET_KEY'),
    'hostnames' => implode(',', array_unique(array_filter([
        parse_url(env('APP_URL', 'http://localhost'), PHP_URL_HOST),
        ...array_map('trim', explode(',', env('CHECKOUT_TURNSTILE_HOSTNAMES', ''))),
    ]))),
];
