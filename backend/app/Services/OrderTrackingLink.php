<?php

namespace App\Services;

use App\Models\Order;
use LogicException;

class OrderTrackingLink
{
    public function pathFor(Order $order): string
    {
        $expires = (string) now()->addDays(30)->timestamp;

        return route('orders.track.sms', [
            'orderId' => $order->getKey(),
            'expires' => $expires,
            'token' => $this->token($order, $expires),
        ], false);
    }

    public function isValid(Order $order, $expires, $token): bool
    {
        return (string) config('app.key') !== ''
            && is_string($expires) && preg_match('/\A[0-9]{1,11}\z/', $expires)
            && (int) $expires > now()->timestamp
            && is_string($token) && preg_match('/\A[A-Za-z0-9_-]{43}\z/', $token)
            && hash_equals($this->token($order, $expires), $token);
    }

    private function token(Order $order, string $expires): string
    {
        $key = (string) config('app.key');
        if ($key === '') {
            throw new LogicException('The application signing key is missing.');
        }

        // The phone is an input to the signature, never part of the link itself.
        $message = implode("\n", ['masemart-order-tracking-v1', $order->getKey(), $expires, $order->phone]);

        return rtrim(strtr(base64_encode(hash_hmac('sha256', $message, $key, true)), '+/', '-_'), '=');
    }
}
