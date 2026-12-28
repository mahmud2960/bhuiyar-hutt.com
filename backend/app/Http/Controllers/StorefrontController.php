<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StorefrontController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        $indexPath = public_path('storefront/index.html');

        abort_unless(is_file($indexPath), 503, 'Storefront build is not available.');

        $headers = [
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ];
        if ($request->routeIs('orders.track')) {
            $headers['Referrer-Policy'] = 'no-referrer';
            $headers['X-Robots-Tag'] = 'noindex, nofollow';
        }

        return response()->file($indexPath, $headers);
    }
}
