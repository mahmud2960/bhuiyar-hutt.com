<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OtpSetting;
use App\Models\PhoneOtp;
use App\Services\BulkSmsBdService;
use App\Support\CartIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class CheckoutOtpController extends Controller
{
    public function config()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'enabled' => OtpSetting::isEnabled(),
                'expires_in' => 300,
                'resend_after' => 60,
            ],
        ]);
    }

    public function send(Request $request, BulkSmsBdService $sms)
    {
        $validator = Validator::make($request->all(), [
            'phone' => ['required', 'string', 'regex:/^01[3-9][0-9]{8}$/'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'সঠিক বাংলাদেশি মোবাইল নাম্বার লিখুন।',
                'errors' => $validator->errors(),
            ], 422);
        }

        $setting = OtpSetting::current();

        if (! $setting || ! $setting->enabled) {
            return response()->json([
                'success' => true,
                'message' => 'OTP verification is disabled.',
                'data' => ['otp_required' => false],
            ]);
        }

        if (! $setting->api_key || ! $setting->sender_id) {
            return response()->json([
                'success' => false,
                'message' => 'OTP service is not configured. Please contact support.',
            ], 503);
        }

        $token = CartIdentity::token($request);
        $phone = $request->phone;

        if (! DB::table('carts')->where('cart_token', $token)->whereNull('user_id')->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Your cart is empty.',
            ], 422);
        }

        $rateKey = 'checkout-otp:' . sha1($phone . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return response()->json([
                'success' => false,
                'message' => 'অনেকবার OTP চাওয়া হয়েছে। কিছুক্ষণ পরে আবার চেষ্টা করুন।',
                'retry_after' => RateLimiter::availableIn($rateKey),
            ], 429);
        }

        $challenge = PhoneOtp::where('cart_token', $token)
            ->where('phone', $phone)
            ->first();

        if ($challenge && $challenge->last_sent_at && $challenge->last_sent_at->gt(now()->subSeconds(60))) {
            return response()->json([
                'success' => false,
                'message' => 'নতুন OTP পাঠানোর আগে একটু অপেক্ষা করুন।',
                'retry_after' => now()->diffInSeconds($challenge->last_sent_at->copy()->addSeconds(60)),
            ], 429);
        }

        RateLimiter::hit($rateKey, 3600);
        $otp = (string) random_int(100000, 999999);

        try {
            $sms->sendOtp($setting, $phone, $otp);
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 502);
        }

        PhoneOtp::updateOrCreate(
            ['cart_token' => $token, 'phone' => $phone],
            [
                'otp_hash' => Hash::make($otp),
                'expires_at' => now()->addMinutes(5),
                'verified_at' => null,
                'attempts' => 0,
                'last_sent_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'OTP আপনার মোবাইল নাম্বারে পাঠানো হয়েছে।',
            'data' => [
                'otp_required' => true,
                'masked_phone' => substr($phone, 0, 3) . '****' . substr($phone, -4),
                'expires_in' => 300,
                'resend_after' => 60,
            ],
        ]);
    }

    public function verify(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => ['required', 'string', 'regex:/^01[3-9][0-9]{8}$/'],
            'otp' => ['required', 'digits:6'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => '৬ সংখ্যার সঠিক OTP লিখুন।',
                'errors' => $validator->errors(),
            ], 422);
        }

        if (! OtpSetting::isEnabled()) {
            return response()->json([
                'success' => true,
                'message' => 'OTP verification is disabled.',
                'data' => ['verified' => true],
            ]);
        }

        $token = CartIdentity::token($request);
        $challenge = PhoneOtp::where('cart_token', $token)
            ->where('phone', $request->phone)
            ->first();

        if (! $challenge || $challenge->expires_at->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'OTP-এর সময় শেষ হয়েছে। নতুন OTP নিন।',
            ], 422);
        }

        if ($challenge->attempts >= 5) {
            return response()->json([
                'success' => false,
                'message' => 'অনেকবার ভুল OTP দেওয়া হয়েছে। নতুন OTP নিন।',
            ], 429);
        }

        if (! Hash::check($request->otp, $challenge->otp_hash)) {
            $challenge->increment('attempts');

            return response()->json([
                'success' => false,
                'message' => 'OTP সঠিক নয়। আবার চেষ্টা করুন।',
                'attempts_left' => max(0, 5 - $challenge->attempts),
            ], 422);
        }

        $challenge->forceFill(['verified_at' => now()])->save();

        return response()->json([
            'success' => true,
            'message' => 'মোবাইল নাম্বার সফলভাবে যাচাই হয়েছে।',
            'data' => ['verified' => true],
        ]);
    }
}
