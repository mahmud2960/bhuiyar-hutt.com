<?php

namespace Tests\Feature;

use App\Services\AdminDashboardOverview;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminDashboardOverviewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('orderId');
            $table->string('name');
            $table->string('phone');
            $table->decimal('price');
            $table->string('payment_type');
            $table->string('order_status')->nullable();
            $table->string('order_type')->nullable();
            $table->string('pathao_order_status')->nullable();
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->boolean('is_deleted');
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('image')->nullable();
        });
        Schema::create('order_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('qty');
            $table->timestamps();
        });
    }

    public function test_overview_uses_real_order_totals_and_excludes_deleted_cancelled_and_old_sales(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 5)->setTime(14, 0));
        DB::table('products')->insert([['id' => 1, 'name' => 'Massage Roller'], ['id' => 2, 'name' => 'Watch']]);

        foreach ([
            [1, 'delivered', '01000000001', 440, 0, false],
            [2, 'paid', '01000000001', 300, 1, false],
            [3, 'pending', '01000000002', 900, 2, false],
            [4, 'cancel', '01000000003', 500, 3, false],
            [5, 'hold', '', 150, 6, false],
            [6, 'delivered', '01000000004', 9000, 4, true],
            [7, 'delivered', '01000000005', 800, 7, false],
        ] as [$id, $status, $phone, $amount, $age, $deleted]) {
            DB::table('orders')->insert([
                'id' => $id, 'orderId' => 'MSM0000' . $id, 'name' => 'Example ' . $id,
                'phone' => $phone, 'price' => $amount, 'payment_type' => 'cod',
                'order_status' => $status, 'is_deleted' => $deleted, 'created_at' => now()->subDays($age),
            ]);
        }

        DB::table('order_details')->insert([
            ['order_id' => 1, 'product_id' => 1, 'qty' => 2],
            ['order_id' => 2, 'product_id' => 1, 'qty' => 1],
            ['order_id' => 2, 'product_id' => 2, 'qty' => 2],
            ['order_id' => 3, 'product_id' => 2, 'qty' => 9],
            ['order_id' => 6, 'product_id' => 2, 'qty' => 20],
            ['order_id' => 7, 'product_id' => 2, 'qty' => 15],
        ]);

        $overview = app(AdminDashboardOverview::class)->build(7);
        $this->assertSame(5, $overview['orders']);
        $this->assertSame(3, $overview['customers']);
        $this->assertSame(2, $overview['products']);
        $this->assertSame(740.0, $overview['revenue']);
        $this->assertEquals(20, $overview['deliveryRate']);
        $this->assertSame([0.0, 0.0, 0.0, 0.0, 0.0, 300.0, 440.0], $overview['series']->pluck('amount')->all());
        $this->assertEquals([1, 1, 1, 1, 0, 1], $overview['statuses']->pluck('count')->all());
        $this->assertEquals([3, 2], $overview['topProducts']->pluck('units')->all());
        $this->assertSame([1, 2, 3, 4, 5], $overview['recent']->pluck('id')->all());

        $html = view('admin.home.dashboard-overview', compact('overview'))->render();
        $this->assertStringContainsString('Sales Overview', $html);
        $this->assertStringContainsString('৳ 740', $html);
        $this->assertStringContainsString('Massage Roller', $html);
        $this->assertStringNotContainsString('MSM00006', $html);
    }

    public function test_empty_overview_has_a_default_period_and_no_fake_sales(): void
    {
        $overview = app(AdminDashboardOverview::class)->build(123);
        $this->assertSame(30, $overview['days']);
        $this->assertCount(30, $overview['series']);
        $this->assertSame(0.0, $overview['totalCodAmount']);
        $this->assertSame(0.0, $overview['revenue']);
        $this->assertSame(0, $overview['deliveryRate']);
        $this->assertTrue($overview['recent']->isEmpty());
        $this->assertTrue($overview['topProducts']->isEmpty());
        $this->assertStringContainsString('No orders yet.', view('admin.home.dashboard-overview', compact('overview'))->render());
    }

    public function test_total_sales_shows_all_time_online_cod_amount_for_every_status(): void
    {
        foreach ([
            ['Website', 'cod', 'cancel', 490, 120, false],
            ['Website', 'cod', 'pending', 500, 0, false],
            ['Website', 'cod', 'delivered', 440, 0, false],
            ['landing_page', 'cod', 'complete', 350.50, 45, false],
            ['landing_page', 'cod', 'return', 210, 0, false],
            ['Manual', 'cod', 'complete', 9000, 0, false],
            ['Website', 'bkash', 'pending', 8000, 0, false],
            ['Website', 'cod', 'cancel', 7000, 0, true],
        ] as $i => [$source, $payment, $status, $amount, $age, $deleted]) {
            DB::table('orders')->insert([
                'orderId' => 'MSM004' . $i, 'name' => 'Test Customer', 'phone' => '01700000000',
                'order_type' => $source, 'payment_type' => $payment, 'order_status' => $status,
                'price' => $amount, 'is_deleted' => $deleted, 'created_at' => now()->subDays($age),
            ]);
        }

        $dashboard = app(AdminDashboardOverview::class);
        foreach ([7, 30, 90] as $days) {
            $overview = $dashboard->build($days);
            $this->assertSame(1990.50, $overview['totalCodAmount']);
            $this->assertSame(440.0, $overview['revenue']);
        }

        $html = view('admin.home.dashboard-overview', compact('overview'))->render();
        $this->assertStringContainsString('<span>Total Sales</span><strong>৳ 1,990.50</strong>', $html);
        $this->assertStringContainsString('All-time COD · All statuses', $html);
        $this->assertStringContainsString('Total for this period: ৳ 440.', $html);
    }

    public function test_pending_shortcut_counts_all_open_pending_orders_regardless_of_chart_period(): void
    {
        foreach ([['pending', 1, false], ['pending', 100, false], ['pending', 1, true], ['pending payment', 1, false]] as $i => [$status, $age, $deleted]) {
            DB::table('orders')->insert([
                'orderId' => 'MSM0000' . $i, 'name' => 'Example ' . $i, 'phone' => '',
                'price' => 440, 'payment_type' => 'cod', 'order_status' => $status,
                'is_deleted' => $deleted, 'created_at' => now()->subDays($age),
            ]);
        }

        $overview = app(AdminDashboardOverview::class)->build(7);
        $this->assertSame(2, $overview['pendingOrders']);
        $this->assertStringContainsString('Pending Orders <strong>2</strong>', view('admin.home.dashboard-overview', compact('overview'))->render());
    }

    public function test_admin_dashboard_renders_the_overview_alongside_the_existing_reports_and_orders(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active');
        });
        DB::table('admins')->insert(['id' => 1, 'name' => 'admin', 'is_active' => true]);
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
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

        $this->withSession(['id' => 1, 'name' => 'admin'])->get('/admin/dashboard?chart_days=90')->assertOk()
            ->assertSee('backend/assets/css/admin-dashboard.css')
            ->assertSeeInOrder(['href="' . url('/order/pending') . '"', 'Pending Orders <strong>0</strong>', 'class="mm-overview-search"'], false)
            ->assertSeeInOrder(['Welcome back, Admin', 'Last 90 days', 'Recent Orders', 'Quick Actions', 'Detailed order reports', 'Customer Orders']);
    }
}
