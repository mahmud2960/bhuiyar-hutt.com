<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SendOrderConfirmationSms;
use App\Models\LandingPage;
use App\Services\OrderCreationService;
use App\Services\IncompleteOrderCapture;
use App\Jobs\SendGa4Purchase;
use App\Support\Ga4PurchaseRecord;
use App\Support\DeliveryAddress;
use App\Support\MetaPurchaseRecord;
use App\Support\OrderIp;
use DomainException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class LandingPageCheckoutController extends Controller
{
    public function store(
        Request $request,
        string $slug,
        OrderCreationService $orderService,
        IncompleteOrderCapture $incompleteOrders
    ) {
        // Neither the product nor the delivery policy comes from the customer.
        $landingPage = LandingPage::published()->where('slug', $slug)->first();

        if (!$landingPage) {
            return response()->json([
                'success' => false,
                'message' => 'This landing page is unavailable.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'customer_name' => [
                'required',
                'string',
                'max:255',
            ],
            'customer_phone' => [
                'required',
                'string',
                'regex:/^01[0-9]{9}$/',
            ],
            'customer_address' => DeliveryAddress::rules(),
            'delivery_area' => $landingPage->hasFreeDelivery() ? ['exclude'] : ['required', 'in:60,120'],
            'qty' => [
                'required',
                'integer',
                'min:1',
                'max:100',
            ],
            'color' => [
                'nullable',
                'string',
                'max:191',
            ],
            'size' => [
                'nullable',
                'string',
                'max:191',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please check your order information.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        $customer = [
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'customer_address' => $data['customer_address'],
            'delivery_area' => $data['delivery_area'] ?? null,
            'order_type' => 'landing_page',
        ];

        $items = [
            [
                'product_id' => $landingPage->product_id,
                'qty' => (int) $data['qty'],
                'color' => $data['color'] ?? null,
                'size' => $data['size'] ?? null,
            ],
        ];

        try {
            // Landing pages don't consume a cart. Serialize identical submissions
            // from this browser and return the same receipt for quick retries.
            $key = 'landing-checkout:' . hash_hmac('sha256', json_encode([
                $request->session()->getId(),
                $landingPage->getKey(),
                array_replace($customer, ['delivery_area' => (int) $customer['delivery_area']]),
                $items,
            ], JSON_THROW_ON_ERROR), (string) config('app.key'));

            [$receipt, $createdOrder] = Cache::lock($key . ':processing', 120)->block(5, function () use (
                $key, $orderService, $customer, $items, $landingPage, $request
            ) {
                $receipt = Cache::get($key);

                if ($receipt !== null) {
                    return [$receipt, null];
                }

                $order = $orderService->create($customer, $items, $landingPage, OrderIp::fromCheckout($request),
                    $request->attributes->get(\App\Support\CheckoutGuard::DEVICE_ATTRIBUTE),
                    MetaPurchaseRecord::checkoutContext($request, route('landing-pages.public.show', [$landingPage->slug], false)),
                    Ga4PurchaseRecord::checkoutContext($request, route('landing-pages.public.show', [$landingPage->slug], false)));

                $receipt = [
                    'order_id' => $order->orderId,
                    'total' => (float) $order->price,
                    'delivery_charge' => (float) $order->area,
                    'quantity' => (int) $order->qty,
                    'unit_price' => round(((float) $order->price - (float) $order->area) / (int) $order->qty, 2),
                ];

                Cache::put($key, $receipt, 120);

                return [$receipt, $order];
            });

            if ($createdOrder !== null) {
                $incompleteOrders->markLandingConverted($request, $landingPage, $createdOrder);
                $request->attributes->set(SendOrderConfirmationSms::CREATED_ORDER, $createdOrder);
                SendGa4Purchase::dispatchAfterResponse($createdOrder->id);
            }

            return response()->json([
                'success' => true,
                'message' => 'Order placed successfully.',
                'data' => $receipt,
            ], $createdOrder !== null ? 201 : 200);

        } catch (LockTimeoutException $exception) {
            return response()->json([
                'success' => false,
                'message' => 'এই অর্ডারটি এখনও প্রসেস হচ্ছে। কিছুক্ষণ পর আবার চেষ্টা করুন।',
            ], 409);

        } catch (DomainException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);

        } catch (ValidationException $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Please check your order information.',
                'errors' => $exception->errors(),
            ], 422);

        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Order could not be completed. Please try again.',
            ], 500);
        }
    }
}
