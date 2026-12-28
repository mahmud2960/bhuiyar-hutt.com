<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesOrderIpTables;
use Tests\TestCase;

class CheckoutBotGuardTest extends TestCase
{
    use CreatesOrderIpTables;

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('orders', fn (Blueprint $table) => $table->id());
        Schema::create('landing_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug');
            $table->string('status');
            $table->timestamp('published_at')->nullable();
        });
        $this->createOrderIpTables();
        config(['checkout_guard.turnstile_required' => false, 'checkout_guard.site_key' => null, 'checkout_guard.secret_key' => null]);
    }

    public function test_public_order_and_sms_require_browser_proof(): void
    {
        foreach (['/api/confirm-order', '/lp/test/order', '/api/checkout/otp/send', '/api/checkout/otp/verify'] as $route) {
            $this->postJson($route, ['checkout_device' => str_repeat('a', 32)])
                ->assertUnprocessable()->assertJsonPath('success', false);
        }

        $this->travelTo(now());
        $data = $this->postJson('/api/checkout/guard', ['action' => 'storefront_order'])->assertOk()->json();
        $this->postJson('/api/confirm-order', $data)->assertUnprocessable()->assertJsonPath('errors', null);
        $this->travelTo(now()->addSeconds(2));
        $this->postJson('/lp/test/order', $data)->assertUnprocessable()->assertJsonPath('errors', null);
        $this->postJson('/api/confirm-order', $data + ['checkout_website' => 'spam'])->assertUnprocessable()->assertJsonPath('errors', null);
        $this->postJson('/api/confirm-order', $data)->assertJsonValidationErrors('customer_address');
        $this->postJson('/api/confirm-order', $data)->assertUnprocessable()->assertJsonPath('errors', null);

        $old = $this->checkoutProof('storefront_order', $data['checkout_device']);
        $this->travelTo(now()->addMinutes(11));
        $this->postJson('/api/confirm-order', $old)->assertUnprocessable()->assertJsonPath('errors', null);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_attempt_limit_follows_the_browser_across_networks(): void
    {
        $device = $this->checkoutProof('storefront_order')['checkout_device'];
        for ($i = 1; $i <= 13; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "198.51.100.{$i}"]);
            $response = $this->postJson('/api/confirm-order', ['checkout_device' => $device]);
            $response->assertStatus($i <= 12 ? 422 : 429);
        }
    }

    public function test_required_turnstile_cannot_be_omitted_or_reused_for_another_challenge(): void
    {
        config(['checkout_guard.turnstile_required' => true, 'checkout_guard.hostnames' => 'masemart.example']);
        $this->postJson('/api/checkout/guard', ['action' => 'storefront_order'])->assertStatus(503);
        config(['checkout_guard.site_key' => 'public-key', 'checkout_guard.secret_key' => 'secret-key']);
        $expected = null;
        $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
        Http::fake([$url => function ($request) use (&$expected) {
            return Http::response(['success' => true] + $expected);
        }]);

        foreach (['landing_order' => '/lp/example/order', 'send_otp' => '/api/checkout/otp/send', 'storefront_order' => '/api/confirm-order'] as $action => $path) {
            $proof = $this->checkoutProof($action);
            $this->assertSame('public-key', $proof['site_key']);
            $this->assertNotContains('secret-key', $proof);
            $this->postJson($path, $proof)->assertUnprocessable()->assertJsonPath('errors', null);

            $expected = ['hostname' => 'other.example', 'action' => $action, 'cdata' => $proof['nonce']];
            $request = $proof + ['checkout_turnstile' => 'provider-token'];
            $this->postJson($path, $request)->assertUnprocessable()->assertJsonPath('errors', null);

            $expected['hostname'] = 'masemart.example';
            $expected['cdata'] = 'another-nonce';
            $this->postJson($path, $request)->assertUnprocessable()->assertJsonPath('errors', null);

            $expected['cdata'] = $proof['nonce'];
            if ($action === 'landing_order') {
                // A correctly verified request reaches the landing controller (the page does not exist).
                $this->postJson($path, $request)->assertNotFound();
            } else {
                $this->postJson($path, $request)->assertJsonValidationErrors($action === 'send_otp' ? 'phone' : 'customer_address');
            }
        }
        Http::assertSent(fn ($request) => $request->url() === $url && $request['secret'] === 'secret-key' && $request['remoteip'] === '127.0.0.1');
    }
}
