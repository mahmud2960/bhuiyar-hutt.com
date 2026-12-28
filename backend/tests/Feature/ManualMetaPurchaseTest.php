<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderMetaPurchase;
use App\Services\MetaPurchaseSender;
use App\Support\MetaPurchaseRecord;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ManualMetaPurchaseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.key' => 'base64:' . base64_encode(str_repeat('m', 32)), 'app.url' => 'https://masemart.test',
            'services.meta_capi' => ['dataset_id' => '1234567', 'graph_version' => 'v99.0', 'access_token' => 'test-only', 'test_event_code' => 'TEST123'],
        ]);
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            foreach (['orderId', 'phone', 'order_status', 'payment_type'] as $field) {
                $table->string($field);
            }
            $table->decimal('price', 10, 2);
            $table->boolean('is_deleted')->default(false);
            $table->timestamps();
        });
        Schema::create('order_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
            $table->integer('qty');
            $table->decimal('price', 10, 2);
        });
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
        });
        DB::table('admins')->insert([['id' => 1, 'name' => 'admin'], ['id' => 2, 'name' => 'staff']]);
        (require database_path('migrations/2026_12_08_000003_create_order_meta_purchases_table.php'))->up();
    }

    public function test_only_an_admin_can_send_a_pending_order_once_using_its_saved_placement_time(): void
    {
        $this->travelTo(now());
        Http::fake(['*' => Http::response(['events_received' => 1, 'fbtrace_id' => 'trace-test'], 200)]);
        $order = $this->order();
        $this->postJson('/orders/1/meta-purchase')->assertUnauthorized();
        $this->withSession(['id' => 2])->postJson('/orders/1/meta-purchase')->assertForbidden();
        $this->withoutExceptionHandling()->withSession(['id' => 1, 'name' => 'admin'])->from('/all-orders');
        $time = $order->created_at->timestamp;
        $this->travel(1)->minutes();
        Http::assertNothingSent();

        $this->post('/orders/1/meta-purchase')->assertSessionHas('orderMetaFeedback.success', true);
        $this->post('/orders/1/meta-purchase')->assertSessionHas('orderMetaFeedback.success', true);
        Http::assertSentCount(1);
        $this->assertSame('pending', $order->fresh()->order_status);
        [$request] = Http::recorded()->first();
        $event = $request->data()['data'][0];
        $this->assertSame('https://graph.facebook.com/v99.0/1234567/events', $request->url());
        $this->assertTrue($request->hasHeader('Authorization', 'Bearer test-only'));
        $this->assertSame('TEST123', $request->data()['test_event_code']);
        $this->assertSame('Purchase', $event['event_name']);
        $this->assertSame($time, $event['event_time']);
        $this->assertSame('https://masemart.test/lp/test-offer', $event['event_source_url']);
        $this->assertSame([hash('sha256', '8801700000000')], $event['user_data']['ph']);
        $this->assertSame('fb.1.1796000000000.123456', $event['user_data']['fbp']);
        $this->assertSame('fb.1.1796000000000.click_id', $event['user_data']['fbc']);
        $this->assertSame('Test Browser/1.0', $event['user_data']['client_user_agent']);
        $this->assertSame('BDT', $event['custom_data']['currency']);
        $this->assertSame('MSM0001', $event['custom_data']['order_id']);
        $this->assertEquals(440, $event['custom_data']['value']);
        $this->assertSame('77', $event['custom_data']['contents'][0]['id']);
        $this->assertSame(2, $event['custom_data']['contents'][0]['quantity']);
        $record = OrderMetaPurchase::findOrFail(1);
        $this->assertSame($record->event_id, $event['event_id']);
        $this->assertSame('sent', $record->state);
        $this->assertSame(now()->timestamp, $record->sent_at);
        $this->assertSame('trace-test', $record->api_response['fbtrace_id']);
        $this->assertNull($record->request_payload);
        $this->assertNull($record->fbp);
        $this->assertNull($record->client_user_agent);
    }

    public function test_paid_landing_order_can_be_sent_manually_without_customer_matching(): void
    {
        Http::fake(['*' => Http::response(['events_received' => 1])]);
        $order = $this->order(null);
        $record = OrderMetaPurchase::findOrFail($order->id);
        $this->assertFalse($record->matching_consent);
        $this->assertNull($record->fbp);
        $this->assertSame(['Not Sent', null, true], MetaPurchaseSender::state($order, $record));
        Http::assertNothingSent();

        $this->withSession(['id' => 1, 'name' => 'admin'])->from('/all-orders');
        $this->post('/orders/1/meta-purchase')->assertSessionHas('orderMetaFeedback.success', true);
        $this->post('/orders/1/meta-purchase')->assertSessionHas('orderMetaFeedback.success', true);
        Http::assertSentCount(1);
        $event = Http::recorded()->first()[0]->data()['data'][0];
        $this->assertSame([
            'fbc' => 'fb.1.1796000000000.click_id', 'client_user_agent' => 'Test Browser/1.0',
        ], $event['user_data']);
    }

    public function test_failed_attempt_reuses_the_original_payload_on_retry(): void
    {
        $this->withoutExceptionHandling();
        Http::fake(['*' => Http::sequence()->push([], 503)->push(['events_received' => 1])]);
        $order = $this->order();
        $this->withSession(['id' => 1, 'name' => 'admin'])->from('/all-orders')->post('/orders/1/meta-purchase')->assertRedirect('/all-orders')->assertSessionHas('orderMetaFeedback.success', false);
        $this->assertDatabaseHas('order_meta_purchases', ['order_id' => 1, 'state' => 'ad_failed', 'attempts' => 1]);
        $order->forceFill(['price' => 500])->save();
        $this->post('/orders/1/meta-purchase')->assertSessionHas('orderMetaFeedback.success', true);
        Http::assertSentCount(2);
        $this->assertSame(Http::recorded()[0][0]->body(), Http::recorded()[1][0]->body());
    }

    public function test_blocked_cancelled_and_nonconsenting_orders_do_not_send(): void
    {
        $this->withoutExceptionHandling();
        Http::fake();
        $this->withSession(['id' => 1, 'name' => 'admin'])->from('/all-orders');
        $order = $this->order();
        $this->post('/orders/1/meta-purchase/block', ['blocked' => '1'])->assertRedirect('/all-orders')->assertSessionHas('orderMetaFeedback.success', true);
        $this->post('/orders/1/meta-purchase')->assertSessionHas('orderMetaFeedback.success', false);
        $this->post('/orders/1/meta-purchase/block', ['blocked' => '0'])->assertSessionHas('orderMetaFeedback.success', true);
        $order->forceFill(['order_status' => 'cancel'])->save();
        $this->post('/orders/1/meta-purchase')->assertSessionHas('orderMetaFeedback.success', false);
        $this->order(false);
        $this->post('/orders/2/meta-purchase')->assertSessionHas('orderMetaFeedback.success', false);
        $this->assertNull(OrderMetaPurchase::findOrFail(2)->fbp);
        Http::assertNothingSent();
    }

    public function test_processing_reservation_blocks_a_second_click_and_stale_ambiguous_retries(): void
    {
        $this->travelTo(now());
        $order = $this->order();
        $sender = app(MetaPurchaseSender::class);
        $duringDispatch = null;
        Http::fake(function () use ($sender, $order, &$duringDispatch) {
            $duringDispatch = $sender->send($order->id, 1);
            return Http::response([], 503);
        });
        $this->assertFalse($sender->send($order->id, 1)[0]);
        $this->assertSame([false, 'Processing'], $duringDispatch);
        $this->travel(25)->hours();
        $this->assertFalse($sender->send($order->id, 1)[0]);
        Http::assertSentCount(1);
    }

    public function test_sidebar_settings_are_admin_only_encrypt_the_token_and_override_environment(): void
    {
        (require database_path('migrations/2026_12_08_000004_create_meta_capi_settings_table.php'))->up();
        Http::fake(['*' => Http::response(['events_received' => 1], 200)]);
        $settings = ['dataset_id' => '7654321', 'graph_version' => 'v98.0', 'meta_capi_access_token' => 'test-sidebar-secret'];

        $this->postJson('/admin/meta-capi', $settings)->assertUnauthorized();
        $this->withSession(['id' => 2])->postJson('/admin/meta-capi', $settings)->assertForbidden();
        $this->getJson('/admin/meta-capi')->assertForbidden();
        $this->assertDatabaseCount('meta_capi_settings', 0);

        $this->withSession(['id' => 1])->from('/admin/meta-capi')->post('/admin/meta-capi', ['graph_version' => 'bad'] + $settings)
            ->assertSessionHasErrors('graph_version');
        $this->assertNull(session()->getOldInput('meta_capi_access_token'));
        $this->post('/admin/meta-capi', $settings)->assertRedirect('/admin/meta-capi');
        $this->assertNotSame($settings['meta_capi_access_token'], DB::table('meta_capi_settings')->where('id', 1)->value('access_token'));
        $this->post('/admin/meta-capi', ['dataset_id' => '9999999', 'graph_version' => 'v98.0'])->assertSessionHasErrors('meta_capi_access_token');
        $this->post('/admin/meta-capi', ['dataset_id' => '7654321', 'graph_version' => 'v97.0'])->assertSessionHasNoErrors();
        Http::assertNothingSent();

        $this->order();
        $this->post('/orders/1/meta-purchase')->assertSessionHas('orderMetaFeedback.success', true);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === 'https://graph.facebook.com/v97.0/7654321/events'
            && $request->hasHeader('Authorization', 'Bearer test-sidebar-secret'));
    }

    public function test_organic_and_legacy_orders_cannot_send_even_with_consent_and_meta_cookies(): void
    {
        Http::fake();
        $order = $this->order(true, false);
        $record = OrderMetaPurchase::findOrFail($order->id);
        $this->assertNull($record->fbc);
        $this->assertFalse($record->matching_consent);
        $record->forceFill(['matching_consent' => true, 'client_user_agent' => 'Legacy browser', 'state' => 'failed'])->save();
        $this->assertSame(['Blocked', 'No paid Meta ad click was recorded for this order.', false], MetaPurchaseSender::state($order, $record));
        $this->withSession(['id' => 1, 'name' => 'admin'])->from('/all-orders')->post('/orders/1/meta-purchase')
            ->assertSessionHas('orderMetaFeedback.success', false);
        Http::assertNothingSent();
    }

    private function order(?bool $consent = true, bool $paid = true): Order
    {
        $order = new Order();
        $order->forceFill(['orderId' => 'MSM0001', 'phone' => '01700000000', 'order_status' => 'pending', 'payment_type' => 'cod', 'price' => 440])->save();
        DB::table('order_details')->insert(['order_id' => $order->id, 'product_id' => 77, 'qty' => 2, 'price' => 190]);
        $data = ['meta_ad_visit' => $paid ? ['source' => 'facebook', 'medium' => 'paid_social', 'click' => 'click_id'] : null];
        if ($consent !== null) {
            $data['meta_ads_consent'] = $consent;
        }
        $request = new Request([], $data, [], ['_fbp' => 'fb.1.1796000000000.123456', '_fbc' => 'fb.1.1796000000000.click_id'], [], ['REQUEST_METHOD' => 'POST', 'HTTP_USER_AGENT' => 'Test Browser/1.0']);
        MetaPurchaseRecord::capture($order, MetaPurchaseRecord::checkoutContext($request, '/lp/test-offer'));
        return $order;
    }

}
