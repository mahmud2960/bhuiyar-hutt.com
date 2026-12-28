<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'gallery_image',
    ];

    protected $appends = [
        'imageUrl',
    ];

    public function getImageUrlAttribute()
    {
        if (!$this->gallery_image) {
            return null;
        }

        return url(
            '/galleryImage/' .
            rawurlencode(basename($this->gallery_image))
        );
    }

    public function product()
    {
        return $this->belongsTo(
            Product::class,
            'product_id',
            'id'
        );
    }

    public function pageProduct()
    {
        return $this->belongsTo(
            PageProduct::class,
            'product_page_id',
            'id'
        );
    }
}
