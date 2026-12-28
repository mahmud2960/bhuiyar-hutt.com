<?php

namespace Tests\Feature;

use App\Services\SteadfastTrackingService;
use App\Support\OrderStatus;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UnifiedOrderStatusTest extends TestCase
{
    private const WEBHOOK = '/api/webhooks/steadfast/order-status';
    private const TOKEN = 'test-only-steadfast-delivery-webhook-token';

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
        });
        DB::table('admins')->insert([['id' => 1, 'name' => 'admin'], ['id' => 2, 'name' => 'staff']]);
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            foreach (['orderId', 'name', 'phone', 'address', 'courier_name', 'consignmentId', 'pathao_order_status', 'order_status', 'notes', 'email'] as $field) {
                $table->string($field)->nullable();
            }
            foreach (['pathao_city_id', 'pathao_zone_id', 'pathao_city_name', 'pathao_zone_name', 'pathao_special_note', 'otherCourierDetails', 'delivery_charge_type'] as $field) {
                $table->string($field)->nullable();
            }
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->boolean('is_deleted')->default(false);
            $table->decimal('price')->default(440);
            $table->decimal('area')->default(60);
            $table->decimal('discount')->nullable();
            $table->decimal('advance')->nullable();
            $table->integer('qty')->default(1);
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->morphs('notifiable');
            $table->string('message');
            $table->string('notification_for');
            $table->integer('specific_user_id');
            $table->timestamps();
        });
    }

    public function test_single_and_bulk_use_the_same_status_values_and_order_access(): void
    {
        $this->order(1, ['employee_id' => 2]);
        $this->order(2, ['employee_id' => 1]);
        $this->order(3, ['is_deleted' => true]);

        $this->postJson('/orders/1/status', ['status' => 'shipping'])->assertUnauthorized();
        $this->withSession(['id' => 2, 'name' => 'staff']);
        $this->postJson('/orders/2/status', ['status' => 'delivered'])->assertForbidden();
        $this->postJson('/order/update', ['id' => [1, 2], 'action' => 'set_status', 'bulk_status' => 'shipping'])->assertForbidden();
        $this->assertDatabaseHas('orders', ['id' => 1, 'order_status' => 'pending']);
        $this->postJson('/orders/1/status', ['status' => 'invented'])->assertUnprocessable();

        $this->from('/order/pending')->post('/orders/1/status', ['status' => 'hold', 'notes' => 'Customer asked for more time'])->assertRedirect('/order/pending');
        $this->assertDatabaseHas('orders', ['id' => 1, 'order_status' => 'hold', 'notes' => 'Customer asked for more time']);

        $this->withSession(['id' => 1, 'name' => 'admin']);
        $this->postJson('/orders/3/status', ['status' => 'delivered'])->assertNotFound();
        $this->from('/all-orders')->post('/order/update', ['id' => [1, 2], 'action' => 'set_status', 'bulk_status' => 'shipping'])->assertRedirect('/all-orders');
        $this->assertDatabaseHas('orders', ['id' => 1, 'order_status' => 'shipping']);
        $this->assertDatabaseHas('orders', ['id' => 2, 'order_status' => 'shipping']);
        $this->assertDatabaseCount('notifications', 3);
    }

    public function test_retired_statuses_are_readable_but_cannot_be_assigned(): void
    {
        $this->viewTables();
        $this->order(1, ['order_status' => 'invoice checked']);
        $this->withSession(['id' => 1, 'name' => 'admin']);

        $page = $this->get('/all-orders')->assertOk()
            ->assertSee('<option value="invoice checked" selected disabled>Invoice Checked</option>', false);
        $this->assertSame(1, substr_count($page->getContent(), '<option value="invoice checked"'));
        $this->postJson('/orders/1/status', ['status' => 'invoice checked'])->assertUnprocessable();
        $this->postJson('/order/update', ['id' => [1], 'action' => 'invoice checked'])->assertUnprocessable();
        $this->postJson('/order/update', ['id' => [1], 'action' => 'set_status', 'bulk_status' => 'invoice checked'])->assertUnprocessable();
        $this->assertDatabaseHas('orders', ['id' => 1, 'order_status' => 'invoice checked']);

        $this->post('/orders/1/status', ['status' => 'shipping'])->assertRedirect();
        $this->assertDatabaseHas('orders', ['id' => 1, 'order_status' => 'shipping']);
    }

    public function test_steadfast_webhook_authenticates_matches_both_identifiers_and_is_idempotent(): void
    {
        Http::fake();
        $this->order(1);
        $this->order(2, ['courier_name' => 'Pathao', 'consignmentId' => '1001']);
        $this->order(3, ['order_status' => 'return']);
        $this->order(4, ['is_deleted' => true]);
        $payload = ['notification_type' => 'delivery_status', 'status' => 'delivered', 'consignment_id' => 1001, 'invoice' => 'MSM0001'];

        $this->postJson(self::WEBHOOK, $payload, $this->auth())->assertUnauthorized();
        config(['services.steadfast.webhook_token' => self::TOKEN]);
        $this->postJson(self::WEBHOOK, $payload)->assertUnauthorized();
        foreach ([['status' => 'delivered_approval_pending'], ['status' => 'partial_delivered'], ['invoice' => 'MSM0002'], ['invoice' => 'MSM0003', 'consignment_id' => 1003], ['invoice' => 'MSM0004', 'consignment_id' => 1004], ['notification_type' => 'tracking_update']] as $change) {
            $this->postJson(self::WEBHOOK, array_replace($payload, $change), $this->auth())->assertOk();
        }
        $this->assertDatabaseHas('orders', ['id' => 1, 'order_status' => 'pending']);
        $this->assertDatabaseHas('orders', ['id' => 2, 'order_status' => 'pending']);
        $this->assertDatabaseHas('orders', ['id' => 3, 'order_status' => 'return']);
        $this->assertDatabaseHas('orders', ['id' => 4, 'order_status' => 'pending']);
        Cache::put(SteadfastTrackingService::cacheKey('1001', 'MSM0001'), ['old'], 60);
        $this->postJson(self::WEBHOOK, $payload, $this->auth())->assertOk()->assertJson(['status' => 'success']);
        $this->assertDatabaseHas('orders', ['id' => 1, 'order_status' => 'delivered']);
        $this->assertNull(Cache::get(SteadfastTrackingService::cacheKey('1001', 'MSM0001')));
        $savedAt = DB::table('orders')->where('id', 1)->value('updated_at');
        $this->travel(1)->minutes();
        $this->postJson(self::WEBHOOK, $payload, $this->auth())->assertOk();
        $this->assertSame($savedAt, DB::table('orders')->where('id', 1)->value('updated_at'));
        Http::assertNothingSent();
    }

    public function test_webhook_advances_linked_orders_without_reopening_cancelled_orders(): void
    {
        config(['services.steadfast.webhook_token' => self::TOKEN]);
        $this->order(1);
        $this->order(2, ['order_status' => 'cancel']);
        $this->order(3, ['order_status' => 'hold']);
        $send = fn ($id, $status) => $this->postJson(self::WEBHOOK, [
            'notification_type' => 'delivery_status', 'status' => $status,
            'consignment_id' => 1000 + $id, 'invoice' => sprintf('MSM%04d', $id),
        ], $this->auth())->assertOk();

        foreach ([
            ['In Review', 'shipping'], ['pending', 'on the way'], ['in_review', 'on the way'],
            ['partial_delivered', 'on the way'], ['Delivery Success', 'delivered'], ['pending', 'delivered'],
        ] as [$event, $expected]) {
            $send(1, $event);
            $this->assertDatabaseHas('orders', ['id' => 1, 'order_status' => $expected]);
        }

        $send(2, 'Consignment Has Been Marked As Delivered');
        $send(3, 'pending');
        $this->assertDatabaseHas('orders', ['id' => 2, 'order_status' => 'cancel']);
        $this->assertDatabaseHas('orders', ['id' => 3, 'order_status' => 'hold']);
    }

    public function test_booking_a_new_steadfast_parcel_in_review_immediately_marks_it_shipping(): void
    {
        $this->viewTables();
        config(['services.steadfast.api_key' => 'api-test-key', 'services.steadfast.secret_key' => 'api-test-secret']);
        $this->order(1, ['courier_name' => null, 'consignmentId' => null]);
        Http::fake([SteadfastTrackingService::BASE_URL . '/create_order' => Http::response([
            'status' => 200, 'consignment' => ['consignment_id' => 1001, 'status' => 'in_review'],
        ])]);

        $this->withSession(['id' => 1, 'name' => 'admin']);
        $this->post('/user/order/update/1', [
            'name' => 'Customer', 'phone' => '01700000001', 'address' => 'Test street, Dhaka', 'courier' => 'Steadfast',
        ])->assertRedirect('/order/view/1');
        $this->assertDatabaseHas('orders', [
            'id' => 1, 'order_status' => 'shipping', 'courier_name' => 'Steadfast', 'consignmentId' => '1001',
        ]);
        Http::assertSentCount(1);
    }

    public function test_fallback_job_updates_shipping_transit_and_confirmed_full_deliveries(): void
    {
        config(['services.steadfast.api_key' => 'api-test-key', 'services.steadfast.secret_key' => 'api-test-secret']);
        $this->order(1, ['order_status' => 'complete']);
        $this->order(2);
        $this->order(3, ['courier_name' => 'Pathao']);
        $this->order(4);
        $this->order(5);
        $this->order(6);
        $this->order(7, ['order_status' => 'shipping']);
        $this->order(8, ['order_status' => 'on the way']);
        Http::fake([
            SteadfastTrackingService::BASE_URL . '/status_by_cid/1001' => Http::response(['status' => 200, 'delivery_status' => 'delivered']),
            SteadfastTrackingService::BASE_URL . '/status_by_cid/1002' => Http::response(['status' => 200, 'delivery_status' => 'partial_delivered']),
            SteadfastTrackingService::BASE_URL . '/status_by_cid/1004' => Http::response(['status' => 200, 'delivery_status' => 'delivered_approval_pending']),
            SteadfastTrackingService::BASE_URL . '/status_by_cid/1005' => Http::response(['status' => 400, 'delivery_status' => 'delivered']),
            SteadfastTrackingService::BASE_URL . '/status_by_cid/1006' => Http::response(['status' => 200, 'delivery_status' => 'in_review']),
            SteadfastTrackingService::BASE_URL . '/status_by_cid/1007' => Http::response(['status' => 200, 'delivery_status' => 'pending']),
            SteadfastTrackingService::BASE_URL . '/status_by_cid/1008' => Http::response(['status' => 200, 'delivery_status' => 'Consignment Has Been Marked As Delivered']),
            '*' => Http::response([], 500),
        ]);

        $this->artisan('orders:sync-steadfast')->expectsOutput('Steadfast order statuses updated: 4')->assertExitCode(0);
        $this->assertDatabaseHas('orders', ['id' => 1, 'order_status' => 'delivered']);
        $this->assertDatabaseHas('orders', ['id' => 6, 'order_status' => 'shipping']);
        $this->assertDatabaseHas('orders', ['id' => 7, 'order_status' => 'on the way']);
        $this->assertDatabaseHas('orders', ['id' => 8, 'order_status' => 'delivered']);
        foreach ([2, 3, 4, 5] as $id) {
            $this->assertDatabaseHas('orders', ['id' => $id, 'order_status' => 'pending']);
        }
        Http::assertSentCount(7);
        Http::assertSent(fn (Request $request) => $request->hasHeader('Api-Key', 'api-test-key')
            && $request->hasHeader('Secret-Key', 'api-test-secret'));
    }

    public function test_all_orders_search_matches_name_phone_or_order_id_without_bypassing_filters(): void
    {
        $this->viewTables();
        $this->order(1, ['name' => 'Alishan Furniture', 'employee_id' => 2, 'phone' => '+8801700000001']);
        $this->order(2, ['name' => 'আলিশান ফার্নিচার', 'employee_id' => 1, 'phone' => '01700-000002', 'address' => 'Uttara, Dhaka']);
        $this->order(3, ['name' => 'Alishan Furniture', 'employee_id' => 2, 'is_deleted' => true]);
        $this->order(4, ['name' => 'Alishan Furniture', 'employee_id' => 2, 'phone' => '01700000004', 'created_at' => '2000-01-01 09:00:00']);
        DB::table('products')->insert(['id' => 1, 'name' => 'Finger Massage Roller']);
        DB::table('order_details')->insert([['order_id' => 1, 'product_id' => 1], ['order_id' => 2, 'product_id' => 1]]);

        $this->withSession(['id' => 1, 'name' => 'admin']);
        $search = function (array $query, array $expected) {
            $response = $this->get('/all-orders?' . http_build_query($query))->assertOk();
            $this->assertSame($expected, $response->viewData('all_orders')->pluck('orderId')->all());
            return $response;
        };

        $search(['search' => '  furniture  '], ['MSM0004', 'MSM0001'])->assertSee('Name, phone, order ID, address, or product');
        $search(['search' => 'ফার্নিচার'], ['MSM0002']);
        $search(['search' => '01700000001'], ['MSM0001']);
        $search(['search' => '+880 1700-000002'], ['MSM0002']);
        $search(['search' => 'msm0001'], ['MSM0001']);
        $search(['search' => 'msm000'], ['MSM0004', 'MSM0002', 'MSM0001']);
        $search(['search' => '০১৭০০'], ['MSM0004', 'MSM0002', 'MSM0001']);
        $search(['search' => 'utta'], ['MSM0002']);
        $search(['search' => 'massage'], ['MSM0002', 'MSM0001']);
        $search(['search' => 'MSM0003'], []);
        $search(['search' => '%'], []);
        $search(['search' => 'Furniture', 'user_id' => 1], []);
        $response = $search(['search' => 'Furniture', 'user_id' => 2, 'from' => '2001-01-01'], ['MSM0001']);
        $this->assertStringContainsString('search=Furniture&user_id=2&from=2001-01-01', $response->viewData('all_orders')->url(2));

        $this->withSession(['id' => 2, 'name' => 'staff']);
        $search(['search' => 'MSM0002'], []);
        $search(['search' => 'Furniture', 'from' => '2001-01-01'], ['MSM0001']);
    }

    public function test_all_and_pending_orders_render_same_status_options_and_fraud_check(): void
    {
        $this->viewTables();
        $this->withSession(['id' => 1, 'name' => 'admin']);
        $this->get('/all-orders')->assertOk()->assertSeeText('No orders found.');
        $this->get('/order/pending')->assertOk()->assertSeeText('No pending orders found.');
        $this->order(1);
        $this->order(2);

        foreach (['/all-orders', '/order/pending', '/today-pending'] as $url) {
            $page = $this->get($url)->assertOk()->assertSee('data-url="/orders/1/fraud-check"', false)
                ->assertSee('id="fraudCheckModal"', false)->assertSee('data-order-status-url="/orders/1/status"', false)
                ->assertSee('admin-orders.css?v=7')->assertSee('orders-mobile-table')->assertSee('order-glass-select order-row-status')
                ->assertSee('Swipe left to see more columns')->assertSee('data-order-cell="image"', false)
                ->assertSee('modal-fullscreen-sm-down')->assertSee('name="bulk_status"', false)
                ->assertSee('admin-order-layout.js?v=3')->assertSee('data-order-panel-toggle', false)
                ->assertSee('aria-expanded="false" aria-controls="order-status-options-1"', false)
                ->assertSee('id="order-status-options-1" class="order-status-options" popover="manual" hidden', false)
                ->assertSee('Change status for order MSM0001: Pending')->assertDontSee('id="order-status-picker"', false);
            foreach (['customer', 'product', 'total', 'fraud', 'status', 'edit'] as $cell) {
                $page->assertSee('data-order-cell="' . $cell . '"', false);
            }
            $this->assertSame(1, substr_count($page->getContent(), 'id="admin-order-status-form"'));
            $this->assertSame(2, substr_count($page->getContent(), '<div class="order-status-dropdown"'));
            foreach (OrderStatus::editableOptions() as $value => $label) {
                $page->assertSee('<option value="' . $value . '"', false)
                    ->assertSee('data-status-option="' . $value . '"', false)->assertSeeText($label);
            }
            foreach (array_diff_key(OrderStatus::LABELS, OrderStatus::editableOptions()) as $value => $label) {
                $page->assertDontSee('<option value="' . $value . '"', false)
                    ->assertDontSee('data-status-option="' . $value . '"', false);
            }
        }

        config(['services.steadfast.webhook_token' => self::TOKEN]);
        $this->postJson(self::WEBHOOK, ['status' => 'delivered', 'consignment_id' => '1001', 'invoice' => 'MSM0001'], $this->auth())->assertOk();
        $this->get('/order/pending')->assertOk()->assertDontSee('MSM0001')->assertSee('MSM0002');
        $this->get('/order/delivery')->assertOk()->assertSee('MSM0001')
            ->assertSee('<option value="delivered"  selected >Delivered</option>', false)
            ->assertDontSee('id="order-status-picker"', false);
    }

    public function test_address_edit_and_invoice_print_do_not_change_order_status(): void
    {
        $this->viewTables();
        $this->order(1, ['order_status' => 'delivered']);
        $this->order(2, ['order_status' => 'complete']);
        Http::fake();
        $this->withSession(['id' => 1, 'name' => 'admin']);
        $this->post('/user/order/update/1', ['name' => 'Customer', 'phone' => '01700000001', 'address' => 'New test address', 'courier' => 'Steadfast'])->assertRedirect('/order/view/1');
        $this->assertDatabaseHas('orders', ['id' => 1, 'order_status' => 'delivered', 'address' => 'New test address']);
        // Inspect the returned print view without depending on unrelated invoice branding data.
        $this->withoutExceptionHandling();
        $response = app(\App\Http\Controllers\Admin\OrderController::class)->processSelectedOrders(
            \Illuminate\Http\Request::create('/process-selected-orders', 'POST', ['id' => [2], 'submit_button' => 'print'])
        );
        $this->assertSame('admin.pdf', $response->name());
        $this->assertDatabaseHas('orders', ['id' => 2, 'order_status' => 'complete']);
        Http::assertNothingSent();
    }

    private function auth(): array
    {
        return ['Authorization' => 'Bearer ' . self::TOKEN];
    }

    private function order(int $id, array $attributes = []): void
    {
        DB::table('orders')->insert(array_replace([
            'id' => $id, 'orderId' => sprintf('MSM%04d', $id), 'name' => 'Customer', 'phone' => '01700000001',
            'address' => 'Test street, Dhaka', 'order_status' => 'pending', 'courier_name' => 'Steadfast',
            'consignmentId' => (string) (1000 + $id), 'created_at' => now(), 'updated_at' => now(),
        ], $attributes));
    }

    private function viewTables(): void
    {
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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
        });
        Schema::create('order_details', function (Blueprint $table) {
            $table->id();
            $table->integer('order_id');
            $table->integer('product_id')->nullable();
        });
    }
}
