<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderSmsSetting;
use App\Models\OtpSetting;
use App\Support\SiteBrand;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class OrderConfirmationSms
{
    public function __construct(private OrderTrackingLink $trackingLink)
    {
    }

    public function sendFor(Order $order, BulkSmsBdService $sms): void
    {
        try {
            $settings = OrderSmsSetting::current();
            if (! optional($settings)->enabled || $order->payment_type !== 'cod') {
                return;
            }

            $phone = (string) $order->phone;
            if (! preg_match('/\A01[0-9]{9}\z/', $phone)) {
                return;
            }

            $credentials = OtpSetting::current();
            if (! $credentials || ! $credentials->api_key || ! $credentials->sender_id) {
                throw new RuntimeException('BulkSMSBD credentials are unavailable.');
            }

            $baseUrl = rtrim((string) config('app.url'), '/');
            if (! filter_var($baseUrl, FILTER_VALIDATE_URL) || ! preg_match('/\Ahttps?:\/\//i', $baseUrl)) {
                throw new RuntimeException('The storefront URL is unavailable.');
            }

            $amount = (float) $order->price;
            $template = str_replace('Masemart', SiteBrand::name(), $settings->message_template);
            $message = strtr($template, [
                '{order_id}' => (string) $order->orderId,
                '{cod_amount}' => number_format($amount, $amount === floor($amount) ? 0 : 2) . ' Tk',
                '{tracking_link}' => $baseUrl . $this->trackingLink->pathFor($order),
            ]);

            $sms->sendMessage($credentials, $phone, $message);
        } catch (Throwable $exception) {
            // Never log provider payloads, the recipient number, or the SMS body/API key.
            Log::warning('Order confirmation SMS could not be submitted.', ['order_id' => $order->getKey()]);
        }
    }
}
