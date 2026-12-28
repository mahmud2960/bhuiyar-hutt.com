<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\LandingPage;
use App\Models\Order;
use App\Models\OrderDetails;
use App\Models\Product;
use App\Support\CartProductRules;
use App\Support\Ga4PurchaseRecord;
use App\Support\OrderIp;
use App\Support\MetaPurchaseRecord;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class OrderCreationService
{
    /**
     * Create an order using trusted database prices.
     *
     * Customer:
     * - customer_name
     * - customer_phone
     * - customer_address
     * - delivery_area
     * - order_type
     *
     * Items:
     * - product_id
     * - qty
     * - color (optional)
     * - size (optional)
     *
     * This service does not read or clear carts.
     */
    public function create(array $customer, array $items, ?LandingPage $landingPage = null, ?string $orderIp = null, ?string $device = null, ?array $metaContext = null, ?array $ga4Context = null): Order
    {
        if (empty($items)) {
            throw new DomainException(
                'Please select a product before ordering.'
            );
        }

        if (count($items) > 50) {
            throw new DomainException(
                'Too many products in a single order.'
            );
        }

        $name = trim((string) ($customer['customer_name'] ?? ''));
        $phone = trim((string) ($customer['customer_phone'] ?? ''));
        $address = trim((string) ($customer['customer_address'] ?? ''));

        $deliveryArea = filter_var(
            $customer['delivery_area'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($name === '' || mb_strlen($name) > 255) {
            throw new DomainException(
                'Please provide a valid customer name.'
            );
        }

        if (!preg_match('/^01[0-9]{9}$/', $phone)) {
            throw new DomainException(
                'Please provide a valid Bangladesh mobile number.'
            );
        }

        if ($address === '' || mb_strlen($address) > 2000) {
            throw new DomainException(
                'Please provide a valid delivery address.'
            );
        }

        if ($landingPage?->hasFreeDelivery()) {
            $deliveryArea = 0;
        } elseif (!in_array($deliveryArea, [60, 120], true)) {
            throw new DomainException(
                'Please select a valid delivery area.'
            );
        }

        $orderType = trim(
            (string) ($customer['order_type'] ?? 'landing_page')
        );

        if ($orderType === '' || mb_strlen($orderType) > 100) {
            throw new DomainException(
                'Invalid order type.'
            );
        }

        return DB::transaction(function () use (
            $items,
            $name,
            $phone,
            $address,
            $deliveryArea,
            $orderType,
            $landingPage,
            $orderIp,
            $device,
            $metaContext,
            $ga4Context
        ) {
            /*
             * Lock a stable admin record before generating
             * the next invoice.
             *
             * This serializes orders made through this
             * service. The existing checkout must later
             * use the same service for full protection.
             */
            $invoiceLock = Admin::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (!$invoiceLock) {
                throw new DomainException(
                    'Order processing is temporarily unavailable.'
                );
            }

            /*
             * Validate the structure of all requested items.
             */
            $normalizedItems = [];
            $productIds = [];

            foreach ($items as $item) {
                if (!is_array($item)) {
                    throw new DomainException(
                        'Invalid order item.'
                    );
                }

                $productId = filter_var(
                    $item['product_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                $quantity = filter_var(
                    $item['qty'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if ($productId === false || $productId < 1) {
                    throw new DomainException(
                        'Invalid product selected.'
                    );
                }

                if (
                    $quantity === false ||
                    $quantity < 1 ||
                    $quantity > 100
                ) {
                    throw new DomainException(
                        'Please select a valid quantity.'
                    );
                }

                $color = CartProductRules::normalize(
                    $item['color'] ?? null
                );

                $size = CartProductRules::normalize(
                    $item['size'] ?? null
                );

                if (
                    ($color !== null && mb_strlen($color) > 191) ||
                    ($size !== null && mb_strlen($size) > 191)
                ) {
                    throw new DomainException(
                        'Invalid product option.'
                    );
                }

                $normalizedItems[] = [
                    'product_id' => (int) $productId,
                    'qty' => (int) $quantity,
                    'color' => $color,
                    'size' => $size,
                ];

                $productIds[] = (int) $productId;
            }

            /*
             * Lock the product records and load their
             * variant information.
             */
            $products = Product::with([
                'colors',
                'sizes',
                'productImages',
            ])
                ->whereIn('id', array_unique($productIds))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $validatedItems = [];
            $quantityByProduct = [];
            
            $subtotal = 0.0;
            $totalQuantity = 0;
            $isDropshipping = null;

            foreach ($normalizedItems as $item) {
                $productId = $item['product_id'];

                if ($landingPage && $productId !== (int) $landingPage->product_id) {
                    throw new DomainException('Invalid landing page product.');
                }

                $product = $products->get($productId);

                if (!$product) {
                    throw new DomainException(
                        'A selected product is unavailable.'
                    );
                }

                /*
                 * Keep regular and dropshipping products
                 * in separate orders.
                 */
                $dropshipping = $product->b_product_id !== null;

                if (
                    $isDropshipping !== null &&
                    $isDropshipping !== $dropshipping
                ) {
                    throw new DomainException(
                        'Regular and dropshipping products cannot be ordered together.'
                    );
                }

                $isDropshipping = $dropshipping;

                /*
                 * Always recalculate the product price.
                 * Never trust a submitted unit price.
                 */
                $unitPrice = CartProductRules::validate(
                    $product,
                    $item['color'],
                    $item['size']
                );
                $unitPrice = $landingPage?->checkoutUnitPrice($unitPrice) ?? $unitPrice;

                if (!isset($quantityByProduct[$productId])) {
                    $quantityByProduct[$productId] = 0;
                }

                $quantityByProduct[$productId] += $item['qty'];

                $subtotal += $unitPrice * $item['qty'];
                $totalQuantity += $item['qty'];

                $validatedItems[] = [
                    'product_id' => $productId,
                    'qty' => $item['qty'],
                    'price' => $unitPrice,
                    'color' => $item['color'],
                    'size' => $item['size'],
                ];
            }

            /*
             * Validate aggregate quantity per product.
             */
            foreach ($quantityByProduct as $productId => $quantity) {
                CartProductRules::validateStock(
                    $products->get($productId),
                    $quantity
                );
            }

            /*
             * Calculate the final total on the server.
             */
            $subtotal = round($subtotal, 2);

            $grandTotal = round(
                $subtotal + $deliveryArea,
                2
            );

            if ($landingPage?->hasFreeDelivery() && $grandTotal > 999999.99) {
                throw new DomainException('Order total is too high. Please reduce the quantity.');
            }

            /*
             * Existing customer classification.
             */
            $customerExists = Order::where(
                'phone',
                $phone
            )->exists();

            $order = new Order();

            $order->orderId = $order->invoiceNumber();

            $order->name = $name;
            $order->phone = $phone;
            $order->address = $address;
            $order->area = $deliveryArea;

            $order->qty = $totalQuantity;
            $order->price = $grandTotal;

            $order->payment_type = 'cod';
            $order->order_type = $orderType;

            $order->customer_type = $customerExists
                ? 'Old Customer'
                : 'New Customer';

            $order->is_dropshipping = $isDropshipping;

            /*
             * Preserve existing employee assignment.
             */
            $employees = Admin::where(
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

            } elseif ($employees->isNotEmpty()) {
                $employee = $employees->random();

                $order->employee_id = $employee->id;

                $assignedCount = Order::where(
                    'employee_id',
                    $employee->id
                )
                    ->whereDate(
                        'created_at',
                        Carbon::today()
                    )
                    ->count();

                if (
                    $employee->order_limit !== null &&
                    $assignedCount >= (int) $employee->order_limit
                ) {
                    $employee->is_limit = true;
                    $employee->limit_updated_at = now();
                    $employee->save();
                }

            } else {
                $order->employee_id = $invoiceLock->id;
            }

            /*
             * Save the main order.
             */
            $order->save();
            OrderIp::record(
                $order,
                $orderIp,
                $landingPage ? 'landing_page' : 'storefront',
                $device
            );
            if ($metaContext !== null) {
                MetaPurchaseRecord::capture($order, $metaContext);
            }
            if ($ga4Context !== null) {
                Ga4PurchaseRecord::capture($order, $ga4Context);
            }

            /*
             * Save its validated product details.
             */
            foreach ($validatedItems as $item) {
                $detail = new OrderDetails();

                $detail->order_id = $order->id;
                $detail->product_id = $item['product_id'];
                $detail->qty = $item['qty'];
                $detail->price = $item['price'];
                $detail->color = $item['color'];
                $detail->size = $item['size'];

                $detail->save();
            }

            return $order;

        }, 3);
    }
}
