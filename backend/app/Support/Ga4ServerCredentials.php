<?php

namespace App\Support;

use App\Models\Ga4ServerSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Schema;

class Ga4ServerCredentials
{
    public const MEASUREMENT_PATTERN = '/\AG-[A-Z0-9]{4,20}\z/i';
    public const SECRET_PATTERN = '/\A[A-Za-z0-9_-]{8,128}\z/';

    public static function available(): bool
    {
        return Schema::hasTable('ga4_server_settings');
    }

    public static function fromEnvironment(): array
    {
        return [
            strtoupper(trim((string) config('services.ga4_server.measurement_id'))),
            trim((string) config('services.ga4_server.api_secret')),
            filter_var(config('services.ga4_server.enabled', false), FILTER_VALIDATE_BOOLEAN),
        ];
    }

    public static function resolve(): ?array
    {
        $setting = self::available() ? Ga4ServerSetting::find(1) : null;
        try {
            [$measurement, $secret, $enabled] = $setting
                ? [(string) $setting->measurement_id, (string) $setting->api_secret, (bool) $setting->enabled]
                : self::fromEnvironment();
        } catch (DecryptException) {
            return null;
        }

        return $enabled && preg_match(self::MEASUREMENT_PATTERN, $measurement)
            && preg_match(self::SECRET_PATTERN, $secret)
            ? [strtoupper($measurement), $secret]
            : null;
    }

    public static function measurementId(): ?string
    {
        $setting = self::available() ? Ga4ServerSetting::find(1) : null;
        $measurement = $setting?->measurement_id ?: self::fromEnvironment()[0];

        return preg_match(self::MEASUREMENT_PATTERN, (string) $measurement)
            ? strtoupper((string) $measurement)
            : null;
    }
}
