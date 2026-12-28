<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderSmsSetting;
use App\Services\OrderTrackingLink;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as SmsRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesOrderIpTables;
use Tests\Concerns\CreatesOrderSmsSettings;
use Tests\TestCase;

class LandingPageCheckoutTest extends TestCase
{
    use CreatesOrderIpTables, CreatesOrderSmsSettings;

    private const PAID_META_VISIT = ['source' => 'facebook', 'medium' => 'paid_social', 'click' => 'test-click'];

    public function test_landing_lead_is_saved_then_converted_when_checkout_finishes(): void
    {
        $this->createCheckoutTables();
        require_once database_path('migrations/2026_12_27_000001_create_incomplete_orders_table.php');
        (new \CreateIncompleteOrdersTable())->up();
        $this->publishPage('incomplete-lead');
        $this->withCredentials();

        $lead = [
            'customer_name' => 'Lead Customer',
            'customer_phone' => '01700000000',
            'customer_address' => 'House 12',
            'delivery_area' => '60',
            'qty' => 2,
        ];

        $token = $this->postJson('/lp/incomplete-lead/incomplete-order', $lead)
            ->assertOk()->assertJsonPath('success', true)->json('data.token');
        $this->assertDatabaseHas('incomplete_orders', [
            'name' => 'Lead Customer',
            'status' => 'active',
            'estimated_total' => 820,
        ]);

        $this->postGuardedOrder('/lp/incomplete-lead/order', array_replace($lead, [
            'customer_address' => 'House 12, Road 3, Uttara',
            'incomplete_order_token' => $token,
        ]))->assertCreated();

        $this->assertDatabaseHas('incomplete_orders', [
            'status' => 'converted',
            'order_id' => 1,
            'active_key' => null,
        ]);
    }

    public function test_free_delivery_uses_the_saved_unit_price_and_zero_shipping(): void
    {
        $this->createCheckoutTables();
        (require database_path('migrations/2026_12_08_000003_create_order_meta_purchases_table.php'))->up();
        Http::fake();
        $this->publishPage('free-offer', ['delivery_mode' => 'free', 'unit_price' => 299.50]);
        $this->publishPage('free-standard-price', ['delivery_mode' => 'free']);
        $this->publishPage('regular');

        $this->getJson('/lp/free-offer/price?qty=2')
            ->assertOk()->assertJsonPath('data.unit_price', 299.50)->assertJsonPath('data.subtotal', 599);
        $this->getJson('/lp/free-standard-price/price?qty=2')
            ->assertOk()->assertJsonPath('data.unit_price', 380)->assertJsonPath('data.subtotal', 760);
        $this->getJson('/lp/regular/price?qty=2')
            ->assertOk()->assertJsonPath('data.subtotal', 760);

        $customer = [
            'customer_name' => 'Test Customer', 'customer_phone' => '01700000000',
            'customer_address' => 'House 12, Road 3, Uttara', 'qty' => 2,
        ];

        $purchase = $this->postGuardedOrder('/lp/free-offer/order', $customer + ['unit_price' => 1, 'delivery_area' => '120', 'meta_ad_visit' => self::PAID_META_VISIT])
            ->assertCreated()
            ->assertJsonPath('data.total', 599)
            ->assertJsonPath('data.delivery_charge', 0)
            ->assertJsonPath('data.quantity', 2)
            ->assertJsonPath('data.unit_price', 299.50);
        $this->assertArrayNotHasKey('purchase_event_id', $purchase->json('data'));
        $this->assertArrayNotHasKey('customer', $purchase->json('data'));
        $this->assertDatabaseHas('orders', ['qty' => 2, 'price' => 599, 'area' => 0]);
        $this->assertDatabaseHas('order_details', ['product_id' => 1, 'qty' => 2, 'price' => 299.50]);
        $this->assertDatabaseHas('order_meta_purchases', ['order_id' => 1, 'source_path' => '/lp/free-offer', 'matching_consent' => false, 'state' => 'ad_ready', 'fbp' => null]);
        $this->assertMatchesRegularExpression('/\Afb\.1\.\d{13}\.test-click\z/', \App\Models\OrderMetaPurchase::findOrFail(1)->fbc);

        $this->postGuardedOrder('/lp/free-standard-price/order', $customer)
            ->assertCreated()->assertJsonPath('data.total', 760)->assertJsonPath('data.delivery_charge', 0);
        $rejected = $this->postGuardedOrder('/lp/regular/order', $customer + ['delivery_area' => '0', 'delivery_mode' => 'free'])
            ->assertUnprocessable()->assertJsonValidationErrors('delivery_area');
        $this->assertNull($rejected->json('data.purchase_event_id'));
        $regular = $this->postGuardedOrder('/lp/regular/order', $customer + ['delivery_area' => '120', 'meta_ads_consent' => true])
            ->assertCreated()->assertJsonPath('data.total', 880)->assertJsonPath('data.delivery_charge', 120)
            ->assertJsonPath('data.unit_price', 380);
        $this->assertArrayNotHasKey('purchase_event_id', $regular->json('data'));
        $this->assertDatabaseHas('order_meta_purchases', ['order_id' => 3, 'source_path' => '/lp/regular', 'matching_consent' => false, 'state' => 'not_sent', 'client_user_agent' => null]);
        Http::assertNothingSent();
    }

