<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StorefrontThemeTest extends TestCase
{
    private const ADMIN_URL = '/admin/storefront-theme';

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
        });
        DB::table('admins')->insert([['id' => 1, 'name' => 'admin'], ['id' => 2, 'name' => 'staff']]);
        Schema::create('general_settings', function (Blueprint $table) {
            $table->id();
            $table->string('site_name')->default('Masemart');
            $table->string('phone');
            $table->timestamps();
        });
        DB::table('general_settings')->insert(['id' => 1, 'phone' => '01000000000']);
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->boolean('status');
            $table->integer('priority');
        });
        foreach (['add_pages', 'privacy_policies', 'terms_conditions', 'refund_policies', 'payment_policies', 'abouts', 'google_facebook_codes'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->boolean('status')->default(true);
            });
        }
    }

    public function test_general_data_exposes_the_saved_site_name_and_app_url(): void
    {
        DB::table('general_settings')->where('id', 1)->update(['site_name' => 'Example Store']);
        config(['app.url' => 'https://shop.example.test']);

        $this->getJson('/api/general-data')
            ->assertOk()
            ->assertJsonPath('generalData.site_name', 'Example Store')
            ->assertJsonPath('generalData.site_url', 'https://shop.example.test');
    }

    private function runThemeMigration(): void
    {
        $migration = require database_path('migrations/2026_12_08_000001_add_storefront_theme_to_general_settings.php');
        $migration->up();
    }

    private function runMarketActionsMigration(): void
    {
        $migration = require database_path('migrations/2026_12_08_000002_add_market_product_actions_to_general_settings.php');
        $migration->up();
    }

    public function test_classic_remains_default_before_and_after_database_update(): void
    {
        $this->getJson('/api/general-data')->assertOk()->assertJsonPath('generalData.storefront_theme', 'classic');
        $this->withSession(['id' => 1, 'name' => 'admin'])->from(self::ADMIN_URL)
            ->post(self::ADMIN_URL, ['storefront_theme' => 'market'])
            ->assertRedirect(self::ADMIN_URL)->assertSessionHasErrors('storefront_theme');
        $this->runThemeMigration();
        $this->runThemeMigration();
        $this->getJson('/api/general-data')->assertOk()->assertJsonPath('generalData.storefront_theme', 'classic');
        $this->from(self::ADMIN_URL)->post(self::ADMIN_URL, ['storefront_theme' => 'market', 'market_product_actions' => 'both'])
            ->assertRedirect(self::ADMIN_URL)->assertSessionHasErrors('market_product_actions');
        $this->getJson('/api/general-data')->assertOk()
            ->assertJsonPath('generalData.storefront_theme', 'classic')->assertJsonPath('generalData.market_product_actions', 'cart');
    }

    public function test_primary_admin_can_switch_the_public_theme_and_revert_without_changing_other_settings(): void
    {
        $this->runThemeMigration();
        $this->runMarketActionsMigration();
        $this->withSession(['id' => 1, 'name' => 'admin']);
        $this->get(self::ADMIN_URL)->assertOk()->assertSee('Storefront Design')->assertSee('value="classic" checked', false)
            ->assertSee('Product Card Buttons')->assertSee('value="cart" selected', false)
            ->assertSee('Design No 3');
        $this->postJson(self::ADMIN_URL, ['storefront_theme' => 'unknown'])->assertUnprocessable();
        $this->post(self::ADMIN_URL, ['storefront_theme' => 'market'])->assertRedirect(self::ADMIN_URL);
        $this->get(self::ADMIN_URL)->assertOk()->assertSee('value="market" checked', false);
        $this->getJson('/api/general-data')->assertOk()->assertJsonPath('generalData.storefront_theme', 'market');
        $this->post(self::ADMIN_URL, ['storefront_theme' => 'design3'])->assertRedirect(self::ADMIN_URL);
        $this->get(self::ADMIN_URL)->assertOk()->assertSee('value="design3" checked', false);
        $this->getJson('/api/general-data')->assertOk()->assertJsonPath('generalData.storefront_theme', 'design3');
        $this->post(self::ADMIN_URL, ['storefront_theme' => 'classic'])->assertRedirect(self::ADMIN_URL);
        $this->assertDatabaseHas('general_settings', ['id' => 1, 'phone' => '01000000000', 'storefront_theme' => 'classic']);
    }

    public function test_market_actions_validate_persist_and_keep_an_existing_choice_when_only_theme_changes(): void
    {
        $this->runThemeMigration();
        $this->runMarketActionsMigration();
        $this->withSession(['id' => 1, 'name' => 'admin']);
        $this->postJson(self::ADMIN_URL, ['storefront_theme' => 'market', 'market_product_actions' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('market_product_actions');
        foreach (['cart', 'order', 'both'] as $action) {
            $this->post(self::ADMIN_URL, ['storefront_theme' => 'market', 'market_product_actions' => $action])
                ->assertRedirect(self::ADMIN_URL);
            $this->getJson('/api/general-data')->assertOk()->assertJsonPath('generalData.market_product_actions', $action);
        }

        $this->runMarketActionsMigration();
        $this->post(self::ADMIN_URL, ['storefront_theme' => 'classic'])->assertRedirect(self::ADMIN_URL);
        $this->getJson('/api/general-data')->assertOk()
            ->assertJsonPath('generalData.storefront_theme', 'classic')->assertJsonPath('generalData.market_product_actions', 'both');
    }

    public function test_theme_update_requires_primary_admin(): void
    {
        $this->getJson(self::ADMIN_URL)->assertUnauthorized();
        $this->postJson(self::ADMIN_URL, ['storefront_theme' => 'market'])->assertUnauthorized();
        $this->withSession(['id' => 2, 'name' => 'staff'])->getJson(self::ADMIN_URL)->assertForbidden();
        $this->postJson(self::ADMIN_URL, ['storefront_theme' => 'market'])->assertForbidden();
        $this->postJson(self::ADMIN_URL.'/market-home', ['top_selling' => [], 'featured' => []])->assertForbidden();
    }

    public function test_market_home_uses_independent_ordered_selections_and_keeps_the_original_groups(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('product_code')->nullable();
            $table->string('product_type');
            $table->boolean('status');
            $table->integer('priority')->default(0);
        });
        DB::table('products')->insert([
            ['id' => 1, 'name' => 'Original hot product', 'product_type' => 'hot', 'status' => 1],
            ['id' => 2, 'name' => 'Original featured product', 'product_type' => 'feature', 'status' => 1],
            ['id' => 3, 'name' => 'New product', 'product_type' => 'new', 'status' => 1],
            ['id' => 4, 'name' => 'Inactive product', 'product_type' => 'hot', 'status' => 0],
        ]);
        DB::table('products')->where('id', 3)->update(['product_code' => 'MSM-TEST-003']);

        $api = '/api/type-products';
        $save = self::ADMIN_URL.'/market-home';
        $this->assertArrayNotHasKey('marketTopSellingProducts', $this->getJson($api)->assertOk()->json('data'));
        $migration = require database_path('migrations/2026_12_12_000001_add_market_home_products_to_general_settings.php');
        $migration->up();
        $migration->up();
        $this->withSession(['id' => 1, 'name' => 'admin']);
        $this->get(self::ADMIN_URL)->assertOk()->assertSee('Save Homepage Products')->assertSee('New product · MSM-TEST-003')->assertDontSee('Inactive product');
        $this->postJson($save, ['top_selling' => [4], 'featured' => [2, 2]])
            ->assertUnprocessable()->assertJsonValidationErrors(['top_selling.0', 'featured.1']);
        $this->post($save, ['top_selling' => ['3', '', '2'], 'featured' => ['3', '1']])->assertRedirect(self::ADMIN_URL);
        $this->getJson($api)->assertOk()
            ->assertJsonPath('data.marketTopSellingProducts.data.0.id', 3)
            ->assertJsonPath('data.marketTopSellingProducts.data.1.id', 2)
            ->assertJsonPath('data.marketFeaturedProducts.data.0.id', 3)
            ->assertJsonPath('data.marketFeaturedProducts.data.1.id', 1)
            ->assertJsonPath('data.hotProducts.data.0.id', 1)
            ->assertJsonPath('data.regularProducts.data.0.id', 2);

        DB::table('products')->where('id', 3)->update(['status' => 0]);
        $this->getJson($api)->assertOk()->assertJsonCount(1, 'data.marketTopSellingProducts.data')
            ->assertJsonPath('data.marketTopSellingProducts.data.0.id', 2);
        $this->post($save, ['top_selling' => ['', ''], 'featured' => ['1']])->assertRedirect(self::ADMIN_URL);
        $result = $this->getJson($api)->assertOk()->assertJsonPath('data.marketFeaturedProducts.data.0.id', 1);
        $this->assertArrayNotHasKey('marketTopSellingProducts', $result->json('data'));
    }
}
