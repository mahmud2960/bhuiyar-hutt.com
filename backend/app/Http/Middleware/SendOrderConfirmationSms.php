<?php

namespace App\Http\Middleware;

use App\Models\Order;
use App\Services\BulkSmsBdService;
use App\Services\OrderConfirmationSms;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SendOrderConfirmationSms
{
    public const CREATED_ORDER = 'confirmation_sms_created_order';

    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $order = $request->attributes->get(self::CREATED_ORDER);
        if ($response->getStatusCode() !== Response::HTTP_CREATED || ! ($order instanceof Order)) {
            return;
        }

        // Only the request that actually created the order can attempt a send.
        $request->attributes->remove(self::CREATED_ORDER);
        app(OrderConfirmationSms::class)->sendFor($order, app(BulkSmsBdService::class));
    }
}
