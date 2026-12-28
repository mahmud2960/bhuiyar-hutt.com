<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\OrderTrackingLink;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderTrackingTest extends TestCase
{
    private const TRACK = '/order/track/form';
    private const COURIER = 'https://portal.packzy.com/api/v1';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutExceptionHandling();

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('orderId');
            $table->string('name');
            $table->string('phone');
            $table->string('address')->nullable();
            $table->string('order_status');
            $table->string('courier_name')->nullable();
            $table->string('consignmentId')->nullable();
            $table->boolean('is_deleted')->default(false);
            $table->timestamps();
        });
        config(['services.steadfast.api_key' => 'test-courier-key', 'services.steadfast.secret_key' => 'test-courier-secret']);
    }

    public function test_public_tracking_url_serves_the_storefront(): void
    {
        $response = $this->get('/order/track?order=MSM0045')
            ->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Referrer-Policy', 'no-referrer');

        $this->assertSame(realpath(public_path('storefront/index.html')), $response->baseResponse->getFile()->getRealPath());
        $response->assertSessionMissing('order_tracking.search');
    }

    public function test_sms_link_shows_only_its_orders_name_phone_and_courier_details(): void
    {
        $this->fakeCourier();
        $this->makeOrder('MSM0045', '01700000001', ['courier_name' => 'Steadfast', 'consignmentId' => '1234']);
        $this->makeOrder('MSM0046', '01700000001', ['name' => 'Different Buyer']);
        $order = Order::query()->findOrFail(1);
        $link = app(OrderTrackingLink::class)->pathFor($order);

        $this->assertStringNotContainsString($order->phone, $link);
        $this->assertStringNotContainsString(rawurlencode($order->name), $link);
        $this->get($link)->assertRedirect('/order/track')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSessionHas('order_tracking.sms_access.id', 1);
        Http::assertNothingSent();

        $this->get('/order/track')->assertOk();
        $page = $this->get(self::TRACK)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $page->assertSeeText('MSM0045')->assertSeeText('Test Buyer')->assertSeeText('01700000001')
            ->assertSeeText('TRACK1234')->assertSeeText('Parcel received at hub')
            ->assertDontSee('MSM0046')->assertDontSee('Different Buyer')->assertDontSee('Private Test Address')
            ->assertDontSee('tracking-phone');
        Http::assertSentCount(2);

        $this->post(self::TRACK . '/reset')->assertRedirect(self::TRACK)->assertSessionMissing('order_tracking.sms_access');
        $this->get(self::TRACK)->assertSee('tracking-phone')->assertDontSee('Test Buyer')->assertDontSee('01700000001');
    }

    public function test_invalid_or_expired_sms_links_do_not_expose_private_details(): void
    {
        $this->fakeCourier();
        $this->makeOrder('MSM0045', '01700000001');
        $this->makeOrder('MSM0046', '01700000001', ['name' => 'Different Buyer']);
        $links = app(OrderTrackingLink::class);
        $link = $links->pathFor(Order::query()->findOrFail(1));

        foreach ([str_replace('/sms/1?', '/sms/2?', $link), $link . 'a', preg_replace('/expires=\d+/', 'expires=9999999999', $link), '/order/track/sms/1', '/order/track/sms/1?token[]=invalid'] as $invalid) {
            $this->get($invalid)->assertRedirect('/order/track')->assertSessionMissing('order_tracking.sms_access');
            $this->get(self::TRACK)->assertDontSee('01700000001')->assertDontSee('Test Buyer')->assertDontSee('Different Buyer');
        }

        $this->get($link)->assertSessionHas('order_tracking.sms_access');
        $this->travel(16)->minutes();
        $this->get(self::TRACK)->assertSee('tracking-phone')->assertDontSee('Test Buyer')->assertSessionMissing('order_tracking.sms_access');
        $this->get($link)->assertSessionHas('order_tracking.sms_access');
        $this->travel(31)->days();
        $this->get($link)->assertSessionMissing('order_tracking.sms_access');
        $this->get(self::TRACK)->assertDontSee('01700000001');
        Http::assertNothingSent();
    }

    public function test_changing_the_order_phone_or_deleting_it_revokes_sms_tracking_access(): void
    {
        $this->makeOrder('MSM0045', '01700000001');
        $links = app(OrderTrackingLink::class);
        $link = $links->pathFor(Order::query()->findOrFail(1));
        $this->get($link)->assertSessionHas('order_tracking.sms_access');

        DB::table('orders')->where('id', 1)->update(['phone' => '01700000002']);
        $this->get(self::TRACK)->assertDontSee('01700000002')->assertSessionMissing('order_tracking.sms_access');
        $this->get($link)->assertSessionMissing('order_tracking.sms_access');

        $newLink = $links->pathFor(Order::query()->findOrFail(1));
        $this->get($newLink)->assertSessionHas('order_tracking.sms_access');
        DB::table('orders')->where('id', 1)->update(['is_deleted' => true]);
        $this->get(self::TRACK)->assertDontSee('01700000002')->assertSessionMissing('order_tracking.sms_access');
        $this->get($newLink)->assertSessionMissing('order_tracking.sms_access');
    }

    public function test_phone_and_invoice_match_shows_order_and_courier_without_sms(): void
    {
        $this->fakeCourier();
        $this->makeOrder('MSM0045', '8801700000001', [
            'order_status' => 'complete', 'courier_name' => 'Steadfast', 'consignmentId' => '1234',
        ]);
        $this->makeOrder('MSM0046', '01700000001');
        $this->makeOrder('MSM00045', '01700000002');

        $this->get(self::TRACK . '?order=MSM0045')
            ->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Referrer-Policy', 'no-referrer')->assertSee('value="MSM0045"', false)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'self'; base-uri 'none'")
            ->assertSee('<html lang="en">', false)->assertSeeText('Track Your Order')->assertSeeText('Find Order')
            ->assertSee('action="/order/track/form"', false)
            ->assertDontSee('<header', false)->assertDontSee('1234')->assertDontSee('Private Test Address')->assertDontSee('OTP')->assertDontSee('flasher-js');
        Http::assertNothingSent();
        $this->post(self::TRACK, ['phone' => '+৮৮০১৭০০০০০০০১', 'invoice' => '45'])->assertRedirect(self::TRACK);
        $this->get(self::TRACK)->assertOk()->assertSee('MSM0045')->assertSee('1234')->assertSee('TRACK1234')
            ->assertSee('Order processed')->assertSee('Pending with courier')
            ->assertSee('Parcel received at hub')->assertDontSee('Private courier note')
            ->assertDontSee('MSM0046')->assertDontSee('MSM00045')->assertDontSee('Private Test Address')
            ->assertDontSee('Test Buyer')->assertDontSee('8801700000001')->assertDontSee('test-courier-secret');
        Http::assertSentCount(2);
        $this->get(self::TRACK)->assertSee('Parcel received at hub');
        Http::assertSentCount(2);
    }

    public function test_phone_and_exact_name_exclude_other_customers_and_deleted_orders(): void
    {
        $this->fakeCourier();
        $this->makeOrder('MSM0045', '01700000001', ['name' => 'Test Buyer']);
        $this->makeOrder('MSM0046', '01700000001', ['name' => 'Test Buyer', 'courier_name' => 'Pathao', 'consignmentId' => '2345']);
        $this->makeOrder('MSM0047', '01700000002', ['name' => 'Test Buyer']);
        $this->makeOrder('MSM0048', '01700000001', ['name' => 'Test Buyer', 'is_deleted' => true]);
        $this->makeOrder('MSM0049', '01700000001', ['name' => 'Another Test Buyer']);

        $this->post(self::TRACK, ['phone' => '01700000001', 'name' => 'test buyer'])->assertRedirect(self::TRACK);
        $this->get(self::TRACK)->assertSee('MSM0045')->assertSee('MSM0046')
            ->assertDontSee('MSM0047')->assertDontSee('MSM0048')->assertDontSee('MSM0049');
        Http::assertNothingSent();

        $this->travel(11)->minutes();
        $this->get(self::TRACK)->assertDontSee('MSM0045')->assertSee('tracking-phone');
    }

    public function test_phone_only_search_shows_a_masked_status_without_courier_details(): void
    {
        $this->fakeCourier();
        $this->makeOrder('MSM0045', '+8801700000001', [
            'order_status' => 'complete', 'courier_name' => 'Steadfast', 'consignmentId' => '1234',
        ]);
        $this->makeOrder('MSM0046', '01700000002');

        $this->post(self::TRACK, ['phone' => '01700000001'])->assertRedirect(self::TRACK);
        $this->get(self::TRACK)->assertOk()->assertSee('••••45')->assertSee('Order processed')
            ->assertSee('Find full details')->assertDontSee('MSM0045')->assertDontSee('••••46')
            ->assertDontSee('1234')->assertDontSee('01700000001')->assertDontSee('Private Test Address');
        Http::assertNothingSent();
    }

    public function test_exact_name_only_search_shows_masked_status_and_excludes_other_names(): void
    {
        $this->fakeCourier();
        $this->makeOrder('MSM0045', '01700000001', ['name' => 'টেস্ট ক্রেতা', 'order_status' => 'delivered']);
        $this->makeOrder('MSM0046', '01700000002', ['name' => 'অন্য টেস্ট ক্রেতা']);
        $this->makeOrder('MSM0047', '01700000002', ['name' => 'টেস্ট ক্রেতা', 'is_deleted' => true]);

        $this->post(self::TRACK, ['name' => 'টেস্ট ক্রেতা'])->assertRedirect(self::TRACK);
        $this->get(self::TRACK)->assertOk()->assertSee('••••45')->assertSee('Delivered')
            ->assertDontSee('MSM0045')->assertDontSee('••••46')->assertDontSee('••••47')->assertDontSee('টেস্ট ক্রেতা');
        Http::assertNothingSent();
    }

    public function test_missing_or_invalid_search_inputs_and_mismatches_reveal_nothing(): void
    {
        $this->fakeCourier();
        $this->makeOrder('MSM0045', '01700000001');
        foreach ([[], ['invoice' => 'MSM0045'], ['phone' => '017', 'name' => 'Test Buyer']] as $fields) {
            $this->post(self::TRACK, $fields)
                ->assertSessionHas('tracking_notice', 'Enter a valid mobile number or the full name used to place the order.')
                ->assertSessionMissing('order_tracking.search');
        }
        $this->post(self::TRACK, ['phone' => '01700000002', 'invoice' => 'MSM0045'])->assertRedirect(self::TRACK);
        $this->get(self::TRACK)->assertSee('No matching orders found')->assertDontSee('MSM0045');

        $this->post(self::TRACK, ['phone' => '01700000001', 'invoice' => 'MSM0045', 'name' => 'Wrong Name']);
        $this->get(self::TRACK)->assertSee('No matching orders found')->assertDontSee('MSM0045');
        Http::assertNothingSent();
    }

    public function test_courier_failure_preserves_local_status_and_reset_clears_results(): void
    {
        $this->fakeCourier(false);
        $this->makeOrder('MSM0045', '01700000001', ['courier_name' => 'Steadfast', 'consignmentId' => '1234']);
        $this->post(self::TRACK, ['phone' => '01700000001', 'invoice' => 'MSM0045']);
        $this->get(self::TRACK)->assertOk()->assertSee('MSM0045')->assertSee('Order received')
            ->assertSee('Courier updates are temporarily unavailable')->assertDontSee('test-courier-key');
        $this->post(self::TRACK . '/reset')->assertRedirect(self::TRACK);
        $this->get(self::TRACK)->assertDontSee('MSM0045')->assertSee('tracking-phone');
    }

    public function test_searches_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 12; $attempt++) {
            $this->post(self::TRACK, ['phone' => '01700000001', 'name' => 'Test Buyer'])->assertRedirect(self::TRACK);
        }
        $this->expectException(\Illuminate\Http\Exceptions\ThrottleRequestsException::class);
        $this->post(self::TRACK, ['phone' => '01700000001', 'name' => 'Test Buyer']);
    }

    private function makeOrder(string $invoice, string $phone, array $attributes = []): void
    {
        DB::table('orders')->insert(array_merge([
            'orderId' => $invoice, 'phone' => $phone, 'name' => 'Test Buyer', 'address' => 'Private Test Address',
            'order_status' => 'pending', 'created_at' => now(),
        ], $attributes));
    }

    private function fakeCourier(bool $available = true): void
    {
        Http::fake(function (Request $request) use ($available) {
            $this->assertTrue($request->hasHeader('Api-Key', 'test-courier-key'));
            $this->assertTrue($request->hasHeader('Secret-Key', 'test-courier-secret'));
            if ($request->url() === self::COURIER . '/status_by_cid/1234') {
                return $available ? Http::response(['status' => 200, 'delivery_status' => 'pending']) : Http::response([], 503);
            }
            $this->assertSame(self::COURIER . '/trackings_by_invoice/MSM0045', $request->url());

            return $available ? Http::response(['tracking_code' => 'TRACK1234', 'tracking' => [
                ['text' => '<b>Parcel received at hub</b>', 'created_at' => '2026-12-04 14:32:00'],
                ['text' => 'Private courier note', 'is_internal' => true],
            ]]) : Http::response([], 503);
        });
    }
}
