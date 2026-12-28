<?php

namespace App\Http\Controllers\Api;

use App\Services\NittozVariantPrices;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Category;
use App\Models\GeneralSetting;
use App\Models\Product;
use App\Models\Subcategory;
use App\Support\CartIdentity;
use App\Support\CartProductRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | PRODUCT LISTING
    |--------------------------------------------------------------------------
    */

    public function getProducts()
    {
        try {
            $products = [
                'hotProducts' => Product::where('product_type', 'hot')
                    ->where('status', 1)
                    ->orderBy('priority', 'desc')
                    ->paginate(30),

                'newProducts' => Product::where('product_type', 'new')
                    ->where('status', 1)
                    ->orderBy('priority', 'desc')
                    ->paginate(30),

                'regularProducts' => Product::where('product_type', 'feature')
                    ->where('status', 1)
                    ->orderBy('priority', 'desc')
                    ->paginate(30),

                'discountProducts' => Product::where('product_type', 'discount')
                    ->where('status', 1)
                    ->orderBy('priority', 'desc')
                    ->paginate(30),
            ];

            return $this->success(
                'Products retrieved successfully',
                $products + $this->marketHomeProducts()
            );
        } catch (\Throwable $e) {
            report($e);

            return $this->error(
                'Failed to retrieve products.',
                500
            );
        }
    }

    private function marketHomeProducts(): array
    {
        $selections = GeneralSetting::first()?->market_home_products ?? [];
        $sections = [
            'top_selling' => 'marketTopSellingProducts',
            'featured' => 'marketFeaturedProducts',
        ];
        $ids = [];
        foreach ($sections as $section => $key) {
            $ids[$key] = array_slice((array) ($selections[$section] ?? []), 0, GeneralSetting::MARKET_HOME_PRODUCT_LIMIT);
        }

        $allIds = array_unique(array_merge(...array_values($ids)));
        if (!$allIds) {
            return [];
        }

        $activeProducts = Product::where('status', 1)->whereIn('id', $allIds)->get()->keyBy('id');
        $groups = [];
        foreach ($ids as $key => $productIds) {
            if ($productIds) {
                $groups[$key] = ['data' => collect($productIds)->map(fn ($id) => $activeProducts->get($id))->filter()->values()];
            }
        }

        return $groups;
    }

    public function getProductById($slug)
    {
        try {
            $product = Product::with([
                'category',
                'productImages',
                'colors',
                'sizes',
                'reviews',
            ])
                ->where('slug', $slug)
                ->first();

            if (!$product) {
                return $this->error('Product not found', 404);
            }

            $variants = NittozVariantPrices::forProduct($product);
            if ($variants) {
                $product->setAttribute('nittoz_variant_prices', (object) array_map([NittozVariantPrices::class, 'price'], $variants));
            }

            $related = Product::with('reviews', 'category')
                ->where('status', 1)
                ->where('cat_id', $product->cat_id)
                ->where('id', '!=', $product->id)
                ->get();

            return $this->success(
                'Product retrieved successfully',
                [
                    'product' => $product,
                    'related' => $related,
                ]
            );
        } catch (\Throwable $e) {
            report($e);

            return $this->error(
                'Failed to retrieve product.',
                500
            );
        }
    }

    public function shopProducts()
    {
        try {
            $products = Product::where('status', 1)
                ->orderBy('priority', 'desc')
                ->paginate(50);

            return $this->success(
                'Products retrieved successfully',
                $products
            );
        } catch (\Throwable $e) {
            report($e);

            return $this->error(
                'Failed to retrieve products.',
                500
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GUEST CART HELPERS
    |--------------------------------------------------------------------------
    */

    private function guestCartQuery(string $token)
    {
        return Cart::query()
            ->where('cart_token', $token)
            ->whereNull('user_id');
    }

    private function loadProductForCart($id)
    {
        return Product::with([
            'colors',
            'sizes',
            'productImages',
        ])
            ->whereKey($id)
            ->lockForUpdate()
            ->first();
    }

    private function sameVariant(
        Cart $cart,
        $productId,
        ?string $color,
        ?string $size
    ): bool {
        return (int) $cart->product_id === (int) $productId
            && CartProductRules::normalize($cart->color) === $color
            && CartProductRules::normalize($cart->size) === $size;
    }

    /*
    |--------------------------------------------------------------------------
    | ADD PRODUCT TO CART
    |--------------------------------------------------------------------------
    */

    public function productAddtoCart(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'qty' => 'sometimes|integer|min:1',
            'color' => 'nullable|string|max:191',
            'size' => 'nullable|string|max:191',
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $token = CartIdentity::token($request);

        try {
            $cart = DB::transaction(function () use (
                $request,
                $id,
                $token
            ) {
                $product = $this->loadProductForCart($id);

                if (!$product) {
                    throw new \DomainException(
                        'Product not found.'
                    );
                }

                $color = CartProductRules::normalize(
                    $request->input('color')
                );

                $size = CartProductRules::normalize(
                    $request->input('size')
                );

                // Add-to-cart always means at least one item. Keeping a
                // server-side default also supports cached older frontends.
                $quantity = (int) $request->input('qty', 1);

                // Shared validation checks product status,
                // color, size, combinations and trusted price.
                $price = CartProductRules::validate(
                    $product,
                    $color,
                    $size
                );

                $carts = $this->guestCartQuery($token)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->with('product')
                    ->get();

                $isDropshipping =
                    $product->b_product_id !== null;

                $hasDifferentOrderType = $carts->contains(
                    function ($item) use ($isDropshipping) {
                        return $item->product &&
                            (
                                $item->product->b_product_id !== null
                            ) !== $isDropshipping;
                    }
                );

                // Preserve the original regular/dropshipping
                // cart separation behavior.
                if ($hasDifferentOrderType) {
                    $this->guestCartQuery($token)->delete();
                    $carts = collect();
                }

                $matchingItem = $carts->first(
                    function ($item) use (
                        $product,
                        $color,
                        $size
                    ) {
                        return $this->sameVariant(
                            $item,
                            $product->id,
                            $color,
                            $size
                        );
                    }
                );

                // Stock limit applies to all variants
                // of the same product in this guest cart.
                $existingQuantity = $carts
                    ->where('product_id', $product->id)
                    ->sum('qty');

                CartProductRules::validateStock(
                    $product,
                    (int) $existingQuantity + $quantity
                );

                if ($matchingItem) {
                    $matchingItem->qty =
                        (int) $matchingItem->qty + $quantity;

                    $matchingItem->price = $price;
                    $matchingItem->save();

                    return $matchingItem;
                }

                return Cart::create([
                    'user_id' => null,
                    'cart_token' => $token,
                    'ip_address' => null,
                    'product_id' => $product->id,
                    'qty' => $quantity,
                    'color' => $color,
                    'size' => $size,
                    'price' => $price,
                ]);
            }, 3);

            return $this->success(
                'Product added to cart successfully',
                $cart,
                201
            );

        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), 422);

        } catch (\Throwable $e) {
            report($e);

            return $this->error(
                'Failed to add product to cart.',
                500
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | COUNT CART PRODUCTS
    |--------------------------------------------------------------------------
    */

    public function countCartProducts(Request $request)
    {
        $count = (int) CartIdentity::query($request)->sum('qty');

        return $this->success(
            'Cart count retrieved successfully',
            $count
        )->header('Cache-Control', 'no-store, private');
    }

    /*
    |--------------------------------------------------------------------------
    | GET CART PRODUCTS
    |--------------------------------------------------------------------------
    */

    public function getCartProducts(Request $request)
    {
        $carts = CartIdentity::query($request)
            ->with('product')
            ->orderBy('id', 'desc')
            ->get();

        // A cart may predate an admin price edit. Display the same price checkout will revalidate.
        $variants = NittozVariantPrices::forProductIds($carts->filter(fn ($cart) => $cart->product?->is_variable)
            ->pluck('product_id')->unique()->values()->all());
        foreach ($carts as $cart) {
            $size = CartProductRules::normalize($cart->size);
            $option = $variants[$cart->product_id][$size] ?? null;
            if ($option !== null) {
                $cart->price = NittozVariantPrices::sellingPrice($cart->product, $option) ?? $cart->price;
            }
        }

        $subTotal = $carts->sum(function ($cart) {
            return (float) $cart->price
                * (int) $cart->qty;
        });

        return $this->success(
            'Cart products retrieved successfully',
            [
                'carts' => $carts,
                'subTotal' => round($subTotal, 2),
            ]
        )->header('Cache-Control', 'no-store, private');
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE CART QUANTITY / COLOR / SIZE
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'qty' => 'sometimes|required|integer|min:1',
            'color' => 'sometimes|nullable|string|max:191',
            'size' => 'sometimes|nullable|string|max:191',
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        if (
            !$request->exists('qty') &&
            !$request->exists('color') &&
            !$request->exists('size')
        ) {
            return $this->error(
                'No cart changes were provided.',
                422
            );
        }

        $token = CartIdentity::token($request);

        try {
            $result = DB::transaction(function () use (
                $request,
                $id,
                $token
            ) {
                $cart = $this->guestCartQuery($token)
                    ->whereKey($id)
                    ->lockForUpdate()
                    ->first();

                if (!$cart) {
                    throw new \DomainException(
                        'Cart item not found.'
                    );
                }

                $product = $this->loadProductForCart(
                    $cart->product_id
                );

                if (!$product) {
                    throw new \DomainException(
                        'Product is no longer available.'
                    );
                }

                // Preserve the current variant when
                // no replacement option is provided.
                $color = $request->exists('color')
                    ? CartProductRules::normalize(
                        $request->input('color')
                    )
                    : CartProductRules::normalize(
                        $cart->color
                    );

                $size = $request->exists('size')
                    ? CartProductRules::normalize(
                        $request->input('size')
                    )
                    : CartProductRules::normalize(
                        $cart->size
                    );

                $quantity = $request->exists('qty')
                    ? (int) $request->input('qty')
                    : (int) $cart->qty;

                $price = CartProductRules::validate(
                    $product,
                    $color,
                    $size
                );

                $otherCarts = $this->guestCartQuery($token)
                    ->where('product_id', $product->id)
                    ->where('id', '!=', $cart->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                // The target variant might already be
                // present as another cart row.
                $matchingItem = $otherCarts->first(
                    function ($item) use (
                        $product,
                        $color,
                        $size
                    ) {
                        return $this->sameVariant(
                            $item,
                            $product->id,
                            $color,
                            $size
                        );
                    }
                );

                $remainingQuantity = $otherCarts->sum('qty');

                CartProductRules::validateStock(
                    $product,
                    (int) $remainingQuantity + $quantity
                );

                if ($matchingItem) {
                    $matchingItem->qty =
                        (int) $matchingItem->qty + $quantity;

                    $matchingItem->price = $price;
                    $matchingItem->save();

                    $cart->delete();

                    return [
                        'cart' => $matchingItem,
                        'merged' => true,
                    ];
                }

                $cart->qty = $quantity;
                $cart->color = $color;
                $cart->size = $size;
                $cart->price = $price;
                $cart->save();

                return [
                    'cart' => $cart,
                    'merged' => false,
                ];
            }, 3);

            return $this->success(
                $result['merged']
                    ? 'Matching variant merged successfully.'
                    : 'Cart updated successfully.',
                $result['cart']
            );

        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), 422);

        } catch (\Throwable $e) {
            report($e);

            return $this->error(
                'Failed to update cart.',
                500
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE CART PRODUCT
    |--------------------------------------------------------------------------
    */

    public function deleteCart(Request $request, $id)
    {
        $token = CartIdentity::token($request);

        try {
            $cart = $this->guestCartQuery($token)
                ->whereKey($id)
                ->first();

            if (!$cart) {
                return $this->error(
                    'Cart item not found',
                    404
                );
            }

            $cart->delete();

            return $this->success(
                'Cart deleted successfully',
                $cart
            );

        } catch (\Throwable $e) {
            report($e);

            return $this->error(
                'Failed to delete cart item.',
                500
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CATEGORY PRODUCTS
    |--------------------------------------------------------------------------
    */

    public function getProductsByCatId($slug)
    {
        try {
            $category = Category::where('slug', $slug)
                ->first();

            if (!$category) {
                return $this->error(
                    'Category not found',
                    404
                );
            }

            $products = Product::where('status', 1)
                ->where('cat_id', $category->id)
                ->orderBy('priority', 'desc')
                ->get();

            if ($products->isEmpty()) {
                return $this->error(
                    'Products not found',
                    404
                );
            }

            return $this->success(
                'Products retrieved successfully',
                $products
            );

        } catch (\Throwable $e) {
            report($e);

            return $this->error(
                'Failed to retrieve products.',
                500
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SUBCATEGORY PRODUCTS
    |--------------------------------------------------------------------------
    */

    public function getProductsBySubCatId($slug)
    {
        try {
            $subcategory = Subcategory::where(
                'slug',
                $slug
            )->first();

            if (!$subcategory) {
                return $this->error(
                    'Subcategory not found',
                    404
                );
            }

            $products = Product::where('status', 1)
                ->where('sub_cat_id', $subcategory->id)
                ->orderBy('priority', 'desc')
                ->get();

            if ($products->isEmpty()) {
                return $this->error(
                    'Products not found',
                    404
                );
            }

            return $this->success(
                'Products retrieved successfully',
                $products
            );

        } catch (\Throwable $e) {
            report($e);

            return $this->error(
                'Failed to retrieve products.',
                500
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SEARCH PRODUCTS
    |--------------------------------------------------------------------------
    */

    public function getProductsSearchByName($p_name)
    {
        try {
            $products = Product::where('status', 1)
                ->where(
                    'name',
                    'like',
                    '%' . $p_name . '%'
                )
                ->orderBy('priority', 'asc')
                ->get();

            if ($products->isEmpty()) {
                return $this->error(
                    'Products not found',
                    404
                );
            }

            return $this->success(
                'Products retrieved successfully',
                $products
            );

        } catch (\Throwable $e) {
            report($e);

            return $this->error(
                'Failed to search products.',
                500
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RESPONSE HELPERS
    |--------------------------------------------------------------------------
    */

    private function success(
        $message,
        $data,
        $status = 200
    ) {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    private function error($message, $status = 400)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
        ], $status);
    }

    private function validationError($validator)
    {
        return response()->json([
            'success' => false,
            'message' => 'Validation errors',
            'errors' => $validator->errors(),
        ], 422);
    }
}
