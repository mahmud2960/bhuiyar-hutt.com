<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderMetaPurchase extends Model
{
    public const AD_READY = 'ad_ready';
    public const AD_NO_CONSENT = 'ad_no_consent';
    public const AD_PROCESSING = 'ad_processing';
    public const AD_FAILED = 'ad_failed';

    protected $primaryKey = 'order_id';
    public $incrementing = false;
    public $timestamps = false;

    protected $guarded = ['*'];
    protected $hidden = ['fbp', 'fbc', 'client_user_agent', 'request_payload', 'api_response'];

    protected $casts = [
        'matching_consent' => 'boolean',
        'fbp' => 'encrypted',
        'fbc' => 'encrypted',
        'client_user_agent' => 'encrypted',
        'attempted_at' => 'integer',
        'uncertain_since' => 'integer',
        'sent_at' => 'integer',
        'attempts' => 'integer',
        'request_payload' => 'encrypted:array',
        'api_response' => 'array',
    ];
}
