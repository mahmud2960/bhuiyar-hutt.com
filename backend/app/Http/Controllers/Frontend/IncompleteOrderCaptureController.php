<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use App\Models\Product;
use App\Services\IncompleteOrderCapture;
use App\Support\CartIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class IncompleteOrderCaptureController extends Controller
{
    public function checkout(Request $request, IncompleteOrderCapture $capture)
    {
        $data = $this->validateLead($request, false);

        $carts = CartIdentity::query($request)
            ->orderBy('id')
            ->get();

        if ($carts->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Your cart is empty.',
            ], 422);
        }

        $products = Product::whereIn('id', $carts->pluck('product_id')->unique())
            ->get(['id', 'name', 'image'])
            ->keyBy('id');

        $items = $carts->map(function ($cart) use ($products) {
            $product = $products->get($cart->product_id);

            return [
                'product_id' => (int) $cart->product_id,
                'product_name' => optional($product)->name ?: 'Product #' . $cart->product_id,
                'product_image' => optional($product)->imageUrl,
                'qty' => max(1, (int) $cart->qty),
                'color' => $cart->color ?: null,
                'size' => $cart->size ?: null,
            ];
        })->values()->all();

        $estimatedTotal = round((float) $carts->sum(function ($cart) {
            return (float) $cart->price * max(1, (int) $cart->qty);
        }) + (int) $data['delivery_area'], 2);

        $draft = $capture->save([
            'source' => 'checkout',
            'source_key' => $capture->checkoutKey($request, $data['customer_phone']),
            'source_path' => $this->sourcePath($data['source_path'] ?? '/checkout'),
            'landing_page_id' => null,
            'name' => trim($data['customer_name']),
            'phone' => $data['customer_phone'],
            'address' => $this->nullableTrim($data['customer_address'] ?? null),
            'delivery_area' => (int) $data['delivery_area'],
            'items' => $items,
            'estimated_total' => $estimatedTotal,
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'data' => ['token' => $draft->public_token],
        ]);
    }

    public function landing(Request $request, string $slug, IncompleteOrderCapture $capture)
    {
        $landingPage = LandingPage::published()
            ->with('product:id,name,image,regular_price,discount_price')
            ->where('slug', $slug)
            ->first();

        if (!$landingPage || !$landingPage->product) {
            return response()->json([
                'success' => false,
                'message' => 'This landing page is unavailable.',
            ], 404);
        }

        $data = $this->validateLead($request, true, $landingPage->hasFreeDelivery());
        $quantity = max(1, min(100, (int) ($data['qty'] ?? 1)));
        $basePrice = (float) ($landingPage->product->discount_price ?: $landingPage->product->regular_price);
        $unitPrice = $landingPage->checkoutUnitPrice($basePrice);
        $delivery = $landingPage->hasFreeDelivery() ? 0 : (int) $data['delivery_area'];

        $draft = $capture->save([
            'source' => 'landing_page',
            'source_key' => $capture->landingKey($request, $landingPage, $data['customer_phone']),
            'source_path' => $this->sourcePath($data['source_path'] ?? '/lp/' . $landingPage->slug),
            'landing_page_id' => $landingPage->getKey(),
            'name' => trim($data['customer_name']),
            'phone' => $data['customer_phone'],
            'address' => $this->nullableTrim($data['customer_address'] ?? null),
            'delivery_area' => $delivery,
            'items' => [[
                'product_id' => (int) $landingPage->product_id,
                'product_name' => $landingPage->product->name,
                'product_image' => $landingPage->product->imageUrl,
                'qty' => $quantity,
                'color' => $this->nullableTrim($data['color'] ?? null),
                'size' => $this->nullableTrim($data['size'] ?? null),
            ]],
            'estimated_total' => round($unitPrice * $quantity + $delivery, 2),
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'data' => ['token' => $draft->public_token],
        ]);
    }

    private function validateLead(Request $request, bool $landing, bool $freeDelivery = false): array
    {
        $deliveryRule = $landing && $freeDelivery
            ? ['nullable', 'in:60,120']
            : ['required', 'in:60,120'];

        return Validator::make($request->all(), [
            'customer_name' => ['required', 'string', 'min:2', 'max:255'],
            'customer_phone' => ['required', 'string', 'regex:/^01[3-9][0-9]{8}$/'],
            'customer_address' => ['nullable', 'string', 'max:2000'],
            'delivery_area' => $deliveryRule,
            'qty' => ['nullable', 'integer', 'min:1', 'max:100'],
            'color' => ['nullable', 'string', 'max:191'],
            'size' => ['nullable', 'string', 'max:191'],
            'source_path' => ['nullable', 'string', 'max:2048'],
            'capture_attempt' => ['nullable', 'string', 'regex:/^[a-zA-Z0-9-]{8,64}$/'],
        ])->validate();
    }

    private function sourcePath(?string $path): string
    {
        $path = trim((string) $path);

        return $path !== '' && strpos($path, '/') === 0 ? $path : '/';
    }

    private function nullableTrim($value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