    public function test_landing_checkout_requires_an_address_with_enough_distinct_parts(): void
    {
        $this->createCheckoutTables();
        $this->publishPage('address-check');
        $customer = [
            'customer_name' => 'Test Customer', 'customer_phone' => '01700000000',
            'delivery_area' => '60', 'qty' => 1,
        ];

        foreach (['শুধু ঢাকা', 'ঢাকা ঢাকা ঢাকা', '12 34 56'] as $address) {
            $this->postGuardedOrder('/lp/address-check/order', $customer + ['customer_address' => $address])
                ->assertUnprocessable()->assertJsonValidationErrors('customer_address');
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_details', 0);
        $this->assertDatabaseCount('order_ip_logs', 0);
        $this->assertDatabaseHas('products', ['id' => 1, 'qty' => 10]);

        $address = 'গ্রাম-শ্রীপুর,থানা-কাপাসিয়া,গাজীপুর';
        $this->postGuardedOrder('/lp/address-check/order', $customer + ['customer_address' => $address])->assertCreated();
        $this->assertDatabaseHas('orders', ['address' => $address]);
        $this->assertDatabaseHas('order_ip_logs', ['order_id' => 1, 'ip' => '127.0.0.1', 'source' => 'landing_page']);
    }

    public function test_landing_orders_keep_the_same_browser_id_after_an_ip_change(): void
    {
        $this->createCheckoutTables();
        $this->publishPage('device-history');
        $customer = [
            'customer_name' => 'Test Customer', 'customer_phone' => '01700000000',
            'customer_address' => 'House 12, Road 3, Uttara', 'delivery_area' => '60', 'qty' => 1,
        ];
        $first = $this->checkoutProof('landing_order');
        $this->postJson('/lp/device-history/order', $customer + $first)->assertCreated();

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10']);
        $second = $this->checkoutProof('landing_order', $first['checkout_device']);
        $this->postJson('/lp/device-history/order', array_replace($customer, ['qty' => 2]) + $second)->assertCreated();

        $id = \App\Support\CheckoutGuard::device($first['checkout_device']);
        $this->assertDatabaseHas('order_device_logs', ['order_id' => 1, 'device_id' => $id]);
        $this->assertDatabaseHas('order_device_logs', ['order_id' => 2, 'device_id' => $id]);
        $this->assertDatabaseHas('order_ip_logs', ['order_id' => 1, 'ip' => '127.0.0.1']);
        $this->assertDatabaseHas('order_ip_logs', ['order_id' => 2, 'ip' => '198.51.100.10']);
    }

    public function test_landing_checkout_replays_the_receipt_without_creating_a_duplicate_order(): void
    {
        $this->createCheckoutTables();
        $this->enableConfirmationSms();
        $this->fakeSmsProvider(202);
        $this->publishPage('retry-order');
        $browser = Str::random(40);
        $cookie = config('session.cookie');
        $customer = [
            'customer_name' => 'Test Customer', 'customer_phone' => '01700000000',
            'customer_address' => 'House 12, Road 3, Uttara', 'delivery_area' => '60', 'qty' => 1,
        ];
        $url = '/lp/retry-order/order';

        $this->withCredentials();
        $receipt = $this->withCookie($cookie, $browser)->postGuardedOrder($url, $customer)
            ->assertCreated()->json('data');
        $this->withCookie($cookie, $browser)->postGuardedOrder($url, array_replace($customer, ['delivery_area' => 60, 'qty' => '1']))
            ->assertOk()->assertJsonPath('data', $receipt);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_details', 1);
        $this->assertDatabaseCount('order_ip_logs', 1);
        $this->assertConfirmationSms($receipt['order_id'], '440');
        Http::assertSentCount(1);

        // An actual change in quantity and requests from independent sessions are separate orders.
        $this->withCookie($cookie, $browser)->postGuardedOrder($url, array_replace($customer, ['qty' => 2]))->assertCreated();
        $this->withCookie($cookie, Str::random(40))->postGuardedOrder($url, $customer)->assertCreated();
        $this->assertDatabaseCount('orders', 3);
        $this->assertDatabaseCount('order_details', 3);
        Http::assertSentCount(3);
    }

    public function test_landing_order_stays_saved_when_sms_fails_and_does_not_send_when_disabled(): void
    {
        $this->createCheckoutTables();
        $this->enableConfirmationSms();
        $this->fakeSmsProvider(1007);
        $this->publishPage('sms-check');
        $customer = [
            'customer_name' => 'Test Customer', 'customer_phone' => '01700000000',
            'customer_address' => 'House 12, Road 3, Uttara', 'delivery_area' => '60', 'qty' => 1,
        ];

        $this->postGuardedOrder('/lp/sms-check/order', array_replace($customer, ['customer_address' => 'Dhaka']))
            ->assertUnprocessable();
        Http::assertNothingSent();

        $this->postGuardedOrder('/lp/sms-check/order', $customer)->assertCreated();
        $this->assertDatabaseCount('orders', 1);
        Http::assertSentCount(1);

        OrderSmsSetting::query()->update(['enabled' => false]);
        $this->postGuardedOrder('/lp/sms-check/order', array_replace($customer, ['qty' => 2]))->assertCreated();
        $this->assertDatabaseCount('orders', 2);
        Http::assertSentCount(1);
    }

    /** @dataProvider otpModes */
    public function test_storefront_checkout_consumes_the_cart_once_per_order(bool $otpEnabled): void
    {
        $this->createCheckoutTables();
        (require database_path('migrations/2026_12_08_000003_create_order_meta_purchases_table.php'))->up();
        $this->enableConfirmationSms($otpEnabled);
        $this->fakeSmsProvider(202);
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->string('cart_token');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('qty');
            $table->string('color')->nullable();
            $table->string('size')->nullable();
        });
        $token = str_repeat('a', 64);
        $cart = ['cart_token' => $token, 'product_id' => 1, 'qty' => 1];
        DB::table('carts')->insert($cart);
        $this->withHeader('X-Cart-Token', $token);
        $customer = [
            'customer_name' => 'Test Customer', 'customer_phone' => '01700000000',
            'customer_address' => 'House 12, Road 3, Uttara', 'delivery_area' => '60',
            'payment_type' => 'cod', 'order_type' => 'Website', 'meta_ads_consent' => true, 'meta_ad_visit' => self::PAID_META_VISIT,
        ];

