<?php

namespace App\Http\Middleware;

use App\Support\CheckoutGuard;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class VerifyCheckoutBrowser
{
    public function handle(Request $request, Closure $next, string $action)
    {
        $device = CheckoutGuard::device($request->input('checkout_device'));

        if (!$device) {
            return CheckoutGuard::error('অর্ডার করতে পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।', 422);
        }

        if (CheckoutGuard::blocked($device)) {
            return CheckoutGuard::error('এই ব্রাউজার থেকে অনলাইন অর্ডার নেওয়া যাচ্ছে না। সহায়তার জন্য আমাদের সাথে যোগাযোগ করুন।', 403);
        }

        // Users changing networks still share a browser limit across both checkout flows.
        $key = 'checkout-browser:' . ($action === 'verify_otp' ? 'verify:' : 'submit:') . $device;
        if (RateLimiter::tooManyAttempts($key, 12)) {
            return CheckoutGuard::error('অনেকবার চেষ্টা করা হয়েছে। কিছুক্ষণ অপেক্ষা করুন।', 429);
        }
        RateLimiter::hit($key, 60);

        if ($action !== 'verify_otp' && ($error = app(CheckoutGuard::class)->verify($request, $device, $action))) {
            return $error;
        }

        $request->attributes->set(CheckoutGuard::DEVICE_ATTRIBUTE, $device);

        return $next($request);
    }
}
