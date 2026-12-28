<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

class SteadfastSetting extends Model
{
    use HasFactory;

    protected $fillable = ['api_key', 'secret_key'];

    protected $hidden = ['api_key', 'secret_key'];

    public function setApiKeyAttribute($value): void
    {
        $this->attributes['api_key'] = Crypt::encryptString($value);
    }

    public function getApiKeyAttribute($value): ?string
    {
        return $value ? Crypt::decryptString($value) : null;
    }

    public function setSecretKeyAttribute($value): void
    {
        $this->attributes['secret_key'] = Crypt::encryptString($value);
    }

    public function getSecretKeyAttribute($value): ?string
    {
        return $value ? Crypt::decryptString($value) : null;
    }

    public static function credentials(): array
    {
        $setting = Schema::hasTable('steadfast_settings') ? static::first() : null;

        return [
            'api_key' => optional($setting)->api_key ?: config('services.steadfast.api_key'),
            'secret_key' => optional($setting)->secret_key ?: config('services.steadfast.secret_key'),
        ];
    }
}
