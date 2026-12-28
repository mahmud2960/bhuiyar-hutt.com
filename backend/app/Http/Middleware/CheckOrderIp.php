<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Support\OrderIp;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckOrderIp
{
    public function handle(Request $request, Closure $next, $allowManualAdmin = null)
    {
        // The legacy confirm route also serves the authenticated admin's manual order form.
        if ($allowManualAdmin && $request->hasSession()) {
            $id = $request->session()->get('id');
            if (ctype_digit((string) $id)) {
                $admin = Admin::find((int) $id);
                if ($admin && ($admin->is_active === null || (int) $admin->is_active !== 0)) {
                    return $next($request);
                }
            }
        }

        // The old confirm handlers accept admin-entered quantities and prices. They are not public checkout routes.
        if ($allowManualAdmin) {
            $message = 'Please use the online checkout to place an order.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 403);
            }
            abort(403, $message);
        }

        // Read Laravel's resolved client IP; never trust a header or request field directly.
        $ip = OrderIp::normalize($request->ip());
        if ($ip !== null && DB::table('blocked_order_ips')->where('ip', $ip)->exists()) {
            $message = 'এই সংযোগ থেকে অনলাইন অর্ডার নেওয়া যাচ্ছে না। সহায়তার জন্য আমাদের সাথে যোগাযোগ করুন।';

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 403);
            }

            abort(403, $message);
        }

        $request->attributes->set(OrderIp::REQUEST_ATTRIBUTE, $ip);

        return $next($request);
    }
}
