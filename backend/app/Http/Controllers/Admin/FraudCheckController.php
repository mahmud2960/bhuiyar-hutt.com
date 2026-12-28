<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FraudCheckerSetting;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class FraudCheckController extends Controller
{
    public function check(Request $request, Order $order): JsonResponse
    {
        if (session('name') !== 'admin' && (int) $order->employee_id !== (int) session('id')) {
            abort(403);
        }

        $apiKey = Schema::hasTable('fraud_checker_settings')
            ? optional(FraudCheckerSetting::first())->api_key
            : null;
        $apiKey = $apiKey ?: config('services.fraud_checker.api_key');

        if (blank($apiKey)) {
            return response()->json([
                'success' => false,
                'error' => 'Fraud Checker API key is not configured.',
            ], 503);
        }

        $phone = $this->normalizePhone($order->phone);

        if (! preg_match('/^01[3-9][0-9]{8}$/', $phone)) {
            return response()->json([
                'success' => false,
                'error' => 'This order does not have a valid Bangladeshi mobile number.',
            ], 422);
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders([
                    'X-API-Key' => $apiKey,
                    'Origin' => config('services.fraud_checker.origin'),
                    'Referer' => rtrim(config('services.fraud_checker.origin'), '/') . '/',
                ])
                ->timeout(15)
                ->get(config('services.fraud_checker.url'), [
                    'phone' => $phone,
                    'refresh' => $request->boolean('refresh') ? 1 : 0,
                ]);
        } catch (Throwable $exception) {
            Log::warning('Fraud Checker request failed', [
                'order_id' => $order->id,
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Fraud Checker service is currently unavailable. Please try again.',
            ], 502);
        }

        $data = $response->json();

        if (! $response->successful() || ! is_array($data)) {
            return response()->json([
                'success' => false,
                'error' => is_array($data) && isset($data['error'])
                    ? $data['error']
                    : 'Fraud Checker could not complete the request.',
            ], $this->clientStatus($response->status()));
        }

        return response()->json($data);
    }

    private function normalizePhone($phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', (string) $phone);

        if (strpos($phone, '880') === 0) {
            return '0' . substr($phone, 3);
        }

        if (strlen($phone) === 10 && strpos($phone, '1') === 0) {
            return '0' . $phone;
        }

        return $phone;
    }

    private function clientStatus(int $status): int
    {
        return in_array($status, [400, 401, 403, 422, 429], true) ? $status : 502;
    }
}
