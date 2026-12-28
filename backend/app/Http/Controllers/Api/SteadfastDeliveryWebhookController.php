<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SteadfastDeliverySync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SteadfastDeliveryWebhookController extends Controller
{
    public function __invoke(Request $request, SteadfastDeliverySync $sync): JsonResponse
    {
        $expected = (string) config('services.steadfast.webhook_token');
        if (strlen($expected) < 32 || ! hash_equals($expected, (string) $request->bearerToken())) {
            return response()->json(['status' => 'unauthorized'], 401);
        }

        $consignment = $request->input('consignment_id');
        $invoice = $request->input('invoice');
        // Ignore tracking messages, payouts, partial/approval statuses and unmatched parcels.
        if (($request->input('notification_type') === null || $request->input('notification_type') === 'delivery_status')
            && (is_int($consignment) || is_string($consignment))
            && preg_match('/\A[1-9][0-9]{0,18}\z/', (string) $consignment)
            && is_string($invoice) && preg_match('/\A[A-Za-z0-9_-]{1,100}\z/', $invoice)) {
            $sync->applyStatus((string) $consignment, $invoice, $request->input('status'));
        }

        return response()->json(['status' => 'success']);
    }
}
