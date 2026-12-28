<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LandingPage extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'title',
        'slug',
        'headline',
        'subtitle',
        'banner_image',
        'video_url',
        'description',
        'benefits',
        'sections',
        'offer_text',
        'button_text',
        'theme_color',
        'button_color',
        'seo_title',
        'seo_description',
        'status',
        'published_at',

        // Advanced Landing Page Settings
        'template',
        'hero_media_type',
        'features',
        'trust_badges',
        'gallery_images',
        'offer_enabled',
        'offer_deadline',
        'gallery_enabled',
        'features_enabled',
        'trust_badges_enabled',
    ];

    protected $casts = [
        'benefits' => 'array',
        'sections' => 'array',
        'features' => 'array',
        'trust_badges' => 'array',
        'gallery_images' => 'array',

        'offer_enabled' => 'boolean',
        'gallery_enabled' => 'boolean',
        'features_enabled' => 'boolean',
        'trust_badges_enabled' => 'boolean',

        'published_at' => 'datetime',
        'offer_deadline' => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function hasFreeDelivery(): bool
    {
        return ($this->sections['checkout']['delivery_mode'] ?? null) === 'free';
    }

    public function deliveryNote(): string
    {
        return $this->sections['checkout']['delivery_note'] ?? '';
    }

    public function checkoutUnitPrice(float $productPrice): float
    {
        $price = $this->sections['checkout']['unit_price'] ?? null;

        return $this->hasFreeDelivery() && is_numeric($price) && (float) $price > 0
            ? (float) $price
            : $productPrice;
    }

    public function scopePublished($query)
    {
        return $query
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public static function mediaUrl(?string $path): ?string
    {
        if (
            empty($path) ||
            ! Str::startsWith($path, 'landing-pages/')
        ) {
            return null;
        }

        return route('landing-pages.media', [
            'path' => Str::after($path, 'landing-pages/'),
        ]);
    }
}
