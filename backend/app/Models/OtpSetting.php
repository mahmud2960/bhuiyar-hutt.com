<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

class OtpSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'enabled',
        'api_key',
        'sender_id',
        'message_template',
    ];

    protected $hidden = ['api_key'];

    protected $casts = ['enabled' => 'boolean'];

    public function setApiKeyAttribute($value): void
    {
        $this->attributes['api_key'] = Crypt::encryptString($value);
    }

    public function getApiKeyAttribute($value): ?string
    {
        return $value ? Crypt::decryptString($value) : null;
    }

    public static function current(): ?self
    {
        return Schema::hasTable('otp_settings')
            ? static::orderByDesc('id')->first()
            : null;
    }

    public static function isEnabled(): bool
    {
        return (bool) optional(static::current())->enabled;
    }
}
