<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderMetaPurchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class MetaPurchaseRecord
{
    public static function available(): bool
    {
        return Schema::hasTable((new OrderMetaPurchase())->getTable());
    }

    public static function checkoutContext(Request $request, string $sourcePath): array
    {
        $visit = $request->input('meta_ad_visit');
        // A cookie or fbclid alone is not evidence of a paid campaign.
        $paid = is_array($visit)
            && in_array($visit['source'] ?? null, ['facebook', 'instagram', 'meta', 'fb', 'ig'], true)
            && in_array($visit['medium'] ?? null, ['paid_social', 'cpc', 'paid'], true)
            && is_string($visit['click'] ?? null)
            && preg_match('/\A[A-Za-z0-9_-]{1,256}\z/', $visit['click']);
        $consent = $paid && $request->input('meta_ads_consent') === true;
        // The landing form can report the ad click without opting into customer matching.
        $clickOnly = $paid && str_starts_with($sourcePath, '/lp/') && !$request->has('meta_ads_consent');
        $ready = $consent || $clickOnly;
        $userAgent = trim((string) $request->userAgent());
        $fbc = $ready ? self::cookie($request->cookie('_fbc'), true) : null;
        $fbc = $fbc && str_ends_with($fbc, '.' . $visit['click']) ? $fbc : null;
        if ($clickOnly && !$fbc) {
            $fbc = 'fb.1.' . now()->getTimestampMs() . '.' . $visit['click'];
        }

        return [
            'source_path' => $sourcePath,
            'state' => $ready ? OrderMetaPurchase::AD_READY : ($paid ? OrderMetaPurchase::AD_NO_CONSENT : 'not_sent'),
            'matching_consent' => $consent,
            'fbp' => $consent ? self::cookie($request->cookie('_fbp'), false) : null,
            'fbc' => $fbc,
            'client_user_agent' => $ready && preg_match('/\A[\x20-\x7E]{1,1024}\z/', $userAgent) ? $userAgent : null,
        ];
    }

    public static function capture(Order $order, array $context): void
    {
        self::optionalWrite($order, function () use ($order, $context) {
            $record = new OrderMetaPurchase();
            $record->forceFill($context + [
                'order_id' => $order->id,
                'event_id' => 'masemart_purchase_' . Str::uuid(),
            ])->save();
        });
    }

    private static function optionalWrite(Order $order, callable $write): void
    {
        try {
            if (self::available()) {
                // Savepoint: optional analytics must not roll back order placement or delivery.
                DB::transaction($write);
            }
        } catch (Throwable) {
            Log::warning('Could not record Meta purchase metadata.', ['order_id' => $order->id]);
        }
    }

    private static function cookie(mixed $value, bool $click): ?string
    {
        $suffix = $click ? '[A-Za-z0-9_-]{1,256}' : '[0-9]{1,32}';
        return is_string($value) && preg_match('/\Afb\.[0-9]{1,3}\.[0-9]{13}\.' . $suffix . '\z/', $value) ? $value : null;
    }
}
