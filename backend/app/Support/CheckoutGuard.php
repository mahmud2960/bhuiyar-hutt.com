<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class CheckoutGuard
{
    public const DEVICE_ATTRIBUTE = 'order_browser_id';
    public const ACTIONS = ['storefront_order', 'landing_order', 'send_otp'];
    private const PROOF_LIFETIME = 600;

    public static function device($token): ?string
    {
        $id = self::open($token, 'checkout-device:');

        return is_string($id) && preg_match('/\A[a-f0-9]{32}\z/', $id) ? $id : null;
    }

    public static function blocked(string $id): bool
    {
        return DB::table('blocked_order_devices')->where('device_id', $id)->exists();
    }

    public function challenge(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'string', 'in:' . implode(',', self::ACTIONS)],
            'checkout_device' => ['nullable', 'string', 'max:1024'],
        ]);

        $deviceToken = $data['checkout_device'] ?? null;
        $device = self::device($deviceToken);

        if ($device && self::blocked($device)) {
            return self::error('এই ব্রাউজার থেকে অনলাইন অর্ডার নেওয়া যাচ্ছে না। সহায়তার জন্য আমাদের সাথে যোগাযোগ করুন।', 403);
        }

        if (!$device) {
            $device = bin2hex(random_bytes(16));
            $deviceToken = Crypt::encryptString('checkout-device:' . $device);
        }

        if ($this->usesTurnstile() && !$this->turnstileConfigured()) {
            return self::error('Checkout verification is unavailable. Please contact support.', 503);
        }

        $nonce = bin2hex(random_bytes(16));
        $proof = Crypt::encryptString('checkout-proof:' . json_encode([
            'device' => $device, 'action' => $data['action'], 'issued' => now()->timestamp, 'nonce' => $nonce,
        ]));

        return response()->json([
            'checkout_device' => $deviceToken,
            'checkout_proof' => $proof,
            'site_key' => $this->usesTurnstile() ? config('checkout_guard.site_key') : null,
            'nonce' => $nonce,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function verify(Request $request, string $device, string $action): ?JsonResponse
    {
        $payload = self::open($request->input('checkout_proof'), 'checkout-proof:');
        $claim = $payload === null ? null : json_decode($payload, true);
        $age = now()->timestamp - ($claim['issued'] ?? 0);

        if (!is_array($claim) || ($claim['device'] ?? null) !== $device || ($claim['action'] ?? null) !== $action
            || $age < 1 || $age > self::PROOF_LIFETIME || $request->filled('checkout_website')) {
            return self::error('অর্ডার যাচাই করা যায়নি। আবার চেষ্টা করুন।', 422);
        }

        if ($this->usesTurnstile()) {
            if (!$this->turnstileConfigured()) {
                return self::error('Checkout verification is unavailable. Please contact support.', 503);
            }

            $token = $request->input('checkout_turnstile');
            if (!is_string($token) || $token === '' || strlen($token) > 2048) {
                return self::error('অর্ডার করার আগে নিরাপত্তা যাচাই সম্পূর্ণ করুন।', 422);
            }

            try {
                $response = Http::asForm()->withOptions(['connect_timeout' => 3, 'allow_redirects' => false])->timeout(6)
                    ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', array_filter([
                        'secret' => config('checkout_guard.secret_key'), 'response' => $token,
                        'remoteip' => OrderIp::fromCheckout($request),
                    ]));
                $result = $response->json();
            } catch (ConnectionException $e) {
                return self::error('নিরাপত্তা যাচাই সাময়িকভাবে বন্ধ। একটু পরে আবার চেষ্টা করুন।', 503);
            }

            if (!$response->successful() || !is_array($result)) {
                return self::error('নিরাপত্তা যাচাই সাময়িকভাবে বন্ধ। একটু পরে আবার চেষ্টা করুন।', 503);
            }

            $hosts = array_map(fn ($host) => strtolower(trim($host)), explode(',', (string) config('checkout_guard.hostnames')));
            if (($result['success'] ?? false) !== true || ($result['action'] ?? null) !== $action
                || ($result['cdata'] ?? null) !== $claim['nonce']
                || !in_array(strtolower((string) ($result['hostname'] ?? '')), $hosts, true)) {
                return self::error('নিরাপত্তা যাচাই সফল হয়নি। আবার চেষ্টা করুন।', 422);
            }
        }

        // Consume before order creation, including concurrent retries of the same proof.
        if (!Cache::add('checkout-used:' . $claim['nonce'], true, self::PROOF_LIFETIME)) {
            return self::error('এই যাচাইটি ইতিমধ্যে ব্যবহৃত হয়েছে। আবার চেষ্টা করুন।', 422);
        }

        return null;
    }

    public static function error(string $message, int $status): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message], $status)
            ->header('Cache-Control', 'no-store, private');
    }

    private function usesTurnstile(): bool
    {
        return (bool) config('checkout_guard.turnstile_required') || filled(config('checkout_guard.site_key')) || filled(config('checkout_guard.secret_key'));
    }

    private function turnstileConfigured(): bool
    {
        return filled(config('checkout_guard.site_key')) && filled(config('checkout_guard.secret_key')) && filled(config('checkout_guard.hostnames'));
    }

    private static function open($token, string $prefix): ?string
    {
        if (!is_string($token) || $token === '' || strlen($token) > 2048) {
            return null;
        }

        try {
            $plain = Crypt::decryptString($token);
        } catch (DecryptException $e) {
            return null;
        }

        return str_starts_with($plain, $prefix) ? substr($plain, strlen($prefix)) : null;
    }
}
