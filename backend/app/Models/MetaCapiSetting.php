<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetaCapiSetting extends Model
{
    protected $table = 'meta_capi_settings';
    protected $hidden = ['access_token'];
    protected $casts = ['access_token' => 'encrypted'];
    public $incrementing = false;
    public $timestamps = false;
}
