<?php

namespace App\Services;

use App\Models\SteadfastSetting;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class SteadfastTrackingService
{
    public const BASE_URL = 'https://portal.packzy.com/api/v1';

    private const LABELS = [
        'pending' => 'Pending with courier',
        'in_review' => 'Under review by the courier',
        'picked_up' => 'Picked up by the courier',
        'in_transit' => 'In transit',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
        'delivered_approval_pending' => 'Delivered — awaiting approval',
        'partial_delivered' => 'Partially delivered',
        'partial_delivered_approval_pending' => 'Partially delivered — awaiting approval',
        'cancelled' => 'Delivery cancelled by the courier',
        'cancelled_approval_pending' => 'Cancellation awaiting approval',
        'unknown_approval_pending' => 'Courier status awaiting review',
        'hold' => 'Delivery on hold',
        'returned' => 'Parcel returned',
        'unknown' => 'No status reported by the courier yet',
    ];

    public static function cacheKey(string $id, string $invoice): string
    {
        return 'order-tracking:steadfast:v2:' . hash('sha256', $id . ':' . $invoice);
    }

    public function forOrders(iterable $orders): array
    {
        $results = [];
        $pending = [];

        foreach ($orders as $order) {
            $id = (string) $order->consignmentId;
            if (strcasecmp(trim((string) $order->courier_name), 'Steadfast') !== 0
                || ! preg_match('/\A[1-9][0-9]{0,18}\z/', $id)) {
                continue;
            }

            $invoice = (string) $order->orderId;
            $key = self::cacheKey($id, $invoice);
            $empty = ['id' => $id, 'code' => null, 'status' => null, 'events' => []];
            $cached = Cache::get($key);
            $results[$order->id] = $cached ?? $empty;
            if ($cached === null) {
                $pending[$order->id] = [$id, $invoice, $key];
            }
        }

        if (! $pending) {
            return $results;
        }

        try {
            $credentials = SteadfastSetting::credentials();
        } catch (DecryptException $exception) {
            return $results;
        }
        if (! $credentials['api_key'] || ! $credentials['secret_key']) {
            return $results;
        }

        try {
            $responses = Http::pool(function (Pool $pool) use ($pending, $credentials) {
                $headers = ['Api-Key' => $credentials['api_key'], 'Secret-Key' => $credentials['secret_key']];
                foreach ($pending as $orderId => [$id, $invoice]) {
                    $pool->as('status:' . $orderId)->acceptJson()->withHeaders($headers)
                        ->withOptions(['allow_redirects' => false, 'connect_timeout' => 2])->timeout(4)
                        ->get(self::BASE_URL . '/status_by_cid/' . $id);

                    if (preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $invoice)) {
                        $pool->as('history:' . $orderId)->acceptJson()->withHeaders($headers)
                            ->withOptions(['allow_redirects' => false, 'connect_timeout' => 2])->timeout(4)
                            ->get(self::BASE_URL . '/trackings_by_invoice/' . rawurlencode($invoice));
                    }
                }
            });
        } catch (TransferException $exception) {
            // The store's own order status still works during an upstream outage.
            $responses = [];
        }

        foreach ($pending as $orderId => [$id, $invoice, $key]) {
            $status = $this->payload($responses['status:' . $orderId] ?? null);
            $history = $this->payload($responses['history:' . $orderId] ?? null);
            $deliveryStatus = $status['delivery_status'] ?? $history['delivery_status'] ?? null;
            $code = $status['tracking_code'] ?? $history['tracking_code'] ?? data_get($history, 'consignment.tracking_code');
            $results[$orderId] = [
                'id' => $id,
                'code' => is_string($code) && preg_match('/\A[A-Za-z0-9_-]{4,64}\z/', $code) ? $code : null,
                'status' => is_string($deliveryStatus) ? self::LABELS[strtolower(trim($deliveryStatus))] ?? null : null,
                'events' => $this->events($history['tracking'] ?? []),
            ];
            Cache::put($key, $results[$orderId], $status || $history ? 60 : 20);
        }

        return $results;
    }

    private function payload($response): array
    {
        if (! $response instanceof Response || ! $response->successful()) {
            return [];
        }

        $data = $response->json();

        return is_array($data) && (! isset($data['status']) || in_array($data['status'], [200, '200'], true)) ? $data : [];
    }

    private function events($entries): array
    {
        $events = [];
        foreach (is_array($entries) ? array_slice($entries, 0, 50) : [] as $entry) {
            if (! is_array($entry) || ! empty($entry['is_private']) || ! empty($entry['is_internal'])) {
                continue;
            }

            $text = $this->eventText($entry['text'] ?? null, 350);
            if ($text === null) {
                continue;
            }

            $events[] = [
                'text' => $text,
                'at' => $this->eventText($entry['created_at'] ?? $entry['date'] ?? $entry['time'] ?? null, 64),
            ];
        }

        return $events;
    }

    private function eventText($text, int $limit): ?string
    {
        if (! is_string($text)) {
            return null;
        }

        $text = trim(strip_tags($text));

        return $text === '' ? null : mb_substr($text, 0, $limit);
    }
}
