<?php

namespace App\Support;

use App\Models\Product;
use App\Services\NittozVariantPrices;
use DomainException;

class CartProductRules
{
    public static function normalize($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private static function options($values)
    {
        return collect($values)
            ->map(function ($value) {
                return self::normalize($value);
            })
            ->filter(function ($value) {
                return $value !== null;
            })
            ->unique()
            ->values();
    }

    /**
     * Validate a purchasable product and calculate
     * its price using trusted database information.
     *
     * The product must have colors, sizes and
     * productImages loaded before calling this.
     */
    public static function validate(
        Product $product,
        $color = null,
        $size = null
    ): float {
        if ((int) $product->status !== 1) {
            throw new DomainException(
                'This product is no longer available.'
            );
        }

        $color = self::normalize($color);
        $size = self::normalize($size);

        $images = $product->productImages;

        // Colors can be defined in either relation.
        $colors = self::options(
            $product->colors->pluck('color')
                ->merge($images->pluck('color'))
        );

        // Sizes can be defined in either relation.
        $sizes = self::options(
            $product->sizes->pluck('size')
                ->merge($images->pluck('size'))
        );

        if ($colors->isNotEmpty()) {
            if (
                $color === null ||
                !$colors->contains($color)
            ) {
                throw new DomainException(
                    'Please select a valid product color.'
                );
            }
        } elseif ($color !== null) {
            throw new DomainException(
                'This product has no color options.'
            );
        }

        if ($sizes->isNotEmpty()) {
            if (
                $size === null ||
                !$sizes->contains($size)
            ) {
                throw new DomainException(
                    'Please select a valid product size.'
                );
            }
        } elseif ($size !== null) {
            throw new DomainException(
                'This product has no size options.'
            );
        }

        /*
         * Validate exact combinations only when
         * the product image records explicitly
         * define BOTH color and size.
         *
         * Separate image-only color/size records
         * are not treated as combination records.
         */
        $combinationRecords = $images->filter(
            function ($image) {
                return self::normalize($image->color) !== null
                    && self::normalize($image->size) !== null;
            }
        );

        if (
            $color !== null &&
            $size !== null &&
            $combinationRecords->isNotEmpty()
        ) {
            $matchingCombination = $combinationRecords
                ->first(function ($image) use ($color, $size) {
                    return self::normalize($image->color) === $color
                        && self::normalize($image->size) === $size;
                });

            if (!$matchingCombination) {
                throw new DomainException(
                    'This color and size combination is unavailable.'
                );
            }
        }

        /*
         * Default product price.
         * Zero or null discount means use
         * the regular price.
         */
        $discount = $product->discount_price;

        $price = (
            is_numeric($discount) &&
            (float) $discount > 0
        )
            ? $discount
            : $product->regular_price;

        $nittozVariants = NittozVariantPrices::forProduct($product);
        if ($nittozVariants) {
            if ($size === null || !array_key_exists($size, $nittozVariants)) {
                throw new DomainException('Please select a valid product variant.');
            }
            $price = NittozVariantPrices::sellingPrice($product, $nittozVariants[$size]);
            if ($price === null) {
                throw new DomainException('A valid product price is unavailable.');
            }
            return $price;
        }

        /*
         * Prefer exact combination price when
         * the database provides one.
         */
        $priceRecord = null;

        if ($color !== null && $size !== null) {
            $priceRecord = $images->first(
                function ($image) use ($color, $size) {
                    return self::normalize($image->color) === $color
                        && self::normalize($image->size) === $size
                        && $image->price !== null
                        && $image->price !== '';
                }
            );
        }

        /*
         * Otherwise use the existing project rule:
         * size-based price from product_images.
         */
        if (!$priceRecord && $size !== null) {
            $priceRecord = $images->first(
                function ($image) use ($size) {
                    return self::normalize($image->size) === $size
                        && self::normalize($image->color) === null
                        && $image->price !== null
                        && $image->price !== '';
                }
            );

            // For legacy products where size records
            // also happen to carry color information,
            // use a matching size record only if no
            // explicit combination records exist.
            if (
                !$priceRecord &&
                $combinationRecords->isEmpty()
            ) {
                $priceRecord = $images->first(
                    function ($image) use ($size) {
                        return self::normalize($image->size) === $size
                            && $image->price !== null
                            && $image->price !== '';
                    }
                );
            }
        }

        if ($priceRecord) {
            $price = $priceRecord->price;
        }

        /*
         * If prices are stored on combination records,
         * a missing combination price must not silently
         * use another combination's price.
         */
        if (
            $combinationRecords->isNotEmpty() &&
            $color !== null &&
            $size !== null &&
            !$priceRecord
        ) {
            throw new DomainException(
                'Price is unavailable for this product combination.'
            );
        }

        if (
            !is_numeric($price) ||
            !is_finite((float) $price) ||
            (float) $price < 0
        ) {
            throw new DomainException(
                'A valid product price is unavailable.'
            );
        }

        return round((float) $price, 2);
    }

    /**
     * Validate product quantity against
     * the available product-level stock.
     */
    public static function validateStock(
        Product $product,
        int $quantity
    ): void {
        if ($quantity < 1) {
            throw new DomainException(
                'Product quantity must be at least one.'
            );
        }

        if (
            $product->qty !== null &&
            $quantity > (int) $product->qty
        ) {
            throw new DomainException(
                'Requested quantity exceeds available stock for '
                . $product->name
                . '.'
            );
        }
    }
}
