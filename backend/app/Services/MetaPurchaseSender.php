<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderMetaPurchase;
use App\Support\MetaCapiCredentials;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class MetaPurchaseSender
{
    private const LEASE_SECONDS = 90;
    private const UNCERTAIN_RETRY_SECONDS = 24 * 60 * 60;
    private const MAX_EVENT_AGE = 7 * 24 * 60 * 60;
    private const INVALID_ORDER_STATUSES = ['cancel', 'cancelled', 'canceled', 'fake', 'fraud', 'return', 'returned', 'request return'];

    public static function isProcessing(?OrderMetaPurchase $record): bool
    {
        return in_array($record?->state, ['processing', OrderMetaPurchase::AD_PROCESSING], true)
            && ($record->attempted_at + self::LEASE_SECONDS) > now()->timestamp;
    }

    public static function state(Order $order, ?OrderMetaPurchase $record, ?bool $credentialsReady = null): array
    {
        if ($record?->state === 'sent') {
            return ['Sent Successfully', null, false];
        }
        if (self::isProcessing($record)) {
            return ['Processing', null, false];
        }
        if ($reason = self::blockedReason($order, $record, $credentialsReady)) {
            return ['Blocked', $reason, false];
        }
        if (in_array($record->state, [OrderMetaPurchase::AD_FAILED, OrderMetaPurchase::AD_PROCESSING], true)) {
            return ['Failed', 'Meta has not confirmed receipt. Retry uses the same Event ID.', true];
        }
        return ['Not Sent', null, true];
    }

    private static function blockedReason(Order $order, ?OrderMetaPurchase $record, ?bool $credentialsReady = null): ?string
    {
        $now = now()->timestamp;
        if ($record?->blocked_by !== null) {
            return 'This order was marked fake or blocked from Meta.';
        }
        if ($order->is_deleted || in_array(strtolower(trim((string) $order->order_status)), self::INVALID_ORDER_STATUSES, true)) {
            return 'Cancelled, returned, deleted or fake orders cannot be sent.';
        }
        if (strtolower(trim((string) $order->payment_type)) !== 'cod') {
            return 'Only website COD orders can be sent.';
        }
        if ($record?->state === OrderMetaPurchase::AD_NO_CONSENT) {
            return 'No checkout permission for Meta matching was recorded.';
        }
        if (!in_array($record?->state, [OrderMetaPurchase::AD_READY, OrderMetaPurchase::AD_FAILED, OrderMetaPurchase::AD_PROCESSING], true)) {
            return 'No paid Meta ad click was recorded for this order.';
        }
        if (!$record->matching_consent && !(str_starts_with($record->source_path, '/lp/') && $record->getRawOriginal('fbc'))) {
            return 'No checkout permission for Meta matching was recorded.';
        }
        if (!$record->getRawOriginal('client_user_agent')) {
            return 'No customer browser information was recorded at checkout.';
        }
        $eventTime = $order->created_at?->timestamp;
        if (!$eventTime || $eventTime > $now || $eventTime <= $now - self::MAX_EVENT_AGE) {
            return 'The order placement time is missing or outside the Meta submission window.';
        }
        if ($record->uncertain_since && $record->uncertain_since <= $now - self::UNCERTAIN_RETRY_SECONDS) {
            return 'An earlier request may have reached Meta; reconcile in Events Manager before taking further action.';
        }
        if (!($credentialsReady ?? (MetaCapiCredentials::resolve() !== null))) {
            return 'Backend Meta Conversions API is not configured.';
        }
        return null;
    }

    public function send(int $orderId, int $adminId): array
    {
        $credentials = MetaCapiCredentials::resolve();
        try {
            $claim = DB::transaction(function () use ($orderId, $adminId, $credentials) {
                $order = Order::lockForUpdate()->findOrFail($orderId);
                $record = OrderMetaPurchase::whereKey($orderId)->lockForUpdate()->first();
                [$state, $reason, $canSend] = self::state($order, $record, $credentials !== null);
                if (!$canSend) {
                    return ['result' => [$state === 'Sent Successfully', $reason ?? $state]];
                }

                $snapshot = $record->request_payload;
                if ($snapshot !== null && $snapshot['dataset'] !== $credentials[0]) {
                    return ['result' => [false, 'Restore the original Meta Dataset ID before retrying.']];
                }
                if ($snapshot === null) {
                    $payload = $this->event($order, $record);
                    if ($payload === null) {
                        return ['result' => [false, 'Valid order items, value, browser details, matching data and HTTPS site URL are required.']];
                    }
                    $snapshot = ['dataset' => $credentials[0], 'event' => $payload];
                }
                $priorUncertainty = $record->uncertain_since;
                $attempt = $record->attempts + 1;
                $record->forceFill([
                    'state' => OrderMetaPurchase::AD_PROCESSING, 'attempts' => $attempt, 'attempted_by' => $adminId,
                    'attempted_at' => now()->timestamp, 'uncertain_since' => $priorUncertainty ?? now()->timestamp,
                    'request_payload' => $snapshot,
                ])->save();

                return ['event' => $snapshot['event'], 'attempt' => $attempt, 'prior_uncertainty' => $priorUncertainty];
            });
        } catch (\Illuminate\Contracts\Encryption\DecryptException) {
            return [false, 'Stored Meta details cannot be decrypted. Check the backend APP_KEY.'];
        }

        if (isset($claim['result'])) {
            return $claim['result'];
        }

        [$dataset, $version, $token] = $credentials;
        $body = ['data' => [$claim['event']]];
        if (!app()->environment('production') && filled(config('services.meta_capi.test_event_code'))) {
            $body['test_event_code'] = config('services.meta_capi.test_event_code');
        }

        // Retain the order lock through the bounded request so a concurrent cancel
        // cannot commit between the final eligibility check and dispatch.
        return DB::transaction(function () use ($orderId, $claim, $dataset, $version, $token, $body) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            $record = OrderMetaPurchase::whereKey($orderId)->where('attempts', $claim['attempt'])->lockForUpdate()->first();
            if (!$record || $record->state !== OrderMetaPurchase::AD_PROCESSING) {
                return [false, 'This attempt is no longer active.'];
            }
            if ($reason = self::blockedReason($order, $record, true)) {
                $record->forceFill(['state' => OrderMetaPurchase::AD_FAILED, 'uncertain_since' => $claim['prior_uncertainty']])->save();
                return [false, $reason];
            }

            return $this->dispatch($record, $claim['prior_uncertainty'], $dataset, $version, $token, $body);
        });
    }

    private function dispatch(OrderMetaPurchase $record, ?int $priorUncertainty, string $dataset, string $version, string $token, array $body): array
    {
        $sent = false;
        $uncertain = true;
        $receipt = ['result' => 'transport_error'];
        try {
            $response = Http::acceptJson()->withToken($token)->timeout(12)
                ->withOptions(['allow_redirects' => false, 'connect_timeout' => 3])
                ->post("https://graph.facebook.com/{$version}/{$dataset}/events", $body);
            $received = $response->json('events_received');
            $sent = $response->successful() && $received === 1 && !$response->json('error');
            $uncertain = !$sent && !($response->status() >= 400 && $response->status() < 500
                && $response->status() !== 408 && is_numeric($response->json('error.code')));
            $receipt = ['http_status' => $response->status(), 'events_received' => is_int($received) ? $received : null];
            foreach (['error.code', 'error.error_subcode'] as $field) {
                $value = $response->json($field);
                if (is_int($value)) {
                    $receipt[$field] = $value;
                }
            }
            $trace = $response->json('fbtrace_id') ?? $response->json('error.fbtrace_id');
            if (is_string($trace) && preg_match('/\A[A-Za-z0-9_-]{1,100}\z/', $trace)) {
                $receipt['fbtrace_id'] = $trace;
            }
        } catch (Throwable) {
            // Do not log credentials, hashed matches, or the upstream exception text.
        }

        $record->forceFill([
            'state' => $sent ? 'sent' : OrderMetaPurchase::AD_FAILED,
            'sent_at' => $sent ? now()->timestamp : null,
            'uncertain_since' => $sent ? null : ($uncertain ? $record->uncertain_since : $priorUncertainty),
            'api_response' => $receipt,
        ]);
        if ($sent) {
            $record->forceFill(['request_payload' => null, 'fbp' => null, 'fbc' => null, 'client_user_agent' => null]);
        }
        $saved = $record->save();

        return $sent && $saved ? [true, 'Purchase sent to Meta.'] : [false, 'Meta receipt was not confirmed. Check Meta Tracking Status.'];
    }

    private function event(Order $order, OrderMetaPurchase $record): ?array
    {
        $source = rtrim((string) config('app.url'), '/');
        $path = $record->source_path;
        $value = (float) $order->price;
        if (!preg_match('#\Ahttps://[^/?\#]+(?:/[^?\#]*)?\z#i', $source)
            || !preg_match('#\A/(?:checkout|lp/[^/?\#]+)\z#', $path) || !is_finite($value) || $value <= 0) {
            return null;
        }
        $items = $order->orderDetails()->without('product')->get(['product_id', 'qty', 'price']);
        if ($items->isEmpty() || $items->contains(fn ($item) => (int) $item->product_id < 1 || (int) $item->qty < 1 || (float) $item->price < 0)) {
            return null;
        }
        $contents = $items->map(fn ($item) => [
            'id' => (string) $item->product_id, 'quantity' => (int) $item->qty, 'item_price' => round((float) $item->price, 2),
        ])->all();
        $phone = preg_replace('/\D/', '', (string) $order->phone);
        if (preg_match('/\A01[3-9][0-9]{8}\z/', $phone)) {
            $phone = '88' . $phone;
        }
        $user = array_filter([
            'ph' => $record->matching_consent && preg_match('/\A8801[3-9][0-9]{8}\z/', $phone) ? [hash('sha256', $phone)] : null,
            'fbp' => $record->matching_consent ? $record->fbp : null,
            'fbc' => $record->fbc,
        ]);
        $userAgent = $record->client_user_agent;
        if (!$user || !$userAgent) {
            return null;
        }
        $user['client_user_agent'] = $userAgent;

        return [
            'event_name' => 'Purchase', 'event_id' => $record->event_id, 'event_time' => $order->created_at->timestamp,
            'action_source' => 'website', 'event_source_url' => $source . $path, 'user_data' => $user,
            'custom_data' => [
                'order_id' => (string) $order->orderId, 'currency' => 'BDT', 'value' => round($value, 2),
                'content_type' => 'product', 'content_ids' => array_values(array_unique(array_column($contents, 'id'))),
                'num_items' => array_sum(array_column($contents, 'quantity')), 'contents' => $contents,
            ],
        ];
    }
}
