<?php

namespace Tests\Feature;

use App\Models\OrderSmsSetting;
use App\Models\OtpSetting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesOrderSmsSettings;
use Tests\TestCase;

class OrderSmsSettingTest extends TestCase
{
    use CreatesOrderSmsSettings;

    private const URL = '/admin/order-confirmation-sms';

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
        ]);
    }

    public function test_only_primary_admin_can_manage_order_sms(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->postJson(self::URL)->assertUnauthorized();
        $this->withSession(['id' => 2, 'name' => 'staff']);
        $this->getJson(self::URL)->assertForbidden();
        $this->postJson(self::URL)->assertForbidden();
    }

    public function test_admin_can_edit_and_toggle_order_sms_without_enabling_otp(): void
    {
        $this->createOrderSmsTables();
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

        $this->withSession(['id' => 1, 'name' => 'admin']);
        $this->get(self::URL)->assertOk()->assertSee('<option value="0" selected>Off</option>', false);
        $this->postJson(self::URL, ['enabled' => '0', 'message_template' => 'Missing the tracking link'])
            ->assertUnprocessable()->assertJsonValidationErrors('message_template');

        $template = 'অর্ডার {order_id} — {cod_amount} — {tracking_link}';
        $this->from(self::URL)->post(self::URL, ['enabled' => '1', 'message_template' => $template])
            ->assertRedirect(self::URL)->assertSessionHasErrors('enabled');
        $this->assertNull(OrderSmsSetting::current());
        $this->get(self::URL)->assertOk()->assertSee('<option value="0" selected>Off</option>', false);

        $this->saveSmsCredentials();
        $this->post(self::URL, ['enabled' => '1', 'message_template' => $template])->assertRedirect(self::URL);
        $this->assertTrue(OrderSmsSetting::current()->enabled);
        $this->get(self::URL)->assertOk()->assertSee('<option value="1" selected>On</option>', false)
            ->assertSee($template)->assertDontSee('fake-test-sms-key');

        $this->post(self::URL, ['enabled' => '0', 'message_template' => $template])->assertRedirect(self::URL);
        $this->assertFalse(OrderSmsSetting::current()->enabled);
        $this->get(self::URL)->assertOk()->assertSee('<option value="0" selected>Off</option>', false);
        $this->assertSame($template, OrderSmsSetting::current()->message_template);
        $this->assertFalse(OtpSetting::isEnabled());
        $this->assertSame('fake-test-sms-key', OtpSetting::current()->api_key);
        $this->assertDatabaseCount('order_sms_settings', 1);
    }
}
