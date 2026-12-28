<?php

namespace App\Services;

use App\Models\OtpSetting;
use App\Support\SiteBrand;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class BulkSmsBdService
{
    private const ENDPOINT = 'https://bulksmsbd.net/api/smsapi';

    public function sendOtp(OtpSetting $setting, string $phone, string $otp): void
    {
        $template = str_replace('Masemart', SiteBrand::name(), $setting->message_template);
        $this->sendMessage($setting, $phone, str_replace('{otp}', $otp, $template), 15);
    }

    public function sendMessage(OtpSetting $setting, string $phone, string $message, int $timeout = 8): void
    {
        $number = '88' . $phone;

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout($timeout)
                ->post(self::ENDPOINT, [
                    'api_key' => $setting->api_key,
                    'type' => 'text',
                    'number' => $number,
                    'senderid' => $setting->sender_id,
                    'message' => $message,
                ]);
        } catch (Throwable $exception) {
            throw new RuntimeException('SMS service is currently unavailable.', 0, $exception);
        }

        $data = $response->json();
        $code = is_array($data)
            ? ($data['response_code'] ?? $data['code'] ?? null)
            : trim($response->body(), " \t\n\r\0\x0B\"");

        if (! $response->successful() || (string) $code !== '202') {
            $message = is_array($data)
                ? ($data['message'] ?? $data['error'] ?? null)
                : null;

            throw new RuntimeException($message ?: $this->errorMessage((string) $code));
        }
    }

    private function errorMessage(string $code): string
    {
        $messages = [
            '1001' => 'The phone number was rejected by the SMS provider.',
            '1002' => 'The BulkSMSBD Sender ID is invalid or disabled.',
            '1003' => 'BulkSMSBD credentials or required fields are missing.',
            '1007' => 'BulkSMSBD balance is insufficient.',
            '1011' => 'The BulkSMSBD API key is invalid.',
            '1012' => 'This masking Sender ID requires a Bengali message.',
            '1031' => 'The BulkSMSBD account is not verified.',
            '1032' => 'This server IP is not whitelisted in BulkSMSBD.',
        ];

        return $messages[$code] ?? 'BulkSMSBD could not submit the SMS message.';
    }
}
