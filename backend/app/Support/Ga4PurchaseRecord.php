<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderGa4Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class Ga4PurchaseRecord
{
    public static function available(): bool
    {
        return Schema::hasTable('order_ga4_purchases');
    }

    public static function checkoutContext(Request $request, string $sourcePath): array
    {
        $clientId = trim((string) $request->input('ga_client_id'));
        if (!preg_match('/\A[0-9]{1,20}\.[0-9]{1,20}\z/', $clientId)) {
            $cookie = trim((string) $request->cookie('_ga'));
            $clientId = preg_match('/\AGA\d+\.\d+\.([0-9]{1,20}\.[0-9]{1,20})\z/', $cookie, $match)
                ? $match[1]
                : '';
        }

        $sessionId = trim((string) $request->input('ga_session_id'));
        if (!preg_match('/\A[0-9]{1,20}\z/', $sessionId)) {
            $sessionId = '';
        }

        return [
            'source_path' => $sourcePath,
            'client_id' => $clientId ?: null,
            'session_id' => $sessionId ?: null,
            'state' => $clientId ? 'pending' : 'missing_client',
        ];
    }

    public static function capture(Order $order, array $context): void
    {
        try {
            if (!self::available()) {
                return;
            }
            DB::transaction(function () use ($order, $context) {
                $record = new OrderGa4Purchase();
                $record->forceFill($context + [
                    'order_id' => $order->id,
                    'event_id' => 'masemart_ga4_' . Str::uuid(),
                ])->save();
            });
        } catch (Throwable) {
            Log::warning('Could not record GA4 purchase metadata.', ['order_id' => $order->id]);
        }
    }
}
