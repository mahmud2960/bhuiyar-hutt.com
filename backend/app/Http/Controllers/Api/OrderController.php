<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SendOrderConfirmationSms;
use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderDetails;
use App\Models\OtpSetting;
use App\Models\PhoneOtp;
use App\Models\Product;
use App\Support\CartIdentity;
use App\Support\CartProductRules;
use App\Support\DeliveryAddress;
use App\Jobs\SendGa4Purchase;
use App\Support\Ga4PurchaseRecord;
use App\Support\MetaPurchaseRecord;
use App\Support\OrderIp;
use App\Services\IncompleteOrderCapture;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use DomainException;
use Throwable;

class OrderController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | CONFIRM GUEST ORDER
    |--------------------------------------------------------------------------
    |
    | Guest identity is determined by X-Cart-Token.
    | Prices, variants, quantities and totals are
    | calculated using trusted database information.
    |
    */

    public function confirmOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_name' => 'required|string|max:255',
            'customer_phone' => [
                'required',
                'string',
                'regex:/^01[0-9]{9}$/',
            ],
            'customer_address' => DeliveryAddress::rules(),
            'delivery_area' => 'required|in:60,120',
            'payment_type' => 'required|in:cod',
            'order_type' => 'required|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Validate cart identity before performing
        // any order or database write.
        $token = CartIdentity::token($request);
        $otpRequired = OtpSetting::isEnabled();

        try {
            $order = DB::transaction(function () use (
                $request,
                $token,
                $otpRequired
            ) {
                $otpChallenge = null;

                if ($otpRequired) {
                    $otpChallenge = PhoneOtp::where('cart_token', $token)
                        ->where('phone', $request->customer_phone)
                        ->lockForUpdate()
                        ->first();

                    if (
                        ! $otpChallenge ||
                        ! $otpChallenge->verified_at ||
                        $otpChallenge->expires_at->isPast()
                    ) {
                        throw new DomainException(
                            'OTP verification is required for this phone number.'
                        );
                    }
                }

                /*
                 * Lock only the cart belonging to
                 * this guest token.
                 */
                $carts = DB::table('carts')
                    ->where('cart_token', $token)
                    ->whereNull('user_id')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($carts->isEmpty()) {
                    throw new DomainException(
                        'Your cart is empty. Please add products.'
                    );
                }

                $productIds = $carts
                    ->pluck('product_id')
                    ->unique()
                    ->values();

                /*
                 * Lock products during validation.
                 * Load variant relations for the
                 * shared CartProductRules validator.
                 */
                $products = Product::with([
                    'colors',
                    'sizes',
                    'productImages',
                ])
                    ->whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $subtotal = 0.0;
                $totalQuantity = 0;
                $isDropshipping = null;

                $quantityByProduct = [];
                $validatedItems = [];

                foreach ($carts as $cart) {
                    $product = $products->get(
                        $cart->product_id
                    );

                    if (!$product) {
                        throw new DomainException(
                            'A product in your cart is no longer available.'
                        );
                    }

                    /*
                     * Keep regular and dropshipping
                     * products in separate orders.
                     */
                    $dropshipping =
                        $product->b_product_id !== null;

                    if (
                        $isDropshipping !== null &&
                        $isDropshipping !== $dropshipping
                    ) {
                        throw new DomainException(
                            'Dropshipping and regular products cannot be ordered together.'
                        );
                    }

                    $isDropshipping = $dropshipping;

                    /*
                     * Validate quantity as an integer.
                     */
                    $quantity = filter_var(
                        $cart->qty,
                        FILTER_VALIDATE_INT
                    );

                    if (
                        $quantity === false ||
                        $quantity < 1
                    ) {
                        throw new DomainException(
                            'Invalid product quantity in your cart.'
                        );
                    }

                    /*
                     * Normalize selected options.
                     */
                    $color = CartProductRules::normalize(
                        $cart->color
                    );

                    $size = CartProductRules::normalize(
                        $cart->size
                    );

                    /*
                     * Shared validator checks:
                     * - Product status
                     * - Available color
                     * - Available size
                     * - Defined color/size combinations
                     * - Trusted product or variant price
                     *
                     * Do not trust the saved cart price
                     * or a customer-supplied price.
                     */
                    $unitPrice = CartProductRules::validate(
                        $product,
                        $color,
                        $size
                    );

                    /*
                     * Track quantity across different
                     * variants of the same product.
                     */
                    $productId = (int) $product->id;

                    if (!isset(
                        $quantityByProduct[$productId]
                    )) {
                        $quantityByProduct[$productId] = 0;
                    }

                    $quantityByProduct[$productId]
                        += $quantity;

                    $subtotal += $unitPrice * $quantity;
                    $totalQuantity += $quantity;

                    $validatedItems[] = [
                        'product_id' => $productId,
                        'qty' => $quantity,
                        'price' => $unitPrice,
                        'color' => $color,
                        'size' => $size,
                    ];
                }

                /*
                 * Validate total stock for each
                 * product, across all its variants
                 * in the current order.
                 */
                foreach (
                    $quantityByProduct as $productId => $quantity
                ) {
                    $product = $products->get($productId);

                    CartProductRules::validateStock(
                        $product,
                        (int) $quantity
                    );
                }

                /*
                 * Never accept subtotal/grand total
                 * supplied from the frontend.
                 */
                $delivery = (int) $request->delivery_area;

                $subtotal = round($subtotal, 2);

                $grandTotal = round(
                    $subtotal + $delivery,
                    2
                );

                /*
                 * Preserve existing customer
                 * classification logic.
                 */
                $customerExists = Order::where(
                    'phone',
                    $request->customer_phone
                )->exists();

                /*
                 * Create a new order.
                 */
                $order = new Order();

                $order->is_dropshipping = $isDropshipping;

                $order->name = trim(
                    $request->customer_name
                );

                $order->phone = $request->customer_phone;

                $order->area = $delivery;

                $order->address = trim(
                    $request->customer_address
                );

                $order->orderId = $order->invoiceNumber();

                $order->price = $grandTotal;
                $order->qty = $totalQuantity;

                $order->payment_type = 'cod';

                $order->order_type =
                    $request->order_type;

                $order->customer_type = $customerExists
                    ? 'Old Customer'
                    : 'New Customer';

                /*
                 * Preserve existing employee
                 * assignment behavior.
                 */
                $users = Admin::where(
                    'name',
                    '!=',
                    'admin'
                )
                    ->where('is_active', 1)
                    ->whereDate(
                        'limit_updated_at',
                        '!=',
                        Carbon::today()
                    )
                    ->get();

                $sessionUser = Session::get('id');

                if (
                    $sessionUser &&
                    Session::get('name') !== 'admin'
                ) {
                    $order->employee_id = $sessionUser;

                } elseif ($users->isNotEmpty()) {
                    $randomUser = $users->random();

                    $order->employee_id = $randomUser->id;

                    $assignedCount = Order::where(
                        'employee_id',
                        $randomUser->id
                    )
                        ->whereDate(
                            'created_at',
                            Carbon::today()
                        )
                        ->count();

                    if (
                        $randomUser->order_limit !== null &&
                        $assignedCount >=
                        (int) $randomUser->order_limit
                    ) {
                        $randomUser->is_limit = true;

                        $randomUser->limit_updated_at =
                            now();

                        $randomUser->save();
                    }

                } else {
                    $admin = Admin::first();

                    if (!$admin) {
                        throw new DomainException(
                            'No employee is available for assignment.'
                        );
                    }

                    $order->employee_id = $admin->id;
                }

                /*
                 * Save the order.
                 */
                $order->save();
                OrderIp::record($order, OrderIp::fromCheckout($request), 'storefront',
                    $request->attributes->get(\App\Support\CheckoutGuard::DEVICE_ATTRIBUTE));
                MetaPurchaseRecord::capture($order, MetaPurchaseRecord::checkoutContext($request, '/checkout'));
                Ga4PurchaseRecord::capture($order, Ga4PurchaseRecord::checkoutContext($request, '/checkout'));

                /*
                 * Save only validated order items.
                 */
                foreach ($validatedItems as $item) {
                    $detail = new OrderDetails();

                    $detail->order_id = $order->id;

                    $detail->product_id =
                        $item['product_id'];

                    $detail->qty = $item['qty'];
                    $detail->price = $item['price'];

                    $detail->color = $item['color'];
                    $detail->size = $item['size'];

                    $detail->save();
                }

                app(IncompleteOrderCapture::class)
                    ->markCheckoutConverted($request, $order);

                /*
                 * Clear ONLY the current guest cart.
                 *
                 * This runs in the same transaction,
                 * so failed order creation does not
                 * clear the cart.
                 */
                DB::table('carts')
                    ->where('cart_token', $token)
                    ->whereNull('user_id')
                    ->delete();

                if ($otpChallenge) {
                    $otpChallenge->delete();
                }

                return $order;

            }, 3);

            $request->attributes->set(SendOrderConfirmationSms::CREATED_ORDER, $order);
            SendGa4Purchase::dispatchAfterResponse($order->id);

            return response()->json([
                'success' => true,
                'message' => 'Order confirmed successfully',
                'data' => $order,
            ], 201);

        } catch (DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'data' => null,
            ], 422);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $e->errors(),
            ], 422);

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to confirm order. Please try again.',
                'data' => null,
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ORDER DETAILS
    |--------------------------------------------------------------------------
    |
    | Do not expose customer phone/address on
    | a publicly accessible order-details API.
    |
    | The existing guest Checkout uses the
    | confirmOrder response for its Thank You page.
    |
    | This endpoint now returns only basic
    | confirmation information.
    |
    */

    public function orderDetails($orderId)
    {
        try {
            $order = Order::where(
                'orderId',
                $orderId
            )->first();

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found',
                    'data' => null,
                ], 404);
            }

            /*
             * Public response only.
             *
             * Customer identity, address,
             * telephone and employee details
             * are intentionally omitted.
             */
            return response()->json([
                'success' => true,
                'message' => 'Order retrieved successfully',
                'data' => [
                    'order' => [
                        'orderId' => $order->orderId,
                        'price' => $order->price,
                        'qty' => $order->qty,
                    ],
                ],
            ], 200);

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve order.',
                'data' => null,
            ], 500);
        }
    }
}
