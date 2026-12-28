<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityRoutesTest extends TestCase
{
    public function test_public_product_delete_api_is_not_available(): void
    {
        $this->deleteJson('/api/product/delete/1')->assertStatus(404);
    }

    public function test_admin_mutation_api_requires_admin_session(): void
    {
        $this->postJson('/api/product/qty/update/1', ['qty' => 99])
            ->assertUnauthorized();
    }

    public function test_supplier_mutation_requires_supplier_login(): void
    {
        $this->post('/supplier/product/update/1')->assertRedirect(
            route('vendor.login.form')
        );
    }

    public function test_webhook_rejects_unsigned_requests(): void
    {
        $this->postJson('/api/webhooks/pathao/order-status', [
            'consignment_id' => 'test',
            'merchant_order_id' => 'test',
            'order_status' => 'Delivered',
        ])->assertUnauthorized();
    }
}
