<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\FraudCheckController;
use App\Models\Order;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FraudCheckControllerTest extends TestCase
{
    public function test_it_normalizes_the_order_phone_and_returns_fraud_data(): void
    {
        config([
            'services.fraud_checker.api_key' => 'test-key',
            'services.fraud_checker.url' => 'https://smsoft.net/fraud/api/v1/check',
            'services.fraud_checker.origin' => 'https://masemart.com',
        ]);
        session(['name' => 'admin', 'id' => 1]);

        Http::fake([
            'smsoft.net/*' => Http::response([
                'success' => true,
                'phone' => '01771641122',
                'total_parcels' => 10,
                'total_delivered' => 9,
                'total_cancelled' => 1,
                'delivery_rate' => 90,
                'apis' => [],
            ], 200),
        ]);

        $order = new Order();
        $order->id = 25;
        $order->phone = '+880 1771-641122';
        $order->employee_id = 1;

        $response = (new FraudCheckController())->check(
            Request::create('/orders/25/fraud-check', 'POST'),
            $order
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($response->getData(true)['success']);

        Http::assertSent(function (ClientRequest $request) {
            return $request['phone'] === '01771641122'
                && $request->hasHeader('X-API-Key', 'test-key')
                && $request->hasHeader('Origin', 'https://masemart.com');
        });
    }

    public function test_it_rejects_an_invalid_order_phone_without_calling_the_api(): void
    {
        config(['services.fraud_checker.api_key' => 'test-key']);
        session(['name' => 'admin', 'id' => 1]);
        Http::fake();

        $order = new Order();
        $order->id = 26;
        $order->phone = '12345';

        $response = (new FraudCheckController())->check(
            Request::create('/orders/26/fraud-check', 'POST'),
            $order
        );

        $this->assertSame(422, $response->getStatusCode());
        $this->assertFalse($response->getData(true)['success']);
        Http::assertNothingSent();
    }
}
