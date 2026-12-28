<?php

namespace App\Support;

use App\Models\MetaCapiSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Schema;

class MetaCapiCredentials
{
    public const DATASET_PATTERN = '/\A[0-9]{5,25}\z/';
    public const VERSION_PATTERN = '/\Av[0-9]{1,3}\.[0-9]+\z/';
    public const TOKEN_PATTERN = '/\A[!-~]{1,2048}\z/';

    public static function available(): bool
    {
        return Schema::hasTable('meta_capi_settings');
    }

    public static function fromEnvironment(): array
    {
        return [
            trim((string) config('services.meta_capi.dataset_id')) ?: trim((string) config('services.tracking.meta_pixel_id')),
            trim((string) config('services.meta_capi.graph_version')),
            trim((string) config('services.meta_capi.access_token')),
        ];
    }

    public static function resolve(): ?array
    {
        $setting = self::available() ? MetaCapiSetting::find(1) : null;
        try {
            [$dataset, $version, $token] = $setting
                ? [(string) $setting->dataset_id, (string) $setting->graph_version, (string) $setting->access_token]
                : self::fromEnvironment();
        } catch (DecryptException) {
            return null; // Do not silently send to a different dataset.
        }
        return preg_match(self::DATASET_PATTERN, $dataset) && preg_match(self::VERSION_PATTERN, $version)
            && preg_match(self::TOKEN_PATTERN, $token) ? [$dataset, $version, $token] : null;
    }
}
