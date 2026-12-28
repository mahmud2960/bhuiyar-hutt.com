<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\NittozController;
use App\Models\NittozSetting;
use App\Models\Product;
use App\Services\NittozClient;
use App\Services\NittozTransfer;
use App\Services\NittozVariantPrices;
use App\Support\CartProductRules;
use DomainException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NittozDropshippingTest extends TestCase
{
    private const BASE = 'https://dropshipper.nittoz.com/api/v1/dropshippers/';
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+sthsAAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:' . base64_encode(str_repeat('n', 32))]);
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            foreach (['b_product_id', 'cat_id', 'sub_cat_id', 'qty', 'rating', 'priority'] as $name) {
                $table->unsignedBigInteger($name)->nullable();
            }
            foreach (['name', 'slug', 'product_code', 'image', 'short_description', 'long_description', 'video_link', 'product_type', 'policy', 'seo_title', 'seo_description', 'seo_keyword'] as $name) {
                $table->text($name)->nullable();
            }
            $table->decimal('regular_price')->nullable();
            $table->decimal('buy_price')->nullable();
            $table->decimal('discount_price')->nullable();
            $table->boolean('is_variable')->default(false);
            $table->boolean('status')->default(false);
            $table->timestamps();
        });
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('product_sizes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('size');
            $table->timestamps();
        });
        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('gallery_image');
            $table->timestamps();
        });
        foreach (['product_colors', 'reviews'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id');
            });
        }
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('orderId');
            $table->string('order_status')->default('pending');
            $table->string('payment_type')->default('cod');
            $table->string('name')->default('Test Buyer');
            $table->string('phone')->default('01700000000');
            $table->string('address')->default('Test delivery address');
            $table->decimal('area')->default(60);
            $table->decimal('price')->default(1060);
            $table->decimal('discount')->nullable();
            $table->string('delivery_charge_type')->nullable();
            $table->unsignedInteger('qty')->default(2);
            $table->text('pathao_special_note')->nullable();
            $table->boolean('is_transferred')->default(false);
            $table->timestamps();
        });
        Schema::create('order_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('qty');
            $table->decimal('price');
            $table->string('size')->nullable();
            $table->string('color')->nullable();
            $table->timestamps();
        });
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
        });
        DB::table('admins')->insert([['id' => 1, 'name' => 'admin'], ['id' => 2, 'name' => 'staff']]);
        (require database_path('migrations/2026_12_10_000001_create_nittoz_dropshipping_tables.php'))->up();
    }

    private function settings(): NittozSetting
    {
        $setting = new NittozSetting();
        $setting->forceFill(['id' => 1, 'host' => NittozSetting::DEFAULT_HOST, 'credentials' => [
            'App-Key' => 'example-key', 'App-Secret' => 'example-secret', 'Username' => 'example-user',
        ]])->save();
        return $setting;
    }

    private function order(array $overrides = []): void
    {
        DB::table('products')->insert(['id' => 1]);
        DB::table('nittoz_products')->insert(['product_id' => 1, 'host' => NittozSetting::DEFAULT_HOST, 'external_id' => 1024, 'variants' => '{"Size: Large (L-1)":"L-1"}']);
        DB::table('orders')->insert($overrides + ['id' => 1, 'orderId' => 'MSM0001']);
        DB::table('order_details')->insert(['order_id' => 1, 'product_id' => 1, 'qty' => 2, 'price' => 500, 'size' => 'Size: Large (L-1)']);
    }

    public function test_settings_require_super_admin_and_encrypt_credentials_without_sending_any_order(): void
    {
        Http::fake();
        $path = '/admin/dropshipping/settings';
        $payload = ['host' => NittozSetting::DEFAULT_HOST, 'nittoz_app_key' => 'example-key', 'nittoz_app_secret' => 'example-secret', 'nittoz_username' => 'example-user'];
        $this->withSession(['id' => 2])->postJson($path, $payload)->assertForbidden();
        $this->withSession(['id' => 1])->post($path, $payload)->assertRedirect($path);
        $this->assertStringNotContainsString('example-secret', DB::table('nittoz_settings')->value('credentials'));
        $this->assertSame('example-secret', NittozSetting::findOrFail(1)->credentials['App-Secret']);
        $this->postJson($path, ['host' => 'dropshipper.nittoz.com.evil.test'] + $payload)->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_catalog_reads_are_public_and_variant_options_use_the_documented_sku(): void
    {
        $variant = ['has_variants' => true, 'variants' => [['name' => 'Size', 'values' => [['key' => 'Large', 'sku' => 'L-1']]]]];
        Http::fake([self::BASE . 'products/1024' => Http::response(['success' => true, 'data' => ['product' => $variant]])]);
        $data = app(NittozClient::class)->catalog(NittozSetting::DEFAULT_HOST, 'products/1024');
        $this->assertSame(['Size: Large (L-1)' => 'L-1'], \App\Http\Controllers\Admin\NittozController::variantMap($data['product']));
        Http::assertSent(fn (Request $request) => !$request->hasHeader('App-Key') && $request->method() === 'GET');
    }

    public function test_catalogue_filter_validates_and_forwards_category_and_subcategory_selections(): void
    {
        Http::fake([
            self::BASE.'products?*' => Http::response(['success' => true, 'data' => [
                'products' => [['id' => 1024, 'name' => 'Smart watch', 'category' => 'Smart Gadgets']],
            ]]),
            self::BASE.'categories' => Http::response(['success' => true, 'data' => []]),
            '*' => Http::response([], 404),
        ]);

        foreach (['category:52' => ['category_id' => '52'], 'subcategory:61' => ['subcategory_id' => '61']] as $value => $filter) {
            $request = \Illuminate\Http\Request::create('/admin/dropshipping/catalogue', 'GET', [
                'catalogue_category' => $value, 'search' => null, 'in_stock' => null, 'page' => '2',
            ]);
            $view = app(NittozController::class)->index($request, app(NittozClient::class));
            $this->assertNull($view->getData()['error']);
            $this->assertSame($filter, $view->getData()['catalogueFilters']);
            $this->assertSame([1024], $view->getData()['products']->pluck('id')->all());
            Http::assertSent(function (Request $request) use ($filter) {
                parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);
                return $query == $filter + ['page' => '2', 'per_page' => '24'];
            });
        }
        $this->withSession(['id' => 1])->getJson('/admin/dropshipping/catalogue?catalogue_category=invalid%3A52')
            ->assertUnprocessable()->assertJsonValidationErrors('catalogue_category');
        Http::assertSentCount(4);
    }

    public function test_manual_transfer_sends_exact_supplier_id_and_unit_price_once(): void
    {
        $this->order(['pathao_special_note' => 'Please ring the bell.']);
        $this->settings();
        Http::fake([self::BASE . 'place-order' => Http::response(['status' => true, 'invoice' => 'MSM0001', 'deducted' => 60])]);
        $url = '/admin/dropshipping/orders/1/transfer';
        $this->withSession(['id' => 2])->postJson($url)->assertForbidden();
        $this->withoutExceptionHandling()->withSession(['id' => 1])->from('/all-orders')->post($url)->assertRedirect('/all-orders')->assertSessionHas('nittozTransfer.ok', true);
        $this->post($url)->assertSessionHas('nittozTransfer.ok', false);
        Http::assertSentCount(1);
        [$request] = Http::recorded()->first();
        $this->assertSame(self::BASE . 'place-order', $request->url());
        $this->assertTrue($request->hasHeader('App-Secret', 'example-secret'));
        $this->assertEquals(['id' => 1024, 'qty' => 2, 'price' => 500, 'variant_sku' => 'L-1'], $request['products'][0]);
        $this->assertEquals(1060, $request['price']);
        $this->assertSame('Please ring the bell.', $request['special_notes']);
        $this->assertDatabaseHas('orders', ['id' => 1, 'order_status' => 'transferred', 'is_transferred' => 1]);
        $this->assertDatabaseHas('nittoz_transfers', ['order_id' => 1, 'state' => 'sent', 'deducted' => 60]);
    }

    private function createEditViewTables(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('status')->default(true);
            $table->integer('priority')->default(0);
        });
        foreach (['add_pages', 'privacy_policies', 'terms_conditions', 'refund_policies', 'payment_policies', 'abouts', 'google_facebook_codes', 'general_settings', 'users', 'districts', 'sub_districts'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->boolean('status')->default(true);
            });
        }
    }

    public function test_transfer_page_renders_prefilled_unit_price_and_correct_totals(): void
    {
        $this->createEditViewTables();
        $this->order(['discount' => 10, 'price' => 1050]);
        $this->withoutExceptionHandling()->withSession(['id' => 1, 'name' => 'admin'])->get('/dropshipping-order/view/1')
            ->assertOk()->assertSee('Transfer to Nittoz')->assertSee('name="nittoz_unit_prices[1]"', false)
            ->assertSee('id="sub_total" value="1000"', false)->assertSee('value="1050"', false)
            ->assertSee('action="/admin/dropshipping/orders/1/update"', false)
            ->assertSee('form="nittoz-transfer-form"', false)
            ->assertDontSee('@php')->assertDontSee('@endif')->assertDontSee('onblur="productQty', false)
            ->assertDontSee('name="regular_price"', false);
    }

    public function test_update_persists_edits_without_contacting_nittoz_then_transfer_sends_the_saved_order(): void
    {
        $this->createEditViewTables();
        $this->order(['pathao_special_note' => 'Old note', 'discount' => 15]);
        DB::table('order_details')->insert(['id' => 2, 'order_id' => 1, 'product_id' => 1, 'qty' => 1, 'price' => 500, 'size' => 'Size: Large (L-1)']);
        $this->settings();
        Http::fake([self::BASE . 'place-order' => function ($request) {
            $this->assertSame('ডেলিভারির আগে ফোন করবেন।', $request['special_notes']);
            $this->assertEquals([475.25, 380], array_column($request['products'], 'price'));
            $this->assertSame([3, 1], array_column($request['products'], 'qty'));
            $this->assertSame('Updated buyer', $request['customer_name']);
            $this->assertSame('01800000000', $request['customer_phone']);
            $this->assertSame('Updated delivery address', $request['customer_address']);
            $this->assertSame('COD', $request['delivery_charge_type']);
            $this->assertEquals(90, $request['delivery_cost']);
            $this->assertEquals(25.25, $request['discount']);
            $this->assertEquals(1870.50, $request['price']);
            return Http::response(['status' => true, 'invoice' => 'MSM0001', 'deducted' => 60]);
        }]);

        $this->withSession(['id' => 2])->postJson('/admin/dropshipping/orders/1/update')->assertForbidden();
        $this->withSession(['id' => 1, 'name' => 'admin'])->from('/dropshipping-order/view/1')->post('/admin/dropshipping/orders/1/update', [
            'nittoz_unit_prices' => [1 => '475.25', 2 => '380'],
            'nittoz_quantities' => [1 => '3', 2 => '1'],
            'nittoz_sizes' => [1 => 'Size: Large (L-1)', 2 => 'Size: Large (L-1)'],
            'name' => 'Updated buyer', 'phone' => '01800000000', 'address' => 'Updated delivery address',
            'delivery_charge_type' => 'COD',
            'area' => '90',
            'discount' => '25.25',
            'pathao_special_note' => 'ডেলিভারির আগে ফোন করবেন।',
            'total_price' => '1', // never use a browser-supplied COD total
        ])->assertRedirect('/dropshipping-order/view/1')->assertSessionHas('nittozTransfer.ok', true);

        Http::assertNothingSent();
        $this->assertDatabaseHas('orders', ['id' => 1, 'qty' => 4, 'area' => 90, 'discount' => 25.25, 'price' => 1870.50,
            'pathao_special_note' => 'ডেলিভারির আগে ফোন করবেন।', 'order_status' => 'pending']);
        $this->get('/dropshipping-order/view/1')->assertOk()->assertSee('value="475.25"', false)
            ->assertSee('value="1870.5"', false)->assertSee('ডেলিভারির আগে ফোন করবেন।');
        $this->post('/admin/dropshipping/orders/1/transfer')->assertSessionHas('nittozTransfer.ok', true);
        Http::assertSentCount(1);
        $this->assertDatabaseHas('order_details', ['id' => 1, 'price' => 475.25]);
        $this->assertDatabaseHas('order_details', ['id' => 2, 'price' => 380]);
        $this->assertDatabaseHas('orders', ['id' => 1, 'order_status' => 'transferred']);
    }

    public function test_update_rejects_wrong_item_ids_and_invalid_prices_without_saving_the_note(): void
    {
        $this->order(['pathao_special_note' => 'Keep this']);
        $this->settings();
        Http::fake();
        $url = '/admin/dropshipping/orders/1/update';
        $fields = ['name' => 'Buyer', 'phone' => '01700000000', 'address' => 'Test delivery address', 'area' => 60];

        $this->withSession(['id' => 1])->from('/all-orders')->post($url, [
            'nittoz_unit_prices' => [99 => '450'], 'pathao_special_note' => 'Do not save this',
        ] + $fields)->assertSessionHasErrors('order');
        $this->postJson($url, ['nittoz_unit_prices' => [1 => '450.555']] + $fields)
            ->assertUnprocessable()->assertJsonValidationErrors('nittoz_unit_prices.1');

        Http::assertNothingSent();
        $this->assertDatabaseHas('orders', ['id' => 1, 'price' => 1060, 'pathao_special_note' => 'Keep this']);
        $this->assertDatabaseHas('order_details', ['id' => 1, 'price' => 500]);
        $this->assertDatabaseCount('nittoz_transfers', 0);
    }

    public function test_import_creates_only_one_inactive_product_with_the_supplier_sku(): void
    {
        DB::table('categories')->insert(['id' => 1, 'name' => 'Test category']);
        Http::fake([self::BASE . 'products/1024' => Http::response(['success' => true, 'data' => ['product' => [
            'id' => 1024, 'wholesale_price' => 350, 'has_variants' => true,
            'inventory' => ['stock' => 8, 'sku' => 'ITEM-1'],
            'variants' => [['name' => 'Size', 'values' => [['key' => 'Large', 'sku' => 'L-1']]]],
        ]]])]);
        $directory = sys_get_temp_dir().'/nittoz-test-'.bin2hex(random_bytes(8));
        $this->app->instance('path.public', $directory);
        try {
            $image = UploadedFile::fake()->createWithContent('cover.png', base64_decode(self::PNG));
            $path = '/admin/dropshipping/products/1024/import';
            $this->withoutExceptionHandling()->withSession(['id' => 1])->post($path, [
                'name' => 'Imported product', 'cat_id' => 1, 'price' => 520, 'image' => $image,
            ])->assertSessionHasNoErrors()->assertRedirect();
            $local = DB::table('products')->first();
            $edit = route('products.edit', ['id' => $local->id, 'slug' => $local->slug]);
            $this->post($path)->assertRedirect($edit);
            $this->get('/admin/dropshipping/products/1024')->assertRedirect($edit);
            $this->assertDatabaseCount('products', 1);
            $this->assertDatabaseHas('products', ['b_product_id' => 1024, 'status' => 0, 'qty' => 8, 'regular_price' => 520]);
            $this->assertDatabaseHas('product_sizes', ['product_id' => 1, 'size' => 'Size: Large (L-1)']);
            $this->assertFileExists($directory.'/product/images/'.DB::table('products')->value('image'));
            Http::assertSentCount(1);
        } finally {
            if (is_dir($directory)) {
                \Illuminate\Support\Facades\File::deleteDirectory($directory);
            }
        }
    }

    public function test_bulk_import_copies_all_distinct_images_and_skips_already_imported_products(): void
    {
        DB::table('categories')->insert(['id' => 1, 'name' => 'Test category']);
        $media = 'https://nittoz.com/uploads/all/';
        $product = ['id' => 1024, 'name' => 'Nittoz product', 'regular_price' => 520, 'thumbnail' => $media.'cover.png',
            'images' => [$media.'gallery.png', $media.'cover.png'], 'has_variants' => true,
            'variants' => [['name' => 'Size', 'values' => [['key' => 'Large', 'sku' => 'L-1', 'regular_price' => 590, 'image' => $media.'variant.png']]]]];
        Http::fake([
            self::BASE.'products?*&page=1&*' => Http::response(['success' => true, 'data' => ['products' => [['id' => 1024]], 'pagination' => ['current_page' => 1, 'has_more' => true]]]),
            self::BASE.'products?*&page=2&*' => Http::response(['success' => true, 'data' => ['products' => [], 'pagination' => ['current_page' => 2, 'has_more' => false]]]),
            self::BASE.'products/1024' => Http::response(['success' => true, 'data' => ['product' => $product]]),
            $media.'*' => fn () => Http::response(base64_decode(self::PNG)),
        ]);
        $directory = sys_get_temp_dir().'/nittoz-test-'.bin2hex(random_bytes(8));
        $this->app->instance('path.public', $directory);
        try {
            $path = '/admin/dropshipping/catalogue/import-all';
            $this->withSession(['id' => 2])->postJson($path, ['cat_id' => 1, 'page' => 1])->assertForbidden();
            $filters = ['category_id' => 17, 'search' => 'Nittoz', 'in_stock' => 'false'];
            $this->withSession(['id' => 1])->postJson($path, ['cat_id' => 1, 'page' => 1, 'product_id' => 1024])->assertUnprocessable();
            $this->postJson($path, ['cat_id' => 1, 'page' => 1, 'filters' => ['per_page' => 99]])->assertUnprocessable();
            $this->withoutExceptionHandling()->postJson($path, ['cat_id' => 1, 'page' => 1, 'filters' => $filters])->assertOk()->assertJson(['status' => 'imported', 'next' => 2]);
            $this->postJson($path, ['cat_id' => 1, 'product_id' => 1024])->assertOk()->assertJson(['status' => 'skipped', 'next' => null]);
            $this->postJson($path, ['cat_id' => 1, 'page' => 2, 'filters' => $filters])->assertOk()->assertJson(['status' => 'empty', 'next' => null]);
            Http::assertSentCount(6);
            foreach ([1, 2] as $page) {
                Http::assertSent(function (Request $request) use ($page) {
                    parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);
                    return $query === ['per_page' => '1', 'page' => (string) $page, 'category_id' => '17', 'search' => 'Nittoz', 'in_stock' => 'false'];
                });
            }
            $this->assertDatabaseCount('products', 1);
            $this->assertDatabaseHas('products', ['status' => 0, 'regular_price' => 520]);
            $this->assertSame(590.0, NittozVariantPrices::price(NittozVariantPrices::forProduct(Product::first())['Size: Large (L-1)']));
            $this->assertDatabaseCount('product_images', 2);
            foreach (DB::table('product_images')->pluck('gallery_image') as $name) $this->assertFileExists($directory.'/galleryImage/'.$name);
        } finally {
            if (is_dir($directory)) \Illuminate\Support\Facades\File::deleteDirectory($directory);
        }
    }

    public function test_admin_can_edit_variant_prices_without_changing_supplier_skus_and_checkout_uses_saved_prices(): void
    {
        $this->order(); // Legacy label-to-SKU mapping.
        DB::table('categories')->insert(['id' => 1, 'name' => 'Test category']);
        DB::table('products')->where('id', 1)->update(['status' => 1, 'is_variable' => 1, 'regular_price' => 520]);
        $large = 'Size: Large (L-1)';
        $small = 'Size: Small (S-1)';
        $product = Product::findOrFail(1);
        foreach ([$large, $small] as $size) $product->sizes()->create(['size' => $size]);
        $this->assertSame(520.0, CartProductRules::validate($product, null, $large));
        DB::table('nittoz_products')->where('product_id', 1)->update(['variants' => json_encode([$large => 'L-1', $small => 'S-1'])]);
        $largeKey = NittozVariantPrices::key($large);
        $smallKey = NittozVariantPrices::key($small);
        $fields = ['name' => 'Test product', 'cat_id' => 1, 'qty' => 5, 'regular_price' => 520, 'product_type' => 'feature', 'long_description' => 'Test description'];

        $this->withSession(['id' => 1])->postJson('/products/update/1', $fields + ['nittoz_variant_prices' => [$largeKey => -5]])->assertUnprocessable();
        $this->postJson('/products/update/1', $fields + ['nittoz_variant_prices' => ['unexpected' => 100]])->assertUnprocessable();
        $this->post('/products/update/1', $fields + ['nittoz_variant_prices' => [$largeKey => '610.50', $smallKey => '480']])->assertRedirect();
        $product = Product::findOrFail(1);
        $variants = NittozVariantPrices::forProduct($product);
        $this->assertSame('L-1', NittozVariantPrices::sku($variants[$large]));
        $this->assertSame('S-1', NittozVariantPrices::sku($variants[$small]));
        $this->assertSame(610.5, CartProductRules::validate($product, null, $large));
        $this->assertSame(480.0, CartProductRules::validate($product, null, $small));
        $this->getJson('/api/product/details/test-product')->assertOk()->assertJsonPath('data.product.nittoz_variant_prices', [$large => 610.5, $small => 480]);

        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->string('cart_token');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('qty');
            $table->decimal('price');
            $table->string('size');
        });
        $token = str_repeat('a', 64);
        DB::table('carts')->insert(['cart_token' => $token, 'product_id' => 1, 'qty' => 2, 'price' => 520, 'size' => $large]);
        $this->getJson('/api/get-cart-products', ['X-Cart-Token' => $token])->assertOk()
            ->assertJsonPath('data.carts.0.price', 610.5)->assertJsonPath('data.subTotal', 1221);
        $this->assertDatabaseHas('carts', ['price' => 520]);

        $this->post('/products/update/1', $fields + ['nittoz_variant_prices' => [$smallKey => '']])->assertRedirect();
        $this->assertSame(520.0, CartProductRules::validate($product, null, $small));
        $this->assertSame(610.5, CartProductRules::validate($product, null, $large));
        $this->expectException(DomainException::class);
        CartProductRules::validate($product, null, 'not-a-variant');
    }

    public function test_selected_bulk_import_fetches_only_the_supplied_product_and_uses_the_local_category(): void
    {
        DB::table('categories')->insert([['id' => 1, 'name' => 'Other'], ['id' => 2, 'name' => 'Destination']]);
        $image = 'https://nittoz.com/uploads/cover.png';
        Http::fake([
            self::BASE.'products/1024' => Http::response(['success' => true, 'data' => ['product' => [
                'id' => 1024, 'name' => 'Selected product', 'regular_price' => 520, 'thumbnail' => $image,
            ]]]),
            $image => Http::response(base64_decode(self::PNG)),
            '*' => Http::response([], 404),
        ]);
        $directory = sys_get_temp_dir().'/nittoz-test-'.bin2hex(random_bytes(8));
        $this->app->instance('path.public', $directory);
        try {
            $this->withSession(['id' => 1])->postJson('/admin/dropshipping/catalogue/import-all', ['cat_id' => 2, 'product_id' => 1024])
                ->assertOk()->assertJson(['status' => 'imported', 'id' => 1024, 'next' => null]);
            $this->assertDatabaseCount('products', 1);
            $this->assertDatabaseHas('products', ['cat_id' => 2, 'b_product_id' => 1024, 'status' => 0]);
            $this->assertFileExists($directory.'/product/images/'.DB::table('products')->value('image'));
            Http::assertSentCount(2);
        } finally {
            if (is_dir($directory)) \Illuminate\Support\Facades\File::deleteDirectory($directory);
        }
    }

    public function test_missing_supplier_gallery_image_does_not_leave_a_partial_draft(): void
    {
        $directory = sys_get_temp_dir().'/nittoz-test-'.bin2hex(random_bytes(8));
        $this->app->instance('path.public', $directory);
        $media = 'https://nittoz.com/uploads/all/';
        Http::fake([$media.'cover.png' => Http::response(base64_decode(self::PNG)), $media.'missing.png' => Http::response('', 404)]);
        try {
            try {
                app(\App\Services\NittozImporter::class)->save(NittozSetting::DEFAULT_HOST, 1024, [
                    'name' => 'Incomplete', 'regular_price' => 500, 'thumbnail' => $media.'cover.png', 'images' => [$media.'missing.png'],
                ], ['cat_id' => 1], []);
                $this->fail('Expected the failed image to stop the import.');
            } catch (DomainException $e) {
                $this->assertStringContainsString('No partial draft', $e->getMessage());
            }
            $this->assertDatabaseCount('products', 0);
            $this->assertDatabaseCount('nittoz_products', 0);
            $this->assertSame([], glob($directory.'/product/images/*'));
        } finally {
            if (is_dir($directory)) \Illuminate\Support\Facades\File::deleteDirectory($directory);
        }
    }

    public function test_free_delivery_transfer_does_not_change_cod_or_send_a_request(): void
    {
        $this->order(['discount' => 10, 'price' => 1050]);
        Http::fake();
        $this->settings();
        $this->withoutExceptionHandling()->withSession(['id' => 1])->from('/all-orders')->post('/admin/dropshipping/orders/1/update', [
            'name' => 'Buyer', 'phone' => '01700000000', 'address' => 'Test delivery address',
            'nittoz_unit_prices' => [1 => '500'], 'area' => '0', 'discount' => '',
        ])->assertSessionHas('nittozTransfer.ok', true);
        $this->post('/admin/dropshipping/orders/1/transfer')->assertSessionHas('nittozTransfer.ok', false);
        Http::assertNothingSent();
        $this->assertDatabaseHas('orders', ['id' => 1, 'price' => 1000, 'area' => 0, 'discount' => null, 'order_status' => 'pending']);
    }

    public function test_transfer_accepts_simple_product_placeholders_but_not_unsaved_edits(): void
    {
        $this->order();
        DB::table('order_details')->update(['size' => 'No size', 'color' => 'No Color']);
        DB::table('nittoz_products')->update(['variants' => '[]']);
        $this->settings();
        Http::fake([self::BASE . 'place-order' => function ($request) {
            $this->assertEquals(['id' => 1024, 'qty' => 2, 'price' => 500], $request['products'][0]);
            return Http::response(['status' => true, 'invoice' => 'MSM0001']);
        }]);
        $url = '/admin/dropshipping/orders/1/transfer';
        $this->withSession(['id' => 1])->from('/all-orders')->post($url, ['discount' => 15])->assertSessionHasErrors('order');
        Http::assertNothingSent();
        $this->post($url)->assertSessionHas('nittozTransfer.ok', true);
        Http::assertSentCount(1);
    }

    public function test_discount_cannot_exceed_cod_before_discount(): void
    {
        $this->order(['discount' => 10, 'price' => 1050]);
        $this->settings();
        Http::fake();

        $this->withSession(['id' => 1])->from('/all-orders')->post('/admin/dropshipping/orders/1/update', [
            'discount' => '1060.01', 'nittoz_unit_prices' => [1 => '500'], 'area' => 60,
            'name' => 'Buyer', 'phone' => '01700000000', 'address' => 'Test delivery address',
        ])->assertRedirect('/all-orders')->assertSessionHasErrors('order');

        Http::assertNothingSent();
        $this->assertDatabaseHas('orders', ['id' => 1, 'price' => 1050, 'discount' => 10, 'order_status' => 'pending']);
    }

    public function test_ambiguous_response_never_reposts_the_invoice_automatically(): void
    {
        $this->order();
        $setting = $this->settings();
        Http::fake([self::BASE . 'place-order' => Http::response([], 503)]);
        for ($i = 0; $i < 2; $i++) {
            try {
                app(NittozTransfer::class)->send($setting, 1);
                $this->fail('An unconfirmed transfer must not report success.');
            } catch (DomainException) {
                $this->assertDatabaseHas('nittoz_transfers', ['order_id' => 1, 'state' => 'unconfirmed']);
            }
        }
        Http::assertSentCount(1);
    }

    public function test_rejected_credentials_can_be_corrected_and_simple_items_do_not_send_variant_sku(): void
    {
        $this->order();
        DB::table('nittoz_products')->update(['variants' => '[]']);
        DB::table('order_details')->update(['size' => null]);
        $setting = $this->settings();
        Http::fake([self::BASE . 'place-order' => Http::sequence()->push(['message' => 'Invalid credentials'], 401)
            ->push(['status' => true, 'invoice' => 'MSM0001', 'deducted' => 60])]);
        $url = '/admin/dropshipping/orders/1/transfer';
        $this->withSession(['id' => 1])->from('/all-orders')->post($url)->assertSessionHas('nittozTransfer.ok', false);
        $this->assertDatabaseHas('nittoz_transfers', ['invoice' => 'MSM0001', 'state' => 'rejected']);
        $setting->credentials = array_replace($setting->credentials, ['App-Secret' => 'new-secret']);
        $setting->save();
        $this->post($url)->assertSessionHas('nittozTransfer.ok', true);
        [$request] = Http::recorded()->last();
        $this->assertTrue($request->hasHeader('App-Secret', 'new-secret'));
        $this->assertArrayNotHasKey('variant_sku', $request['products'][0]);
        $this->assertSame('MSM0001', $request['invoice_number']);
    }
}
