<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class NittozVariantPrices
{
    public static function key(string $label): string
    {
        return hash('sha256', $label);
    }

    public static function rules(): array
    {
        return [
            'nittoz_variant_prices' => 'sometimes|array',
            'nittoz_variant_prices.*' => 'nullable|numeric|between:0.01,999999.99',
        ];
    }

    // Older imports contain label => SKU. New entries also carry a selling price.
    public static function decode(?string $json): array
    {
        $map = json_decode($json ?? '[]', true);
        return is_array($map) ? $map : [];
    }

    public static function price($variant): ?float
    {
        $price = is_array($variant) ? ($variant['price'] ?? null) : null;
        return is_numeric($price) && $price >= 0.01 && $price <= 999999.99 ? round((float) $price, 2) : null;
    }

    public static function sku($variant): ?string
    {
        $sku = is_array($variant) ? ($variant['sku'] ?? null) : $variant;
        return is_string($sku) && $sku !== '' ? $sku : null;
    }

    public static function apply(array $variants, array $prices): array
    {
        $keys = [];
        foreach ($variants as $label => $variant) {
            $key = self::key($label);
            $keys[$key] = true;
            if (array_key_exists($key, $prices)) {
                $variants[$label] = ['sku' => self::sku($variant), 'price' => self::price(['price' => $prices[$key]])];
            }
        }
        if (array_diff_key($prices, $keys)) {
            throw ValidationException::withMessages(['nittoz_variant_prices' => 'Some variants changed. Reload the product before saving prices.']);
        }
        return $variants;
    }

    public static function forProduct(Product $product): array
    {
        if (!$product->is_variable || !Schema::hasTable('nittoz_products')) return [];
        return self::decode(DB::table('nittoz_products')->where('product_id', $product->id)->value('variants'));
    }

    public static function forProductIds(array $ids): array
    {
        if (!$ids || !Schema::hasTable('nittoz_products')) return [];
        return DB::table('nittoz_products')->whereIn('product_id', $ids)->pluck('variants', 'product_id')
            ->map(fn ($json) => self::decode($json))->all();
    }

    public static function sellingPrice(Product $product, $variant): ?float
    {
        $price = self::price($variant) ?? ((float) $product->discount_price > 0 ? $product->discount_price : $product->regular_price);
        return is_numeric($price) && is_finite((float) $price) && $price >= 0 ? round((float) $price, 2) : null;
    }
}
