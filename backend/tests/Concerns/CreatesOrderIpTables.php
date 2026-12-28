<?php

namespace Tests\Concerns;

trait CreatesOrderIpTables
{
    private function createOrderIpTables(): void
    {
        require_once database_path('migrations/2026_12_05_000001_create_order_ip_tables.php');

        (new \CreateOrderIpTables())->up();

        require_once database_path('migrations/2026_12_06_000001_create_order_device_tables.php');
        (new \CreateOrderDeviceTables())->up();

        config(['app.key' => 'base64:' . base64_encode(str_repeat('t', 32))]);
    }

    private function checkoutProof(string $action, ?string $device = null): array
    {
        $proof = $this->postJson('/api/checkout/guard', ['action' => $action, 'checkout_device' => $device])
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json();
        $this->travelTo(now()->addSeconds(2));

        return $proof;
    }

    private function postGuardedOrder(string $url, array $data, array $headers = [])
    {
        $proof = $this->checkoutProof(str_starts_with($url, '/lp/') ? 'landing_order' : 'storefront_order');

        return $this->postJson($url, $data + $proof, $headers);
    }
}
