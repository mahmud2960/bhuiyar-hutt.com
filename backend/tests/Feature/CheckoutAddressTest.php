<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesOrderIpTables;
use Tests\TestCase;

class CheckoutAddressTest extends TestCase
{
    use CreatesOrderIpTables;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
        });
        $this->createOrderIpTables();
    }

    public function test_storefront_checkout_rejects_incomplete_addresses_before_processing_the_order(): void
    {
        $customer = [
            'customer_name' => 'Test Customer',
            'customer_phone' => '01700000000',
            'delivery_area' => '60',
            'payment_type' => 'cod',
            'order_type' => 'Website',
        ];

        foreach (['Dhaka', 'Uttara Dhaka', 'Dhaka, DHAKA! Dhaka.', '123, 456, 789', ['Dhaka', 'Uttara', 'Tongi']] as $address) {
            $this->postGuardedOrder('/api/confirm-order', $customer + ['customer_address' => $address])
                ->assertUnprocessable()->assertJsonValidationErrors('customer_address');
        }
    }

    public function test_legacy_routes_cannot_create_unguarded_public_orders(): void
    {
        $customer = ['name' => 'Test Customer', 'phone' => '01700000000', 'area' => '60', 'address' => 'Dhaka'];

        foreach (['/customer/order/confirm', '/customer/order/confirm/manual'] as $path) {
            $this->postJson($path, $customer)->assertForbidden();
        }
        $this->postJson('/customer/payment', $customer)->assertStatus(303)->assertRedirect('/checkout');
    }
}
