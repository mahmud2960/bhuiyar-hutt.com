<?php

namespace App\Support;

use App\Models\GeneralSetting;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class SiteBrand
{
    private static ?string $resolvedName = null;

    public static function name(): string
    {
        if (self::$resolvedName !== null) {
            return self::$resolvedName;
        }

        $fallback = 'Masemart';

        try {
            if (Schema::hasTable('general_settings') && Schema::hasColumn('general_settings', 'site_name')) {
                $name = trim((string) GeneralSetting::query()->value('site_name'));

                if ($name !== '') {
                    return self::$resolvedName = $name;
                }
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return self::$resolvedName = $fallback;
    }

    public static function url(): string
    {
        return rtrim((string) config('app.url'), '/');
    }

    public static function reset(): void
    {
        self::$resolvedName = null;
    }
}
