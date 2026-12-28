<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NittozSetting extends Model
{
    public const DEFAULT_HOST = 'dropshipper.nittoz.com';
    public $timestamps = false;
    protected $hidden = ['credentials'];
    protected $casts = ['credentials' => 'encrypted:array'];

    public static function validHost(string $host): bool
    {
        return strlen($host) <= 191 && preg_match('/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+nittoz\.com\z/', $host) === 1;
    }
}
