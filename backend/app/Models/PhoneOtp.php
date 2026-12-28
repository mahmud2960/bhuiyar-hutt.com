<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PhoneOtp extends Model
{
    use HasFactory;

    protected $fillable = [
        'cart_token',
        'phone',
        'otp_hash',
        'expires_at',
        'verified_at',
        'attempts',
        'last_sent_at',
    ];

    protected $hidden = ['otp_hash', 'cart_token'];

    protected $casts = [
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
        'last_sent_at' => 'datetime',
    ];
}
