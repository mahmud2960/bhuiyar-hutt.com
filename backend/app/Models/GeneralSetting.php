<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeneralSetting extends Model
{
    use HasFactory;

    public const STOREFRONT_THEMES = [
        'classic' => 'Classic',
        'market' => 'Market',
        'design3' => 'Design No 3',
        'design4' => 'Design No 4',
    ];

    public const MARKET_PRODUCT_ACTIONS = [
        'cart' => 'Add to Cart only',
        'order' => 'Order Now only',
        'both' => 'Add to Cart + Order Now',
    ];

    public const MARKET_HOME_SECTIONS = [
        'top_selling' => 'Top Selling Products',
        'featured' => 'Featured Products',
    ];

    public const MARKET_HOME_PRODUCT_LIMIT = 5;

    protected $guarded = [];

    protected $casts = [
        'market_home_products' => 'array',
        'design4_home_config' => 'array',
        'branding_logo_enabled' => 'boolean',
    ];

    protected $hidden = ['market_home_products', 'design4_home_config'];

    public static function defaultDesign4HomeConfig(): array
    {
        return [
            'schema_version' => 3,
            'theme' => [
                'primary_color' => '#f58220',
                'nav_color' => '#002522',
                'page_background' => '#fbfaf7',
                'card_radius' => '8',
            ],
            'hero' => [
                'main_banner_ids' => [],
                'side_banner_id' => null,
            ],
            'sections' => [
                [
                    'key' => 'featured_categories',
                    'type' => 'categories',
                    'title' => 'Featured Categories',
                    'visible' => true,
                    'category_ids' => [],
                ],
                [
                    'key' => 'top_selling',
                    'type' => 'products',
                    'title' => 'Top Selling Products',
                    'visible' => true,
                    'product_ids' => [],
                    'variant' => 'featured',
                    'button_label' => 'View All Items',
                ],
                [
                    'key' => 'brands',
                    'type' => 'brands',
                    'title' => 'Our Brands',
                    'visible' => true,
                    'brand_ids' => [],
                ],
                [
                    'key' => 'natural_honey',
                    'type' => 'products',
                    'title' => 'All Natural Honey',
                    'visible' => true,
                    'product_ids' => [],
                    'variant' => 'standard',
                    'button_label' => 'View All Items',
                ],
                [
                    'key' => 'combo_deals',
                    'type' => 'products',
                    'title' => 'Exclusive Combo Deals',
                    'visible' => true,
                    'product_ids' => [],
                    'variant' => 'combo',
                    'button_label' => 'View All Combos',
                ],
                [
                    'key' => 'premium_dates',
                    'type' => 'products',
                    'title' => 'Premium Dates',
                    'visible' => true,
                    'product_ids' => [],
                    'variant' => 'standard',
                    'button_label' => 'View All Items',
                ],
                [
                    'key' => 'mid_banner',
                    'type' => 'banner',
                    'title' => '',
                    'visible' => true,
                    'banner_id' => null,
                ],
                [
                    'key' => 'cooking_essentials',
                    'type' => 'products',
                    'title' => 'Cooking Essentials',
                    'visible' => true,
                    'product_ids' => [],
                    'variant' => 'standard',
                    'button_label' => 'View All Items',
                ],
                [
                    'key' => 'reviews',
                    'type' => 'reviews',
                    'title' => 'Customer Reviews',
                    'visible' => true,
                    'review_ids' => [],
                ],
            ],
        ];
    }

    public function activeDesign4HomeConfig(): array
    {
        $stored = $this->getAttribute('design4_home_config');

        if (!is_array($stored) || !$stored) {
            return self::defaultDesign4HomeConfig();
        }

        $default = self::defaultDesign4HomeConfig();
        $storedSections = is_array($stored['sections'] ?? null)
            ? array_values($stored['sections'])
            : [];
        $legacyProductDraft = (int) ($stored['schema_version'] ?? 0) < 3
            && count($storedSections)
            && collect($storedSections)->every(static fn ($section) => ($section['type'] ?? null) === 'products')
            && collect($storedSections)->pluck('key')->intersect([
                'featured_categories',
                'brands',
                'mid_banner',
                'reviews',
            ])->isNotEmpty();

        $sections = array_map(function (array $section, int $index) use ($default, $legacyProductDraft) {
            $key = (string) ($section['key'] ?? '');
            $defaultSection = $key !== ''
                ? collect($default['sections'])->firstWhere('key', $key)
                : ($default['sections'][$index] ?? null);

            if ($defaultSection) {
                // Normalize only the old all-product draft shape. Once the
                // builder saves a versioned config, an explicit admin type
                // must always win when the page is opened again.
                $section['type'] = $legacyProductDraft
                    ? $defaultSection['type']
                    : ($section['type'] ?? $defaultSection['type']);
                $section['variant'] = $section['variant'] ?? ($defaultSection['variant'] ?? 'standard');
                $section['button_label'] = $section['button_label'] ?? ($defaultSection['button_label'] ?? 'View All Items');
            }

            $section['visible'] = array_key_exists('visible', $section)
                ? filter_var($section['visible'], FILTER_VALIDATE_BOOLEAN)
                : true;

            return $section;
        }, array_values($stored['sections']), array_keys(array_values($stored['sections'])));

        return [
            'schema_version' => $stored['schema_version'] ?? ($default['schema_version'] ?? 3),
            'theme' => array_merge($default['theme'], is_array($stored['theme'] ?? null) ? $stored['theme'] : []),
            'hero' => array_merge($default['hero'], is_array($stored['hero'] ?? null) ? $stored['hero'] : []),
            'sections' => is_array($stored['sections'] ?? null) && count($stored['sections'])
                ? array_values($sections)
                : $default['sections'],
        ];
    }

    public function activeStorefrontTheme(): string
    {
        $theme = $this->getAttribute('storefront_theme');

        return isset(self::STOREFRONT_THEMES[$theme]) ? $theme : 'classic';
    }

    public function activeMarketProductActions(): string
    {
        $actions = $this->getAttribute('market_product_actions');

        return isset(self::MARKET_PRODUCT_ACTIONS[$actions]) ? $actions : 'cart';
    }
}
