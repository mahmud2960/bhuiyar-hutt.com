<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

/*
|--------------------------------------------------------------------------
| Check If The Application Is Under Maintenance
|--------------------------------------------------------------------------
|
| If the application is in maintenance / demo mode via the "down" command
| we will load this file so that any pre-rendered content can be shown
| instead of starting the framework, which could cause an exception.
|
*/

if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

/*
|--------------------------------------------------------------------------
| Register The Auto Loader
|--------------------------------------------------------------------------
|
| Composer provides a convenient, automatically generated class loader for
| this application. We just need to utilize it! We'll simply require it
| into the script here so we don't need to manually load our classes.
|
*/

require __DIR__.'/../vendor/autoload.php';

/*
|--------------------------------------------------------------------------
| Run The Application
|--------------------------------------------------------------------------
|
| Once we have the application, we can handle the incoming request using
| the application's HTTP kernel. Then, we will send the response back
| to this client's browser, allowing them to enjoy our application.
|
*/

$app = require_once __DIR__.'/../bootstrap/app.php';

$kernel = $app->make(Kernel::class);

$request = Request::capture();

// Some shared-host PHP handlers omit queued Laravel cookies on the admin
// login response. Bootstrap the login session at the front controller so the
// CSRF token and the following POST always share the same session ID.
if ($request->is('admin/login')) {
    $cookieName = 'bhuiyar_hutt_session';
    $sessionId = $request->cookies->get($cookieName);

    if (!is_string($sessionId) || !preg_match('/^[A-Za-z0-9]{40}$/', $sessionId)) {
        $sessionId = bin2hex(random_bytes(20));
        $request->cookies->set($cookieName, $sessionId);

        setcookie($cookieName, $sessionId, [
            'expires' => time() + (120 * 60),
            'path' => '/',
            'secure' => $request->isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

$response = $kernel->handle(
    $request
)->send();

$kernel->terminate($request, $response);
