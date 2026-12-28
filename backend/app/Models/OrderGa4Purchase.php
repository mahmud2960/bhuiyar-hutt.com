<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderGa4Purchase extends Model
{
    protected $table = 'order_ga4_purchases';
    protected $primaryKey = 'order_id';
    public $incrementing = false;
    public $timestamps = false;
    protected $guarded = ['*'];
    protected $hidden = ['client_id', 'session_id', 'request_payload', 'api_response'];
    protected $casts = [
        'client_id' => 'encrypted',
        'session_id' => 'encrypted',
        'attempts' => 'integer',
        'attempted_at' => 'integer',
        'sent_at' => 'integer',
        'request_payload' => 'encrypted:array',
        'api_response' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
