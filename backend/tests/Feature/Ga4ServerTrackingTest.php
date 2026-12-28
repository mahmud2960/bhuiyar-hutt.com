<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderGa4Purchase;
use App\Models\Ga4ServerSetting;
use App\Services\Ga4PurchaseSender;
use App\Support\Ga4PurchaseRecord;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Ga4ServerTrackingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.key' => 'base64:' . base64_encode(str_repeat('g', 32)),
            'services.ga4_server' => [
                'measurement_id' => 'G-TEST1234',
                'api_secret' => 'secret_test_1234',
                'enabled' => true,
            ],
        ]);
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('orderId');
            $table->decimal('price', 10, 2);
            $table->decimal('area', 10, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('name');
        });
        Schema::create('order_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
            $table->integer('qty');
            $table->decimal('price', 10, 2);
        });
        (require database_path('migrations/2026_12_20_000001_create_ga4_server_tracking_tables.php'))->up();
    }

    public function test_purchase_is_sent_once_to_official_ga4_endpoint(): void
    {
        Http::fake(['www.google-analytics.com/*' => Http::response('', 204)]);
        DB::table('categories')->insert(['id' => 1, 'name' => 'Smart Gadgets']);
        DB::table('products')->insert(['id' => 7, 'category_id' => 1, 'name' => 'Test Watch']);
        $order = Order::forceCreate(['orderId' => 'MSM1001', 'price' => 1250, 'area' => 60]);
        DB::table('order_details')->insert(['order_id' => $order->id, 'product_id' => 7, 'qty' => 2, 'price' => 595]);

        $request = Request::create('/checkout', 'POST', [
            'ga_client_id' => '123456789.987654321',
            'ga_session_id' => '1797000000',
        ]);
        Ga4PurchaseRecord::capture($order, Ga4PurchaseRecord::checkoutContext($request, '/checkout'));

        $sender = app(Ga4PurchaseSender::class);
        $this->assertTrue($sender->send($order->id));
        $this->assertFalse($sender->send($order->id));
        Http::assertSentCount(1);

        [$httpRequest] = Http::recorded()->first();
        $this->assertStringStartsWith('https://www.google-analytics.com/mp/collect?', $httpRequest->url());
        $this->assertSame('123456789.987654321', $httpRequest->data()['client_id']);
        $this->assertSame('purchase', $httpRequest->data()['events'][0]['name']);
        $this->assertSame('MSM1001', $httpRequest->data()['events'][0]['params']['transaction_id']);
        $this->assertSame('BDT', $httpRequest->data()['events'][0]['params']['currency']);
        $this->assertEquals(1250, $httpRequest->data()['events'][0]['params']['value']);
        $this->assertSame(2, $httpRequest->data()['events'][0]['params']['items'][0]['quantity']);

        $record = OrderGa4Purchase::findOrFail($order->id);
        $this->assertSame('sent', $record->state);
        $this->assertSame(1, $record->attempts);
        $this->assertNull($record->client_id);
        $this->assertNull($record->request_payload);
    }

    public function test_missing_google_client_id_never_sends_a_purchase(): void
    {
        Http::fake();
        $order = Order::forceCreate(['orderId' => 'MSM1002', 'price' => 440, 'area' => 60]);
        $request = Request::create('/checkout', 'POST');
        Ga4PurchaseRecord::capture($order, Ga4PurchaseRecord::checkoutContext($request, '/checkout'));

        $this->assertFalse(app(Ga4PurchaseSender::class)->send($order->id));
        Http::assertNothingSent();
        $this->assertDatabaseHas('order_ga4_purchases', [
            'order_id' => $order->id,
            'state' => 'missing_client',
        ]);
    }

    public function test_admin_can_enable_and_disable_server_purchase_tracking(): void
    {
        $this->withoutMiddleware();

        $this->post(route('admin.ga4-server.update'), [
            'measurement_id' => 'G-TEST1234',
            'ga4_api_secret' => 'secret_test_1234',
            'ga4_enabled' => '1',
        ])->assertRedirect(route('admin.ga4-server'))
            ->assertSessionHas('ga4ServerSuccess', 'GA4 server tracking enabled and settings saved.');

        $this->assertTrue((bool) Ga4ServerSetting::findOrFail(1)->enabled);
        $this->assertNotNull(app(\App\Support\Ga4ServerCredentials::class)->resolve());

        $this->post(route('admin.ga4-server.update'), [
            'measurement_id' => 'G-TEST1234',
            'ga4_api_secret' => 'secret_test_1234',
        ])->assertRedirect(route('admin.ga4-server'))
            ->assertSessionHas('ga4ServerSuccess', 'GA4 server tracking disabled and settings saved.');

        $this->assertFalse((bool) Ga4ServerSetting::findOrFail(1)->enabled);
        $this->assertNull(app(\App\Support\Ga4ServerCredentials::class)->resolve());
    }
}
