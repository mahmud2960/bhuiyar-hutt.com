<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use App\Support\CartProductRules;
use DomainException;
use Illuminate\Http\Request;

class LandingPagePriceController extends Controller
{
    public function quote(Request $request, $slug)
    {
        $validated = $request->validate([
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
            'qty' => [
                'required',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $landingPage = LandingPage::with([
            'product.colors',
            'product.sizes',
            'product.productImages',
        ])
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $product = $landingPage->product;

        if (!$product || (int) $product->status !== 1) {
            abort(404);
        }

        $quantity = (int) $validated['qty'];

        $color = CartProductRules::normalize(
            $validated['color'] ?? null
        );

        $size = CartProductRules::normalize(
            $validated['size'] ?? null
        );

        try {
            $unitPrice = CartProductRules::validate(
                $product,
                $color,
                $size
            );

            CartProductRules::validateStock(
                $product,
                $quantity
            );

            $unitPrice = $landingPage->checkoutUnitPrice($unitPrice);
            $subtotal = round($unitPrice * $quantity, 2);
            if ($landingPage->hasFreeDelivery() && $subtotal > 999999.99) {
                throw new DomainException('Order total is too high. Please reduce the quantity.');
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'landing_page_id' => $landingPage->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'color' => $color,
                    'size' => $size,
                    'qty' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                    'currency' => 'BDT',
                ],
            ]);

        } catch (DomainException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }
}
