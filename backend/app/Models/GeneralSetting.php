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

    protected $casts = ['market_home_products' => 'array'];

    protected $hidden = ['market_home_products'];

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
