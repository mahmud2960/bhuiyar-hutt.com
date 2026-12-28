<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class OrderSmsSetting extends Model
{
    public const DEFAULT_TEMPLATE = "Masemart: আপনার অর্ডার {order_id} গ্রহণ করা হয়েছে।\nCOD: {cod_amount}\nTrack: {tracking_link}";

    public static function defaultTemplate(): string
    {
        return \App\Support\SiteBrand::name().": আপনার অর্ডার {order_id} গ্রহণ করা হয়েছে।\nCOD: {cod_amount}\nTrack: {tracking_link}";
    }

    public $incrementing = false;

    protected $casts = ['enabled' => 'boolean'];

    public static function isInstalled(): bool
    {
        return Schema::hasTable('order_sms_settings');
    }

    public static function current(): ?self
    {
        return static::isInstalled() ? static::find(1) : null;
    }
}
