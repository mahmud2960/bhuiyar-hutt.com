<?php

namespace Tests\Unit;

use App\Models\OtpSetting;
use App\Services\BulkSmsBdService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class BulkSmsBdServiceTest extends TestCase
{
    public function test_it_sends_the_otp_using_the_official_bulk_sms_bd_contract(): void
    {
        Http::fake([
            'bulksmsbd.net/api/smsapi' => Http::response([
                'response_code' => 202,
                'message' => 'SMS Submitted Successfully',
            ]),
        ]);

        $setting = new OtpSetting();
        $setting->api_key = 'test-api-key';
        $setting->sender_id = '8809601000000';
        $setting->message_template = 'Your OTP is {otp}.';

        (new BulkSmsBdService())->sendOtp($setting, '01771641122', '482913');

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://bulksmsbd.net/api/smsapi'
                && $request['api_key'] === 'test-api-key'
                && $request['senderid'] === '8809601000000'
                && $request['number'] === '8801771641122'
                && $request['message'] === 'Your OTP is 482913.';
        });
    }

    public function test_it_rejects_a_failed_provider_response(): void
    {
        Http::fake([
            'bulksmsbd.net/api/smsapi' => Http::response([
                'response_code' => 1007,
            ]),
        ]);

        $setting = new OtpSetting();
        $setting->api_key = 'test-api-key';
        $setting->sender_id = 'sender';
        $setting->message_template = 'OTP: {otp}';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('balance is insufficient');

        (new BulkSmsBdService())->sendOtp($setting, '01771641122', '482913');
    }
}
