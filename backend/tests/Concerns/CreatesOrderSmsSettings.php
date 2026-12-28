<?php

namespace Tests\Concerns;

use App\Models\OrderSmsSetting;
use App\Models\OtpSetting;

trait CreatesOrderSmsSettings
{
    private function createOrderSmsTables(): void
    {
        require_once database_path('migrations/2026_11_23_000001_create_otp_settings_table.php');
        require_once database_path('migrations/2026_12_06_000002_create_order_sms_settings_table.php');
        (new \CreateOtpSettingsTable())->up();
        (new \CreateOrderSmsSettingsTable())->up();
    }

    private function saveSmsCredentials(bool $otpEnabled = false): void
    {
        $credentials = new OtpSetting();
        $credentials->enabled = $otpEnabled;
        $credentials->api_key = 'fake-test-sms-key';
        $credentials->sender_id = 'Test Sender';
        $credentials->save();
    }

    private function enableConfirmationSms(bool $otpEnabled = false): void
    {
        $this->createOrderSmsTables();
        $this->saveSmsCredentials($otpEnabled);
        $setting = new OrderSmsSetting();
        $setting->id = 1;
        $setting->enabled = true;
        $setting->message_template = OrderSmsSetting::DEFAULT_TEMPLATE;
        $setting->save();
        config(['app.url' => 'https://masemart.example']);
    }
}
