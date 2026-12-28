<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ga4ServerSetting extends Model
{
    protected $table = 'ga4_server_settings';
    protected $hidden = ['api_secret'];
    protected $casts = ['api_secret' => 'encrypted', 'enabled' => 'boolean'];
    public $incrementing = false;
    public $timestamps = false;
}
