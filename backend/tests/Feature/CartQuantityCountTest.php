<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CartQuantityCountTest extends TestCase
{
    public function test_cart_count_sums_quantities_in_the_current_guest_cart_only(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->string('cart_token');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedInteger('qty');
        });

        $token = str_repeat('a', 64);
        DB::table('carts')->insert([
            ['cart_token' => $token, 'user_id' => null, 'qty' => 2],
            ['cart_token' => $token, 'user_id' => null, 'qty' => 3],
            ['cart_token' => $token, 'user_id' => 1, 'qty' => 8],
            ['cart_token' => str_repeat('b', 64), 'user_id' => null, 'qty' => 9],
        ]);

        $response = $this->getJson(route('storefront.cart.count'), ['X-Cart-Token' => $token]);
        $response->assertOk()->assertJsonPath('data', 5);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $this->getJson(route('storefront.cart.count'), ['X-Cart-Token' => str_repeat('c', 64)])
            ->assertOk()->assertJsonPath('data', 0);
        $this->getJson(route('storefront.cart.count'))->assertUnprocessable();
    }
}
