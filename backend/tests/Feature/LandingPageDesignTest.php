<?php

namespace Tests\Feature;

use App\Models\LandingPage;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\LandingDescription;
use App\Http\Controllers\Admin\LandingPageController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LandingPageDesignTest extends TestCase
{
    public function test_minimal_storefront_renders_product_gallery_video_and_shared_checkout(): void
    {
        $html = $this->renderDesign('storefront_minimal');

        $this->assertStringContainsString('id="sfSearch"', $html);
        $this->assertStringContainsString('MSM-TEST', $html);
        $this->assertStringContainsString('৳380.00', $html);
        $this->assertStringContainsString('−31%', $html);
        $this->assertSame(2, substr_count($html, 'data-sf-photo='));
        $this->assertStringContainsString('youtube-nocookie.com/embed/dQw4w9WgXcQ', $html);
        $this->assertStringContainsString('<li><strong>সহজ ব্যবহার</strong></li>', $html);
        $this->assertStringContainsString('id="sfAddToCart" class="sf-action sf-outline" disabled', $html);
        $this->assertStringContainsString('/api/product/add-to-cart/370', str_replace('\\/', '/', $html));
        $this->assertStringContainsString('masemart_guest_cart_token', $html);
        $this->assertStringContainsString('isPreview || !validatedQuote', $html);
        $this->assertSame(1, substr_count($html, 'id="landingOrderForm"'));
        $this->assertSame(1, substr_count($html, 'id="heroQty"'));
    }

    public function test_existing_designs_keep_the_existing_hero_and_checkout(): void
    {
        foreach (['premium_dark', 'modern_clean', 'flash_sale'] as $template) {
            $html = $this->renderDesign($template);

            $this->assertStringContainsString('class="hero-media card"', $html);
            $this->assertStringContainsString('id="landingOrderForm"', $html);
            $this->assertStringNotContainsString('id="sfAddToCart"', $html);
        }
    }

    public function test_storefront_mobile_header_links_to_the_top_and_existing_order_form(): void
    {
        $html = $this->renderDesign('storefront_minimal');

        $this->assertStringContainsString('class="sf-brand sf-brand-home" href="' . url('/') . '"', $html);
        $this->assertStringContainsString('class="sf-brand sf-brand-top" href="#landing-top"', $html);
        $this->assertSame(1, substr_count($html, 'id="landing-top"'));
        $this->assertMatchesRegularExpression('/class="btn mobile-order-cta sf-header-order" id="sfHeaderOrder" href="#order-form">\s*অর্ডার করুন\s*<\/a>/u', $html);
        $this->assertStringContainsString('id="mobileOrderBar"', $html);
        $this->assertMatchesRegularExpression('/href="#order-form" class="btn mobile-order-cta">\s*অর্ডার করুন\s*<\/a>/u', $html);
        $this->assertSame(1, substr_count($html, 'id="order-form"'));
        $this->assertStringNotContainsString('id="sfHeaderOrder"', $this->renderDesign('neon_tech'));
    }

    public function test_all_designs_require_an_explicit_delivery_area_selection(): void
    {
        foreach (['premium_dark', 'modern_clean', 'flash_sale', 'storefront_minimal', 'neon_tech'] as $template) {
            $html = $this->renderDesign($template);

            $this->assertStringContainsString('<fieldset id="deliveryArea"', $html);
            $this->assertSame(2, preg_match_all('/<input\b[^>]*name="delivery_area"[^>]*>/', $html, $matches));
            foreach (['60', '120'] as $index => $charge) {
                $input = $matches[0][$index];
                $this->assertStringContainsString('type="radio"', $input);
                $this->assertStringContainsString('value="' . $charge . '"', $input);
                $this->assertStringContainsString('required', $input);
                $this->assertStringNotContainsString('checked', $input);
            }
            $this->assertStringContainsString('id="summaryDelivery">—', $html);
        }
    }

    public function test_landing_designs_do_not_render_the_storefront_back_to_top_button(): void
    {
        foreach (['premium_dark', 'modern_clean', 'flash_sale', 'storefront_minimal', 'neon_tech'] as $template) {
            $html = $this->renderDesign($template);

            $this->assertStringNotContainsString('aria-label="Go to top"', $html);
            $this->assertStringNotContainsString('storefront-back-to-top', $html);
        }
    }

    public function test_neon_tech_renders_real_product_details_and_one_shared_checkout(): void
    {
        $html = $this->renderDesign('neon_tech');

        $this->assertStringContainsString('class="neon-landing"', $html);
        $this->assertStringContainsString('id="neonTitle">Finger Massage Roller', $html);
        $this->assertStringContainsString('Built for everyday use', $html);
        $this->assertStringContainsString('Compact design', $html);
        $this->assertStringContainsString('<dt>Color</dt><dd>Purple</dd>', $html);
        $this->assertStringContainsString('roller-side.jpg', $html);
        $this->assertStringContainsString('<li><strong>সহজ ব্যবহার</strong></li>', $html);
        foreach (['landingOrderForm', 'heroQty', 'heroPrice', 'quoteStatus', 'summaryTotal'] as $id) {
            $this->assertSame(1, substr_count($html, 'id="' . $id . '"'));
        }
        $this->assertStringNotContainsString('S10 MAX', $html);
    }

    public function test_neon_specifications_are_validated_and_preserve_other_page_sections(): void
    {
        Schema::create('products', fn (Blueprint $table) => $table->id());
        Schema::create('landing_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug');
        });
        DB::table('products')->insert(['id' => 370]);
        $page = new LandingPage(['sections' => ['custom' => ['keep' => true]]]);
        $request = Request::create('/test', 'POST', [
            'product_id' => 370, 'title' => 'Finger Roller', 'slug' => 'finger-roller',
            'template' => 'neon_tech', 'specifications_text' => " Color | Purple \nWithout a value\n",
            'delivery_mode' => 'free', 'free_delivery_unit_price' => '299.50',
            'delivery_note' => "  পৌঁছানোর আগে ফোন করা হবে।\nমোবাইল চালু রাখুন।  ",
        ]);

        $validatedData = new \ReflectionMethod(LandingPageController::class, 'validatedData');
        $data = $validatedData->invoke(new LandingPageController(), $request, null, $page);

        $this->assertSame('neon_tech', $data['template']);
        $this->assertSame([
            'custom' => ['keep' => true],
            'checkout' => [
                'delivery_mode' => 'free', 'unit_price' => 299.50,
                'delivery_note' => "পৌঁছানোর আগে ফোন করা হবে।\nমোবাইল চালু রাখুন।",
            ],
            'specifications' => [['title' => 'Color', 'description' => 'Purple']],
        ], $data['sections']);
        $this->assertArrayNotHasKey('specifications_text', $data);
        $this->assertArrayNotHasKey('delivery_mode', $data);
        $this->assertArrayNotHasKey('free_delivery_unit_price', $data);
        $this->assertArrayNotHasKey('delivery_note', $data);

        $page->fill($data);
        $request->merge(['delivery_mode' => 'standard', 'delivery_note' => null]);
        $updated = $validatedData->invoke(new LandingPageController(), $request, null, $page);
        $this->assertSame(['delivery_mode' => 'standard', 'unit_price' => null], $updated['sections']['checkout']);
        $this->assertSame($data['sections']['specifications'], $updated['sections']['specifications']);

        $request->request->remove('delivery_mode');
        $updated = $validatedData->invoke(new LandingPageController(), $request, null, $page);
        $this->assertSame(['delivery_mode' => 'free', 'unit_price' => 299.50], $updated['sections']['checkout']);
    }

    public function test_every_checkout_renders_one_order_button_and_a_hidden_ad_preference(): void
    {
        foreach (['premium_dark', 'modern_clean', 'flash_sale', 'storefront_minimal', 'neon_tech'] as $template) {
            $html = $this->renderDesign($template, [
                'sections' => ['checkout' => ['delivery_note' => "পৌঁছানোর আগে ফোন করা হবে।\n<b>ঠিকানা মিলিয়ে নিন।</b>"]],
            ], false);

            $this->assertStringNotContainsString('agreeTerms', $html);
            $this->assertStringNotContainsString('type="checkbox" name="meta_ads_consent"', $html);
            $this->assertSame(1, preg_match('/<form id="landingOrderForm"[^>]*>(.*?)<\/form>/s', $html, $orderForm));
            $this->assertSame(1, substr_count($orderForm[1], 'type="submit"'));
            $this->assertStringContainsString('type="submit" class="btn" id="placeOrderButton"', $html);
            $this->assertStringNotContainsString('বিজ্ঞাপন পরিমাপ', $orderForm[1]);
            $this->assertStringNotContainsString('landing-ad-consent', $html);
            $this->assertStringNotContainsString('meta_ads_consent', $html);
            $this->assertStringContainsString('meta_ad_visit: adVisit', $html);
            $this->assertStringNotContainsString('purchase_event_id', $html);
            $this->assertDoesNotMatchRegularExpression('/\bevent\s*:\s*[\x27\"]purchase[\x27\"]|fbq\([^\n]*[\x27\"]Purchase[\x27\"]/', $html);
            $this->assertStringContainsString('class="delivery-note"', $html);
            $this->assertStringContainsString("পৌঁছানোর আগে ফোন করা হবে।\n&lt;b&gt;ঠিকানা মিলিয়ে নিন।&lt;/b&gt;", $html);
            $this->assertTrue(strpos($html, 'class="delivery-note"') < strpos($html, 'id="placeOrderButton"'));
            $this->assertStringNotContainsString('class="delivery-note"', $this->renderDesign($template));
        }
    }

    public function test_free_delivery_checkout_renders_in_all_templates(): void
    {
        foreach (['premium_dark', 'modern_clean', 'flash_sale', 'storefront_minimal', 'neon_tech'] as $template) {
            $html = $this->renderDesign($template, [
                'sections' => ['checkout' => ['delivery_mode' => 'free', 'unit_price' => 299.50]],
            ]);

            $this->assertStringContainsString('ফ্রি ডেলিভারি — কোনো ডেলিভারি চার্জ নেই', $html);
            $this->assertStringContainsString('৳299.50', $html);
            $this->assertStringContainsString('id="summaryDelivery">ফ্রি (৳০)', $html);
            $this->assertStringNotContainsString('name="delivery_area"', $html);
            $this->assertStringNotContainsString('id="sfAddToCart"', $html);
        }
    }

    public function test_neon_hero_prioritizes_product_and_order_before_the_video(): void
    {
        $headline = 'সারাদিনের কাজের পর ক্লান্ত আঙুল ও হাতের তালুতে ফিরিয়ে আনুন আরামের অনুভূতি। প্রতিদিন সহজে ব্যবহার করুন।';
        $html = $this->renderDesign('neon_tech', ['headline' => $headline, 'hero_media_type' => 'video']);

        $this->assertStringContainsString('id="neonTitle">Finger Massage Roller</h1>', $html);
        $this->assertStringContainsString('class="neon-lead">' . $headline . '</p>', $html);
        $this->assertStringContainsString('class="neon-intro">Built for everyday use</p>', $html);
        $this->assertStringContainsString('class="neon-video-cover" data-landing-video href="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertTrue(strpos($html, 'id="heroPrice"') < strpos($html, 'class="neon-video-cover"'));
        $this->assertTrue(strpos($html, 'class="neon-video-cover"') < strpos($html, 'class="neon-lead"'));
        $this->assertStringContainsString('id="neonTitle">Compact roller</h1>', $this->renderDesign('neon_tech', ['headline' => 'Compact roller']));
    }

    public function test_every_design_uses_one_autoplay_player_only_if_a_video_is_configured(): void
    {
        foreach (['premium_dark', 'modern_clean', 'flash_sale', 'storefront_minimal', 'neon_tech'] as $template) {
            foreach (['image', 'video'] as $media) {
                $html = $this->renderDesign($template, ['hero_media_type' => $media]);

                $this->assertSame(1, substr_count($html, 'data-landing-video href='));
                $this->assertStringContainsString("url.searchParams.set('autoplay', '1')", $html);
                $this->assertStringNotContainsString("url.searchParams.set('mute'", $html);
                $this->assertStringContainsString("url.searchParams.set('playsinline', '1')", $html);
                $this->assertStringContainsString("url.searchParams.set('enablejsapi', '1')", $html);
                $this->assertStringContainsString('onAutoplayBlocked()', $html);
                $this->assertStringContainsString('সাউন্ডসহ ভিডিও চালান', $html);
                $this->assertStringNotContainsString('<iframe', $html);
            }

            $withoutVideo = $this->renderDesign($template, ['video_url' => null, 'hero_media_type' => 'video']);
            $this->assertStringNotContainsString('data-landing-video', $withoutVideo);
            $this->assertStringNotContainsString('youtube.com/iframe_api', $withoutVideo);
        }
    }

    public function test_description_preserves_formatting_without_attributes_or_active_elements(): void
    {
        $html = LandingDescription::format(
            '<h1 onclick="nope()">পণ্যের বিবরণ</h1><p>Safe &amp; sound</p>' .
            '<script>untrusted()</script><img src="x" onerror="nope()"><a href="javascript:nope()">text</a>'
        );

        $this->assertSame('<h2>পণ্যের বিবরণ</h2><p>Safe &amp; sound</p>text', $html);
        $this->assertSame("<p>Line 1<br>\nLine 2</p>", LandingDescription::format("Line 1\nLine 2"));
    }

    public function test_landing_page_loads_tracking_only_on_the_public_view(): void
    {
        $tracking = ['gtm_id' => 'GTM-TEST', 'meta_pixel_id' => '123456789'];
        $public = $this->renderDesign('modern_clean', [], false, $tracking);
        $preview = $this->renderDesign('modern_clean', [], true, $tracking);

        $this->assertStringContainsString('googletagmanager.com/gtm.js', $public);
        $this->assertStringContainsString('connect.facebook.net/en_US/fbevents.js', $public);
        $this->assertStringNotContainsString('googletagmanager.com/gtm.js', $preview);
        $this->assertStringNotContainsString('connect.facebook.net/en_US/fbevents.js', $preview);
    }

    private function renderDesign(string $template, array $overrides = [], bool $isPreview = true, array $tracking = []): string
    {
        $product = new Product();
        $product->forceFill([
            'id' => 370, 'name' => 'Finger Massage Roller', 'sku' => 'MSM-TEST',
            'image' => 'roller.jpg', 'regular_price' => 550, 'discount_price' => 380,
        ]);
        $product->setRelation('colors', collect());
        $product->setRelation('sizes', collect());
        $product->setRelation('category', null);
        $product->setRelation('productImages', collect([new ProductImage(['gallery_image' => 'roller-side.jpg'])]));

        $landingPage = new LandingPage(array_replace([
            'slug' => 'finger-roller', 'title' => 'Finger Roller', 'template' => $template,
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'description' => '<h2>পণ্যের বিবরণ</h2><ul><li><strong>সহজ ব্যবহার</strong></li></ul>',
            'subtitle' => 'Built for everyday use', 'features_enabled' => true,
            'features' => [['title' => 'Compact design', 'description' => 'Easy to carry']],
            'sections' => ['specifications' => [['title' => 'Color', 'description' => 'Purple']]],
        ], $overrides));

        return view('frontend.landing-pages.show', [
            'landingPage' => $landingPage, 'product' => $product,
            'tracking' => $tracking, 'isPreview' => $isPreview,
        ])->render();
    }
}
