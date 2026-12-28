<?php

namespace App\Services;

use App\Models\IncompleteOrder;
use App\Models\LandingPage;
use App\Models\Order;
use App\Support\CartIdentity;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class IncompleteOrderCapture
{
    public function checkoutKey(Request $request, ?string $phone = null): string
    {
        $phone = $phone ?: (string) $request->input('customer_phone');
        $attempt = $this->attempt($request);

        return $this->key(
            'checkout|' . CartIdentity::token($request) . '|' . $phone . '|' . $attempt
        );
    }

    public function landingKey(Request $request, LandingPage $landingPage, ?string $phone = null): string
    {
        $phone = $phone ?: (string) $request->input('customer_phone');
        $attempt = $this->attempt($request);

        return $this->key(
            'landing|' . $landingPage->getKey() . '|' .
            $request->session()->getId() . '|' . $phone . '|' . $attempt
        );
    }

    public function save(array $attributes): IncompleteOrder
    {
        $sourceKey = (string) $attributes['source_key'];

        return DB::transaction(function () use ($attributes, $sourceKey) {
            $draft = IncompleteOrder::where('active_key', $sourceKey)
                ->lockForUpdate()
                ->first();

            if (!$draft) {
                $draft = new IncompleteOrder([
                    'public_token' => (string) Str::uuid(),
                    'source_key' => $sourceKey,
                    'active_key' => $sourceKey,
                    'status' => 'active',
                ]);
            }

            $draft->fill(array_merge($attributes, [
                'source_key' => $sourceKey,
                'active_key' => $sourceKey,
                'status' => 'active',
                'last_activity_at' => now(),
            ]));

            try {
                $draft->save();
            } catch (QueryException $exception) {
                // Two browser requests can race while the first draft is created.
                if ((string) $exception->getCode() !== '23000') {
                    throw $exception;
                }

                $draft = IncompleteOrder::where('active_key', $sourceKey)
                    ->lockForUpdate()
                    ->firstOrFail();
                $draft->fill(array_merge($attributes, [
                    'last_activity_at' => now(),
                ]));
                $draft->save();
            }

            return $draft;
        }, 3);
    }

    public function markCheckoutConverted(Request $request, Order $order): void
    {
        $this->markRequestConverted(
            $request,
            'checkout',
            $this->checkoutKey($request, $order->phone),
            $order
        );
    }

    public function markLandingConverted(Request $request, LandingPage $landingPage, Order $order): void
    {
        $this->markRequestConverted(
            $request,
            'landing_page',
            $this->landingKey($request, $landingPage, $order->phone),
            $order
        );
    }

    public function markConverted(string $sourceKey, Order $order): void
    {
        // Keep checkout available during a code-first deployment; capturing
        // begins as soon as the accompanying table has been imported.
        if (!Schema::hasTable('incomplete_orders')) {
            return;
        }

        IncompleteOrder::where('active_key', $sourceKey)->update([
            'active_key' => null,
            'status' => 'converted',
            'order_id' => $order->getKey(),
            'converted_at' => now(),
            'last_activity_at' => now(),
        ]);
    }

    private function key(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('app.key'));
    }

    private function attempt(Request $request): string
    {
        $attempt = trim((string) $request->input('capture_attempt'));

        return preg_match('/^[a-zA-Z0-9-]{8,64}$/', $attempt)
            ? $attempt
            : 'legacy';
    }

    private function markRequestConverted(Request $request, string $source, string $sourceKey, Order $order): void
    {
        if (!Schema::hasTable('incomplete_orders')) {
            return;
        }

        $token = trim((string) $request->input('incomplete_order_token'));

        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $token)) {
            $updated = IncompleteOrder::where('public_token', $token)
                ->where('source', $source)
                ->where('status', 'active')
                ->update([
                    'active_key' => null,
                    'status' => 'converted',
                    'order_id' => $order->getKey(),
                    'converted_at' => now(),
                    'last_activity_at' => now(),
                ]);

            if ($updated > 0) {
                return;
            }
        }

        $this->markConverted($sourceKey, $order);
    }
}
