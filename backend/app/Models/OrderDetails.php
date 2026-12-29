<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class OrderDetails extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (OrderDetails $detail) {
            if (! Schema::hasColumn('order_details', 'product_name')
                || ! Schema::hasColumn('order_details', 'product_image')) {
                return;
            }

            $product = Product::find($detail->product_id);
            if (!$product) {
                return;
            }

            $detail->product_name = $detail->product_name ?: $product->name;
            $detail->product_image = $detail->product_image ?: $product->image;
        });
    }

    //===================================== Relationship ======================================//

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id')
            ->with('category')
            ->withDefault(function (Product $product, OrderDetails $detail) {
                $product->name = $detail->product_name ?: 'Product not found';
                $product->image = null;
            });
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }
}