        $verifyPhone = function () use ($token, $customer) {
            DB::table('phone_otps')->insert([
                'cart_token' => $token, 'phone' => $customer['customer_phone'],
                'expires_at' => now()->addMinutes(5), 'verified_at' => now(),
            ]);
        };
        if ($otpEnabled) {
            Schema::create('phone_otps', function (Blueprint $table) {
                $table->id();
                $table->string('cart_token');
                $table->string('phone');
                $table->timestamp('expires_at');
                $table->timestamp('verified_at');
            });
            $this->postGuardedOrder('/api/confirm-order', $customer)->assertUnprocessable();
            Http::assertNothingSent();
            $verifyPhone();
        }

        $response = $this->postGuardedOrder('/api/confirm-order', $customer + ['ip' => '198.51.100.123'])->assertCreated();
        $this->assertArrayNotHasKey('ip', $response->json('data'));
        $this->assertArrayNotHasKey('purchase_event_id', $response->json('data'));
        $this->assertDatabaseHas('order_meta_purchases', ['order_id' => 1, 'source_path' => '/checkout', 'matching_consent' => true, 'state' => 'ad_ready']);
        $this->postGuardedOrder('/api/confirm-order', $customer)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_details', 1);
        $this->assertDatabaseCount('carts', 0);
        $this->getJson(route('storefront.cart.count'))->assertOk()->assertJsonPath('data', 0);
        $this->assertDatabaseHas('order_ip_logs', ['order_id' => 1, 'ip' => '127.0.0.1', 'source' => 'storefront']);
        $this->assertDatabaseHas('order_device_logs', ['order_id' => 1]);
        $this->assertConfirmationSms(DB::table('orders')->where('id', 1)->value('orderId'), '440');
        Http::assertSentCount(1);

