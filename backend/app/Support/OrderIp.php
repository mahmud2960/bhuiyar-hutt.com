<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderIp
{
    const REQUEST_ATTRIBUTE = 'order_client_ip';

    public static function normalize(?string $ip): ?string
    {
        if (!$ip || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return null;
        }

        $binary = inet_pton($ip);

        // Treat native IPv4 and the equivalent IPv4-mapped IPv6 as the same address.
        if (strlen($binary) === 16 && substr($binary, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
            $binary = substr($binary, 12);
        }

        return inet_ntop($binary);
    }

    public static function fromCheckout(Request $request): ?string
    {
        return $request->attributes->get(self::REQUEST_ATTRIBUTE);
    }

    public static function record(Order $order, ?string $ip, string $source, ?string $device = null): void
    {
        if ($ip !== null) {
            DB::table('order_ip_logs')->insert([
                'order_id' => $order->getKey(),
                'ip' => $ip,
                'source' => $source,
                'created_at' => now(),
            ]);
        }

        if ($device !== null) {
            DB::table('order_device_logs')->insert(['order_id' => $order->getKey(), 'device_id' => $device]);
        }
    }
}
