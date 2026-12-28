<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SteadfastSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class SteadfastDeliverySync
{
    private const CURSOR_KEY = 'steadfast:delivery-sync:cursor';
    private const FINAL_STORE_STATUSES = ['delivered', 'paid', 'cancel', 'request return', 'return', 'damage', 'missing', 'transferred'];

    public function candidates(): Builder
    {
        return Order::query()
            ->where('is_deleted', false)
            ->whereRaw('LOWER(TRIM(courier_name)) = ?', ['steadfast'])
            ->whereNotNull('consignmentId')
            ->where('consignmentId', '<>', '0')
            ->where(function (Builder $query) {
                $query->whereNull('order_status')->orWhereNotIn('order_status', self::FINAL_STORE_STATUSES);
            });
    }

    public function applyStatus(string $consignment, string $invoice, mixed $courierStatus): int
    {
        if (! is_string($courierStatus) || ! preg_match('/\A[1-9][0-9]{0,18}\z/', $consignment) || blank($invoice)) {
            return 0;
        }

        $normalized = preg_replace('/[\s-]+/', '_', strtolower(trim($courierStatus)));
        $next = match ($normalized) {
            'in_review' => 'shipping',
            'pending' => 'on the way',
            'delivered', 'delivery_success', 'consignment_has_been_marked_as_delivered' => 'delivered',
            default => null,
        };
        if ($next === null) {
            return 0;
        }

        $query = $this->candidates()->where('consignmentId', $consignment)->where('orderId', $invoice);
        if ($next !== 'delivered') {
            // Guard the write itself so late or repeated updates cannot move the order backwards.
            $allowed = $next === 'shipping' ? ['pending'] : ['pending', 'shipping'];
            $query->where(fn (Builder $query) => $query->whereNull('order_status')->orWhereIn('order_status', $allowed));
        }

        $updated = $query->update(['order_status' => $next]);
        if ($updated > 0) {
            Cache::forget(SteadfastTrackingService::cacheKey($consignment, $invoice));
        }

        return $updated;
    }

    public function reconcile(): array
    {
        try {
            $credentials = SteadfastSetting::credentials();
        } catch (DecryptException $exception) {
            return [0, 'Steadfast credentials could not be decrypted.'];
        }
        if (blank($credentials['api_key']) || blank($credentials['secret_key'])) {
            return [0, 'Steadfast API credentials are not configured.'];
        }

        $cursor = (int) Cache::get(self::CURSOR_KEY, 0);
        $orders = $this->candidates()->where('id', '>', $cursor)->orderBy('id')
            ->limit(40)->get(['id', 'consignmentId', 'orderId']);
        if ($orders->isEmpty() && $cursor > 0) {
            Cache::forget(self::CURSOR_KEY);
            $orders = $this->candidates()->orderBy('id')->limit(40)->get(['id', 'consignmentId', 'orderId']);
        }

        $client = Http::acceptJson()->withHeaders([
            'Api-Key' => $credentials['api_key'],
            'Secret-Key' => $credentials['secret_key'],
        ])->withOptions(['allow_redirects' => false, 'connect_timeout' => 2])->timeout(4);

        $updated = 0;
        foreach ($orders as $order) {
            $consignment = (string) $order->consignmentId;
            if (preg_match('/\A[1-9][0-9]{0,18}\z/', $consignment) && filled($order->orderId)) {
                try {
                    $response = $client->get(SteadfastTrackingService::BASE_URL . '/status_by_cid/' . $consignment);
                } catch (ConnectionException $exception) {
                    return [$updated, 'Could not reach Steadfast. The next run will retry.'];
                }

                if (in_array($response->status(), [401, 403, 429], true) || $response->serverError()) {
                    return [$updated, 'Steadfast sync stopped with HTTP ' . $response->status() . '.'];
                }
                if ($response->successful() && in_array($response->json('status'), [200, '200'], true)) {
                    $updated += $this->applyStatus($consignment, (string) $order->orderId, $response->json('delivery_status'));
                }
            }
            Cache::put(self::CURSOR_KEY, $order->id, now()->addDay());
        }

        return [$updated, null];
    }
}
