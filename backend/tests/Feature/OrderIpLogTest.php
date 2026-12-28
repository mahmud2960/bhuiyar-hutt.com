<?php

namespace Tests\Feature;

use App\Support\CheckoutGuard;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesOrderIpTables;
use Tests\TestCase;

class OrderIpLogTest extends TestCase
{
    use CreatesOrderIpTables;

    private const MENU = '/admin/order-ip-logs';

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active');
        });
        DB::table('admins')->insert([
            ['id' => 1, 'name' => 'admin', 'is_active' => true],
            ['id' => 2, 'name' => 'staff', 'is_active' => true],
            ['id' => 3, 'name' => 'inactive', 'is_active' => false],
        ]);
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('orderId');
        });

        $this->createOrderIpTables();
    }

    public function test_only_primary_admin_can_view_and_manage_ip_logs(): void
    {
        $this->getJson(self::MENU)->assertUnauthorized();
        $this->postJson(self::MENU . '/block')->assertUnauthorized();
        $this->postJson(self::MENU . '/unblock')->assertUnauthorized();
        $this->postJson(self::MENU . '/devices/block')->assertUnauthorized();
        $this->postJson(self::MENU . '/devices/unblock')->assertUnauthorized();

        $this->withSession(['id' => 2, 'name' => 'admin']);
        $this->getJson(self::MENU)->assertForbidden();
        $this->postJson(self::MENU . '/block')->assertForbidden();
        $this->postJson(self::MENU . '/unblock')->assertForbidden();
        $this->postJson(self::MENU . '/devices/block')->assertForbidden();
        $this->postJson(self::MENU . '/devices/unblock')->assertForbidden();
    }

    private function createAdminViewTables(): void
    {
        // The shared admin layout also loads the existing global view data.
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->boolean('status');
            $table->integer('priority');
        });
        foreach (['add_pages', 'privacy_policies', 'terms_conditions', 'refund_policies', 'payment_policies', 'abouts', 'google_facebook_codes', 'general_settings'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->boolean('status')->default(true);
            });
        }
    }

    public function test_admin_can_find_block_and_unblock_a_logged_ip(): void
    {
        $this->createAdminViewTables();
        DB::table('orders')->insert([['id' => 1, 'orderId' => 'MSM00001'], ['id' => 2, 'orderId' => 'MSM00002']]);
        DB::table('order_ip_logs')->insert([
            ['order_id' => 1, 'ip' => '2001:db8::20', 'source' => 'storefront', 'created_at' => now()],
            ['order_id' => 2, 'ip' => '198.51.100.42', 'source' => 'landing_page', 'created_at' => now()],
        ]);

        $this->withSession(['id' => 1, 'name' => 'admin']);
        $this->get(self::MENU . '?ip=2001:0db8:0000::20')->assertOk()
            ->assertSee('backend/assets/css/admin-glass.css')
            ->assertSeeInOrder(['class="sidebar-wrapper">', 'class="sidebar-header">', '<nav class="sidebar-scroll" id="admin-navigation" aria-label="Admin navigation" tabindex="0">', 'class="metismenu" id="menu">'], false)
            ->assertSee('Order IP Logs')->assertSee('MSM00001')->assertDontSee('MSM00002');
        $this->get(self::MENU . '?q=198.51.100.42')->assertOk()->assertSee('MSM00002')->assertDontSee('MSM00001');
        $this->postJson(self::MENU . '/block', ['ip' => 'not-an-ip'])->assertUnprocessable();
        $this->post(self::MENU . '/block', ['ip' => '2001:0db8:0::20'])->assertRedirect();
        $this->post(self::MENU . '/block', ['ip' => '2001:db8::20'])->assertRedirect();
        $this->get(self::MENU . '?tab=blocked')->assertOk()->assertSee('2001:db8::20')->assertSee('Unblock');
        $this->assertDatabaseCount('blocked_order_ips', 1);
        $this->assertDatabaseHas('blocked_order_ips', ['ip' => '2001:db8::20', 'blocked_by' => 1]);
        $this->withServerVariables(['REMOTE_ADDR' => '2001:0db8::20']);
        $this->postJson('/api/confirm-order', [])->assertForbidden();
        $this->post(self::MENU . '/unblock', ['ip' => '2001:db8::20'])->assertRedirect();
        $this->postGuardedOrder('/api/confirm-order', [])->assertUnprocessable()->assertJsonValidationErrors('customer_address');
        $this->assertDatabaseCount('blocked_order_ips', 0);
        $this->assertDatabaseCount('order_ip_logs', 2);
    }

    public function test_admin_can_search_order_logs_by_exact_order_id(): void
    {
        $this->createAdminViewTables();
        DB::table('orders')->insert([['id' => 1, 'orderId' => 'MSM00001'], ['id' => 2, 'orderId' => 'MSM000010']]);
        DB::table('order_ip_logs')->insert([
            ['order_id' => 1, 'ip' => '192.0.2.31', 'source' => 'storefront', 'created_at' => now()],
            ['order_id' => 2, 'ip' => '192.0.2.32', 'source' => 'landing_page', 'created_at' => now()],
        ]);
        $this->withSession(['id' => 1, 'name' => 'admin']);

        $this->get(self::MENU . '?q=%20msm00001%20')->assertOk()->assertSee('Search IP or Order ID')
            ->assertSee('MSM00001')->assertSee('192.0.2.31')->assertDontSee('MSM000010')->assertDontSee('192.0.2.32');
        $this->get(self::MENU . '?q=MSM9999')->assertOk()->assertSee('No order IP logs found.');
        $this->get(self::MENU . '?tab=blocked&q=MSM00001')->assertOk()->assertSee('Enter a valid IPv4 or IPv6 address.');
    }

    public function test_ip_log_marks_repeated_and_cross_network_orders_even_after_filtering(): void
    {
        $this->createAdminViewTables();
        $firstBrowser = str_repeat('a', 32);
        $secondBrowser = str_repeat('b', 32);
        $otherBrowser = str_repeat('c', 32);
        $sharedIp = '192.0.2.31';
        $otherIp = '2001:db8::20';

        foreach ([
            1 => [$sharedIp, $firstBrowser],
            2 => [$sharedIp, $secondBrowser],
            3 => [$otherIp, $firstBrowser],
            4 => [$sharedIp, null],
            5 => [$otherIp, $firstBrowser],
            6 => ['198.51.100.42', $otherBrowser],
            7 => ['198.51.100.43', null],
        ] as $order => [$ip, $browser]) {
            DB::table('orders')->insert(['id' => $order, 'orderId' => sprintf('MSM%05d', $order)]);
            DB::table('order_ip_logs')->insert(['order_id' => $order, 'ip' => $ip, 'source' => 'storefront', 'created_at' => now()]);
            if ($browser !== null) {
                DB::table('order_device_logs')->insert(['order_id' => $order, 'device_id' => $browser]);
            }
        }

        $this->withSession(['id' => 1, 'name' => 'admin']);
        $this->get(self::MENU . '?q=MSM00001')->assertOk()
            ->assertSee('Connection patterns')->assertSee('Same IP: 3 orders')->assertSee('Same IP: 2 different browsers')
            ->assertSee('Same browser: 3 orders')->assertSee('Same browser: 2 different IPs')
            ->assertSee('device=' . $firstBrowser)->assertSee('…aaaaaaaa')->assertDontSee('MSM00002');

        $this->get(self::MENU . '?q=' . $sharedIp)->assertOk()->assertSee('…aaaaaaaa')->assertSee('…bbbbbbbb')
            ->assertSee('No Browser ID logged')->assertDontSee('Same IP: 3 different browsers')->assertDontSee('MSM00003');

        $this->get(self::MENU . '?tab=devices&device=' . $firstBrowser)->assertOk()->assertSee($sharedIp)->assertSee($otherIp)
            ->assertSee('Same browser: 2 different IPs')->assertDontSee('MSM00002');

        $this->get(self::MENU . '?q=MSM00006')->assertOk()->assertSee('Browser history')
            ->assertDontSee('Same IP:')->assertDontSee('Same browser:');
        $this->get(self::MENU . '?q=MSM00007')->assertOk()->assertSee('No Browser ID logged')
            ->assertDontSee('Same IP:')->assertDontSee('Same browser:');
        $this->assertDatabaseCount('blocked_order_ips', 0);
        $this->assertDatabaseCount('blocked_order_devices', 0);
    }

    public function test_device_logs_show_recent_order_ids_per_browser_and_link_to_full_history(): void
    {
        $this->createAdminViewTables();
        $first = str_repeat('a', 32);
        $second = str_repeat('b', 32);

        foreach (range(1, 6) as $id) {
            DB::table('orders')->insert(['id' => $id, 'orderId' => sprintf('MSM%05d', $id)]);
            DB::table('order_device_logs')->insert(['order_id' => $id, 'device_id' => $id <= 4 ? $first : $second]);
        }

        $this->withSession(['id' => 1, 'name' => 'admin']);
        $response = $this->get(self::MENU . '?tab=devices')->assertOk()->assertSee('Order IDs')
            ->assertSeeInOrder(['MSM00004', 'MSM00003', 'MSM00002', 'View all orders', 'MSM00006', 'MSM00005'])
            ->assertDontSee('MSM00001');
        $response->assertSee(route('admin.order-ip-logs', ['tab' => 'devices', 'device' => $first, 'q' => 'MSM00004']));

        $this->get(self::MENU . '?tab=devices&device=' . $first)->assertOk()
            ->assertSee('MSM00001')->assertDontSee('MSM00005');
    }

    public function test_admin_can_view_browser_ip_history_and_block_the_browser_independently_of_ip(): void
    {
        $this->createAdminViewTables();
        $checkout = $this->checkoutProof('storefront_order');
        $id = CheckoutGuard::device($checkout['checkout_device']);
        DB::table('orders')->insert([['id' => 1, 'orderId' => 'MSM00001'], ['id' => 2, 'orderId' => 'MSM00002'], ['id' => 3, 'orderId' => 'MSM00003']]);
        DB::table('order_device_logs')->insert([['order_id' => 1, 'device_id' => $id], ['order_id' => 2, 'device_id' => $id]]);
        DB::table('order_ip_logs')->insert([
            ['order_id' => 1, 'ip' => '2001:db8::20', 'source' => 'storefront', 'created_at' => now()],
            ['order_id' => 2, 'ip' => '198.51.100.42', 'source' => 'landing_page', 'created_at' => now()],
            ['order_id' => 3, 'ip' => '203.0.113.25', 'source' => 'storefront', 'created_at' => now()],
        ]);

        $this->withSession(['id' => 1, 'name' => 'admin']);
        $this->get(self::MENU)->assertOk()->assertSee('Manually block an IP address')->assertSee('203.0.113.25')
            ->assertSee('…' . substr($id, -8))->assertDontSee('<code>' . $id . '</code>', false);
        $devices = $this->get(self::MENU . '?tab=devices')->assertOk()->assertSee('Manually block a Browser ID')
            ->assertSee($id)->assertSee('IP History')->assertDontSee('2001:db8::20')->assertDontSee('203.0.113.25');
        $entries = $devices->viewData('entries')->items();
        $this->assertCount(1, $entries);
        $this->assertSame(2, (int) $entries[0]->order_count);
        $this->assertSame(2, (int) $entries[0]->ip_count);
        $this->get(self::MENU . '?device=' . $id)->assertOk()->assertSee('2001:db8::20')->assertSee('198.51.100.42')
            ->assertDontSee('203.0.113.25')->assertSee('Block Device');
        $this->get(self::MENU . '?tab=devices&device=' . $id . '&q=MSM00002')->assertOk()->assertSee('198.51.100.42')->assertDontSee('2001:db8::20');
        $this->get(self::MENU . '?tab=devices&device=' . $id . '&q=MSM00003')->assertOk()->assertSee('No order IP history found for this browser.');
        $this->post(self::MENU . '/devices/block', ['device_id' => $id])->assertRedirect();
        $this->get(self::MENU . '?tab=blocked-devices')->assertOk()->assertSee($id)->assertSee('Unblock Device');
        $this->assertDatabaseHas('blocked_order_devices', ['device_id' => $id, 'blocked_by' => 1]);
        $this->assertDatabaseCount('blocked_order_ips', 0);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.25']);
        $this->postJson('/api/checkout/guard', ['action' => 'landing_order', 'checkout_device' => $checkout['checkout_device']])->assertForbidden();
        foreach (['/api/confirm-order', '/api/checkout/otp/send', '/api/checkout/otp/verify', '/lp/test/order'] as $path) {
            $this->postJson($path, $checkout)->assertForbidden();
        }
        $this->postGuardedOrder('/api/confirm-order', [])->assertJsonValidationErrors('customer_address');

        $this->post(self::MENU . '/devices/unblock', ['device_id' => $id])->assertRedirect();
        $this->postJson('/api/confirm-order', $checkout)->assertJsonValidationErrors('customer_address');
        $this->assertDatabaseCount('order_ip_logs', 3);
    }

    public function test_admin_can_manually_block_and_unblock_an_ip_and_browser_without_prior_orders(): void
    {
        $this->createAdminViewTables();
        $checkout = $this->checkoutProof('storefront_order');
        $device = CheckoutGuard::device($checkout['checkout_device']);
        $ip = '192.0.2.31';
        $this->withSession(['id' => 1, 'name' => 'admin']);

        $this->postJson(self::MENU . '/block', ['ip' => '192.0.2.0/24'])->assertJsonValidationErrors('ip');
        $this->postJson(self::MENU . '/devices/block', ['device_id' => substr($device, 0, 12)])->assertJsonValidationErrors('device_id');
        $this->post(self::MENU . '/block', ['ip' => $ip])->assertRedirect(self::MENU . '?tab=blocked');
        $this->post(self::MENU . '/devices/block', ['device_id' => strtoupper($device)])
            ->assertRedirect(self::MENU . '?tab=blocked-devices');
        $this->get(self::MENU . '?tab=blocked')->assertOk()->assertSee($ip)->assertSee('Unblock IP')->assertDontSee($device);
        $this->get(self::MENU . '?tab=blocked-devices')->assertOk()->assertSee($device)->assertSee('Unblock Device')->assertDontSee($ip);
        $this->assertDatabaseHas('blocked_order_ips', ['ip' => $ip, 'blocked_by' => 1]);
        $this->assertDatabaseHas('blocked_order_devices', ['device_id' => $device, 'blocked_by' => 1]);

        $this->withServerVariables(['REMOTE_ADDR' => $ip]);
        $this->postJson('/api/checkout/guard', ['action' => 'storefront_order'])->assertForbidden();
        $this->post(self::MENU . '/unblock', ['ip' => $ip])->assertRedirect(self::MENU . '?tab=blocked');
        $this->postJson('/api/checkout/guard', ['action' => 'storefront_order'])->assertOk();
        $this->postJson('/api/checkout/guard', ['action' => 'storefront_order', 'checkout_device' => $checkout['checkout_device']])->assertForbidden();
        $this->post(self::MENU . '/devices/unblock', ['device_id' => $device])->assertRedirect(self::MENU . '?tab=blocked-devices');
        $this->postJson('/api/checkout/guard', ['action' => 'storefront_order', 'checkout_device' => $checkout['checkout_device']])->assertOk();

        foreach (['orders', 'order_ip_logs', 'order_device_logs', 'blocked_order_ips', 'blocked_order_devices'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_blocked_ip_cannot_submit_an_order_or_request_otp(): void
    {
        DB::table('blocked_order_ips')->insert(['ip' => '198.51.100.42', 'blocked_by' => 1, 'created_at' => now()]);

        $this->withServerVariables(['REMOTE_ADDR' => '::ffff:198.51.100.42']);
        $headers = ['X-Forwarded-For' => '203.0.113.25', 'CF-Connecting-IP' => '203.0.113.25'];
        foreach ([
            '/api/checkout/guard', '/api/checkout/otp/send', '/api/checkout/otp/verify', '/api/confirm-order', '/lp/example/order',
            '/customer/checkout', '/customer/payment', '/customer/order/confirm', '/customer/order/confirm/manual',
        ] as $path) {
            $this->postJson($path, ['ip' => '203.0.113.25'], $headers)->assertForbidden()->assertJsonPath('success', false);
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_ip_logs', 0);
        $this->getJson('/api/checkout/otp-config')->assertOk();

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.25']);
        $this->postGuardedOrder('/api/confirm-order', [], ['X-Forwarded-For' => '198.51.100.42'])
            ->assertUnprocessable()->assertJsonValidationErrors('customer_address');
    }

    public function test_verified_admin_can_still_use_the_manual_order_form_from_a_blocked_ip(): void
    {
        DB::table('blocked_order_ips')->insert(['ip' => '127.0.0.1', 'blocked_by' => 1, 'created_at' => now()]);

        $this->withSession(['id' => 3, 'name' => 'inactive']);
        $this->postJson('/customer/order/confirm', [])->assertForbidden();
        $this->withSession(['id' => 2, 'name' => 'staff']);
        $this->postJson('/customer/order/confirm', [])->assertUnprocessable()->assertJsonValidationErrors('address');
        $this->postJson('/lp/example/order', [])->assertForbidden();
    }
}
