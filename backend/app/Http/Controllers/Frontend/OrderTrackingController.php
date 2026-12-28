<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderTrackingLink;
use App\Services\SteadfastTrackingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OrderTrackingController extends Controller
{
    private const SEARCH = 'order_tracking.search';
    private const SMS_ACCESS = 'order_tracking.sms_access';
    private const INVOICE_PATTERN = '/\A[A-Za-z0-9_-]{1,64}\z/';

    public function openSmsLink(Request $request, OrderTrackingLink $links, string $orderId)
    {
        $order = Order::query()->where('is_deleted', false)->find($orderId, ['id', 'phone']);
        $expires = $request->query('expires');
        $token = $request->query('token');

        $request->session()->forget([self::SEARCH, self::SMS_ACCESS]);
        if ($order && $links->isValid($order, $expires, $token)) {
            $request->session()->put(self::SMS_ACCESS, [
                'id' => $order->getKey(),
                'expires' => $expires,
                'token' => $token,
                'until' => now()->addMinutes(15)->timestamp,
            ]);
        }

        // The storefront (and its analytics) only receives the clean tracking URL.
        return redirect()->route('orders.track')
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function show(Request $request, SteadfastTrackingService $steadfast, OrderTrackingLink $links)
    {
        $invoice = $request->query('order', $request->query('orderId', ''));
        $prefillInvoice = is_string($invoice) && preg_match(self::INVOICE_PATTERN, $invoice) ? $invoice : '';
        if ($prefillInvoice !== '') {
            $request->session()->forget([self::SEARCH, self::SMS_ACCESS]);
        }
        $smsOrder = $this->smsOrder($request, $links);
        if ($smsOrder) {
            $orders = collect([$smsOrder]);

            return $this->trackingPage($orders, $steadfast->forOrders($orders), '', true, true);
        }

        $search = $request->session()->get(self::SEARCH, []);
        $orders = null;
        $couriers = [];
        $showDetails = false;

        if (($search['expires'] ?? 0) > now()->timestamp) {
            $showDetails = $search['phone'] !== '' && ($search['invoice'] !== '' || $search['name'] !== '');
            $query = Order::query()->where('is_deleted', false)->latest('id');
            if ($search['phone'] !== '') {
                $query->whereIn('phone', $this->phoneVariants($search['phone']));
            }
            if ($search['invoice'] !== '') {
                $invoice = strtoupper($search['invoice']);
                $invoices = [$invoice];
                if (ctype_digit($invoice)) {
                    $number = ltrim($invoice, '0') ?: '0';
                    $invoices[] = $number;
                    $invoices[] = 'MSM' . str_pad($number, 4, '0', STR_PAD_LEFT);
                    $invoices[] = 'MSM' . str_pad($number, 5, '0', STR_PAD_LEFT);
                }
                $query->whereIn('orderId', array_unique($invoices));
            }
            if ($search['name'] !== '') {
                $query->whereRaw('LOWER(TRIM(name)) = LOWER(?)', [$search['name']]);
            }

            if ($showDetails) {
                $orders = $query->simplePaginate(5, ['id', 'orderId', 'order_status', 'created_at', 'courier_name', 'consignmentId']);
                $couriers = $steadfast->forOrders($orders->getCollection());
            } else {
                // One matching field is enough for a limited preview, not courier details.
                $orders = $query->limit(5)->get(['orderId', 'order_status']);
            }
        } elseif ($search) {
            $request->session()->forget(self::SEARCH);
        }

        return $this->trackingPage($orders, $couriers, $prefillInvoice, $showDetails);
    }

    private function smsOrder(Request $request, OrderTrackingLink $links): ?Order
    {
        $access = $request->session()->get(self::SMS_ACCESS);
        if (! $access) {
            return null;
        }

        if ($access['until'] > now()->timestamp) {
            $order = Order::query()->where('is_deleted', false)->find($access['id'], [
                'id', 'orderId', 'name', 'phone', 'order_status', 'created_at', 'courier_name', 'consignmentId',
            ]);
            if ($order && $links->isValid($order, $access['expires'], $access['token'])) {
                return $order;
            }
        }

        $request->session()->forget(self::SMS_ACCESS);

        return null;
    }

    private function trackingPage($orders, array $couriers, string $prefillInvoice, bool $showDetails, bool $fromSms = false)
    {
        return response()->view('frontend.order-tracking', compact('orders', 'couriers', 'prefillInvoice', 'showDetails', 'fromSms'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'self'; base-uri 'none'")
            ->header('X-Frame-Options', 'SAMEORIGIN')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function search(Request $request)
    {
        $request->session()->forget([self::SEARCH, self::SMS_ACCESS]);
        $fields = $request->only('phone', 'invoice', 'name');
        $validator = Validator::make($fields, [
            'phone' => ['required_without:name', 'nullable', 'string', 'max:32'],
            'invoice' => ['nullable', 'string', 'regex:' . self::INVOICE_PATTERN],
            'name' => ['required_without:phone', 'nullable', 'string', 'max:100'],
        ]);

        $rawPhone = $fields['phone'] ?? '';
        $phone = is_string($rawPhone) && $rawPhone !== '' ? $this->normalizePhone($rawPhone) : '';
        if ($validator->fails() || $phone === null) {
            $invoice = $fields['invoice'] ?? '';

            return redirect()->route('orders.track.form', is_string($invoice) && preg_match(self::INVOICE_PATTERN, $invoice)
                ? ['order' => $invoice] : [])
                ->with('tracking_notice', 'Enter a valid mobile number or the full name used to place the order.');
        }

        $request->session()->put(self::SEARCH, [
            'phone' => $phone,
            'invoice' => $fields['invoice'] ?? '',
            'name' => $fields['name'] ?? '',
            'expires' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->route('orders.track.form');
    }

    public function reset(Request $request)
    {
        $request->session()->forget([self::SEARCH, self::SMS_ACCESS]);

        return redirect()->route('orders.track.form');
    }

    private function phoneVariants(string $phone): array
    {
        $suffix = substr($phone, 1);
        $split = substr($phone, 0, 5) . '-' . substr($phone, 5);

        return [
            $phone, '88' . $phone, '+88' . $phone, '+88 ' . $phone, '+880 ' . $suffix,
            $split, '+88' . $split, substr($phone, 0, 5) . ' ' . substr($phone, 5),
        ];
    }

    private function normalizePhone(string $phone): ?string
    {
        $phone = strtr($phone, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
        $phone = preg_replace('/[+\s().-]+/u', '', $phone);
        if ($phone === null) {
            return null;
        }
        if (strlen($phone) === 13 && strpos($phone, '8801') === 0) {
            $phone = substr($phone, 2);
        }

        return preg_match('/\A01[3-9][0-9]{8}\z/', $phone) ? $phone : null;
    }
}
