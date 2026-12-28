<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'image',
        'banner',
        'status',
        'priority',
    ];

    protected $appends = [
        'imageUrl',
        'bannerUrl',
    ];

    public function getImageUrlAttribute()
    {
        if (empty($this->image) || ! is_file(public_path('category/' . basename($this->image)))) {
            return null;
        }

        return url(
            '/category/' .
            rawurlencode(basename($this->image))
        );
    }

    public function getBannerUrlAttribute()
    {
        if (empty($this->banner) || ! is_file(public_path('category/' . basename($this->banner)))) {
            return null;
        }

        return url(
            '/category/' .
            rawurlencode(basename($this->banner))
        );
    }

    public function subcategories()
    {
        return $this->hasMany(
            Subcategory::class,
            'cat_id',
            'id'
        );
    }

    public function brands()
    {
        return $this->hasMany(
            Brand::class,
            'cat_id',
            'id'
        );
    }

    public function products()
    {
        return $this->hasMany(
            Product::class,
            'cat_id',
            'id'
        );
    }
}