        DB::table('carts')->insert($cart);
        if ($otpEnabled) {
            $this->assertDatabaseCount('phone_otps', 0);
            $verifyPhone();
        }
        $this->postGuardedOrder('/api/confirm-order', array_replace($customer, ['meta_ads_consent' => false]))->assertCreated();
        $this->assertDatabaseCount('orders', 2);
        $this->assertDatabaseHas('order_meta_purchases', ['order_id' => 2, 'source_path' => '/checkout', 'matching_consent' => false, 'state' => 'ad_no_consent', 'client_user_agent' => null]);
        Http::assertSentCount(2);
    }

    public static function otpModes(): array
    {
        return ['OTP off' => [false], 'OTP on' => [true]];
    }

    private function fakeSmsProvider(int $responseCode): void
    {
        // A catch-all fake ensures tests never contact a real recipient or provider.
        Http::fake(function () use ($responseCode) {
            $this->assertSame(0, DB::transactionLevel());

            return Http::response(['response_code' => $responseCode]);
        });
    }

    private function assertConfirmationSms(string $orderId, string $amount): void
    {
        $order = Order::query()->where('orderId', $orderId)->firstOrFail();
        Http::assertSent(function (SmsRequest $request) use ($order, $orderId, $amount) {
            $prefix = "Masemart: আপনার অর্ডার {$orderId} গ্রহণ করা হয়েছে।\nCOD: {$amount} Tk\nTrack: https://masemart.example/";
            $message = $request['message'];
            if (! str_starts_with($message, $prefix)) {
                return false;
            }

            $link = parse_url('https://masemart.example/' . substr($message, strlen($prefix)));
            parse_str($link['query'] ?? '', $params);

            return $request->url() === 'https://bulksmsbd.net/api/smsapi'
                && $request['api_key'] === 'fake-test-sms-key'
                && $request['senderid'] === 'Test Sender'
                && $request['number'] === '8801700000000'
                && ($link['path'] ?? '') === '/order/track/sms/' . $order->getKey()
                && array_keys($params) === ['expires', 'token']
                && app(OrderTrackingLink::class)->isValid($order, $params['expires'], $params['token']);
        });
    }

    private function publishPage(string $slug, ?array $checkout = null): void
    {
        DB::table('landing_pages')->insert([
            'slug' => $slug, 'product_id' => 1, 'status' => 'published', 'published_at' => now()->subMinute(),
            'sections' => $checkout === null ? null : json_encode(['checkout' => $checkout]),
        ]);
    }

    private function createCheckoutTables(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('image')->nullable();
            $table->decimal('reguler_price')->nullable();
            $table->decimal('regular_price');
            $table->decimal('discount_price');
            $table->integer('status');
            $table->integer('qty');
        });
        DB::table('products')->insert(['id' => 1, 'name' => 'Roller', 'regular_price' => 550, 'discount_price' => 380, 'status' => 1, 'qty' => 10]);
        foreach (['product_colors', 'product_sizes', 'product_images'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id');
            });
        }
        Schema::create('landing_pages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('slug');
            $table->string('status');
            $table->timestamp('published_at');
            $table->json('sections')->nullable();
        });
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active');
            $table->timestamp('limit_updated_at')->nullable();
        });
        DB::table('admins')->insert(['name' => 'admin', 'is_active' => true]);
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            foreach (['orderId', 'name', 'phone', 'address', 'payment_type', 'order_type', 'customer_type'] as $field) {
                $table->string($field);
            }
            $table->integer('qty');
            $table->integer('area');
            $table->decimal('price');
            $table->boolean('is_dropshipping');
            $table->unsignedBigInteger('employee_id');
            $table->timestamps();
        });
        Schema::create('order_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('order_id');
            $table->integer('qty');
            $table->decimal('price');
            $table->string('color')->nullable();
            $table->string('size')->nullable();
            $table->timestamps();
        });
        $this->createOrderIpTables();
    }
}
