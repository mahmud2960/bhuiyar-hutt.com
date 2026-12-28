<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesOrderIpTables;
use Tests\TestCase;

class IncompleteOrderTest extends TestCase
{
    use CreatesOrderIpTables;

    public function test_checkout_saves_and_updates_one_active_incomplete_order(): void
    {
        $this->createOrderIpTables();
        $this->createIncompleteOrdersTable();

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('image')->nullable();
        });
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->string('cart_token');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('qty');
            $table->decimal('price', 10, 2);
            $table->string('color')->nullable();
            $table->string('size')->nullable();
        });

        DB::table('products')->insert(['id' => 1, 'name' => 'Test Watch', 'image' => 'watch.jpg']);
        $token = str_repeat('a', 64);
        DB::table('carts')->insert([
            'cart_token' => $token,
            'user_id' => null,
            'product_id' => 1,
            'qty' => 2,
            'price' => 500,
            'color' => 'Black',
            'size' => null,
        ]);

        $headers = ['X-Cart-Token' => $token];
        $lead = [
            'customer_name' => 'Test Customer',
            'customer_phone' => '01700000000',
            'delivery_area' => '60',
            'source_path' => '/checkout',
        ];

        $this->postJson('/api/checkout/incomplete-order', $lead, $headers)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('incomplete_orders', [
            'name' => 'Test Customer',
            'phone' => '01700000000',
            'status' => 'active',
            'estimated_total' => 1060,
        ]);

        $this->postJson('/api/checkout/incomplete-order', array_merge($lead, [
            'customer_address' => 'House 1, Road 2, Dhaka',
            'delivery_area' => '120',
        ]), $headers)->assertOk();

        $this->assertDatabaseCount('incomplete_orders', 1);
        $this->assertDatabaseHas('incomplete_orders', [
            'address' => 'House 1, Road 2, Dhaka',
            'estimated_total' => 1120,
        ]);

        $this->postJson('/api/checkout/incomplete-order', array_merge($lead, [
            'customer_name' => 'Another Customer',
            'customer_phone' => '01800000000',
        ]), $headers)->assertOk();

        $this->assertDatabaseCount('incomplete_orders', 2);
        $this->assertDatabaseHas('incomplete_orders', [
            'name' => 'Another Customer',
            'phone' => '01800000000',
            'status' => 'active',
        ]);

        $this->postJson('/api/checkout/incomplete-order', array_merge($lead, [
            'capture_attempt' => 'second-attempt-0001',
        ]), $headers)->assertOk();

        $this->assertDatabaseCount('incomplete_orders', 3);

        $items = json_decode(DB::table('incomplete_orders')
            ->where('phone', '01700000000')->value('items'), true);
        $this->assertSame('Test Watch', $items[0]['product_name']);
        $this->assertSame('Black', $items[0]['color']);
        $this->assertSame(2, $items[0]['qty']);
    }

    public function test_incomplete_order_requires_a_valid_name_phone_and_cart(): void
    {
        $this->createOrderIpTables();
        $this->createIncompleteOrdersTable();
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->string('cart_token');
            $table->unsignedBigInteger('user_id')->nullable();
        });

        $token = str_repeat('b', 64);
        $this->postJson('/api/checkout/incomplete-order', [
            'customer_name' => 'T',
            'customer_phone' => '123',
            'delivery_area' => '60',
        ], ['X-Cart-Token' => $token])->assertUnprocessable();

        $this->assertDatabaseCount('incomplete_orders', 0);
    }

    private function createIncompleteOrdersTable(): void
    {
        require_once database_path('migrations/2026_12_27_000001_create_incomplete_orders_table.php');
        (new \CreateIncompleteOrdersTable())->up();
    }
}
