<?php

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\EncryptCookies as Middleware;

class EncryptCookies extends Middleware
{
    /**
     * The names of the cookies that should not be encrypted.
     *
     * @var array<int, string>
     */
    protected $except = [
        '_fbp',
        '_fbc',
        // The shared-host login bootstrap sends this host-only session cookie
        // directly before Laravel's response middleware runs.
        'bhuiyar_hutt_session',
    ];
}
