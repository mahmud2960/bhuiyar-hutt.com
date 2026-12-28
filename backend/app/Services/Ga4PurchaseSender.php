<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderGa4Purchase;
use App\Support\Ga4ServerCredentials;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class Ga4PurchaseSender
{
    public function send(int $orderId): bool
    {
        $credentials = Ga4ServerCredentials::resolve();
        if (!$credentials || !OrderGa4Purchase::query()->whereKey($orderId)->exists()) {
            return false;
        }

        $claim = DB::transaction(function () use ($orderId, $credentials) {
            $order = Order::with('orderDetails.product')->lockForUpdate()->find($orderId);
            $record = OrderGa4Purchase::whereKey($orderId)->lockForUpdate()->first();
            if (!$order || !$record || $record->state === 'sent' || !$record->client_id) {
                return null;
            }

            if ($record->request_payload === null) {
                $record->request_payload = $this->payload($order, $record);
            }
            if (!$record->request_payload) {
                $record->state = 'failed';
                $record->api_response = ['error' => 'invalid_order_payload'];
                $record->save();
                return null;
            }

            $record->state = 'processing';
            $record->attempts = (int) $record->attempts + 1;
            $record->attempted_at = now()->timestamp;
            $record->save();

            return [
                'measurement_id' => $credentials[0],
                'api_secret' => $credentials[1],
                'payload' => $record->request_payload,
                'attempt' => $record->attempts,
            ];
        });

        if (!$claim) {
            return false;
        }

        $sent = false;
        $receipt = ['result' => 'transport_error'];
        try {
            $url = 'https://www.google-analytics.com/mp/collect?' . http_build_query([
                'measurement_id' => $claim['measurement_id'],
                'api_secret' => $claim['api_secret'],
            ]);
            $response = Http::acceptJson()->asJson()->timeout(8)
                ->withOptions(['allow_redirects' => false, 'connect_timeout' => 3])
                ->post($url, $claim['payload']);
            $sent = $response->status() === 204;
            $receipt = ['http_status' => $response->status()];
        } catch (Throwable) {
            // Credentials and customer identifiers must never reach application logs.
        }

        return DB::transaction(function () use ($orderId, $claim, $sent, $receipt) {
            $record = OrderGa4Purchase::whereKey($orderId)->lockForUpdate()->first();
            if (!$record || (int) $record->attempts !== (int) $claim['attempt']) {
                return false;
            }
            $record->state = $sent ? 'sent' : 'failed';
            $record->sent_at = $sent ? now()->timestamp : null;
            $record->api_response = $receipt;
            if ($sent) {
                $record->request_payload = null;
                $record->client_id = null;
                $record->session_id = null;
            }
            return $record->save() && $sent;
        });
    }

    private function payload(Order $order, OrderGa4Purchase $record): ?array
    {
        $items = $order->orderDetails->map(function ($detail) {
            if ((int) $detail->product_id < 1 || (int) $detail->qty < 1 || (float) $detail->price < 0) {
                return null;
            }
            return [
                'item_id' => (string) $detail->product_id,
                'item_name' => mb_substr((string) ($detail->product?->name ?: 'Product ' . $detail->product_id), 0, 100),
                'price' => round((float) $detail->price, 2),
                'quantity' => (int) $detail->qty,
            ];
        })->filter()->values()->all();

        $value = (float) $order->price;
        if (!$items || !is_finite($value) || $value <= 0 || !$order->created_at) {
            return null;
        }

        $params = [
            'transaction_id' => (string) $order->orderId,
            'currency' => 'BDT',
            'value' => round($value, 2),
            'shipping' => round((float) $order->area, 2),
            'items' => $items,
            'engagement_time_msec' => 1,
        ];
        if ($record->session_id) {
            $params['session_id'] = (int) $record->session_id;
        }
        $source = rtrim((string) config('app.url'), '/');
        if (preg_match('#\Ahttps://[^/?\#]+(?:/[^?\#]*)?\z#i', $source)
            && preg_match('#\A/(?:checkout|lp/[^/?\#]+)\z#', $record->source_path)) {
            $params['page_location'] = $source . $record->source_path;
        }
        $params['event_id'] = $record->event_id;

        return [
            'client_id' => $record->client_id,
            'timestamp_micros' => $order->created_at->timestamp * 1000000,
            'events' => [[
                'name' => 'purchase',
                'params' => $params,
            ]],
        ];
    }
}
