<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use App\Models\GoogleFacebookCode;
use App\Models\GeneralSetting;
use App\Support\Ga4ServerCredentials;
use Illuminate\Http\Request;

class LandingPageController extends Controller
{
    /**
     * Public landing page.
     *
     * Only published pages with active products
     * are available to visitors.
     */
    public function show($slug)
    {
        $landingPage = LandingPage::with([
            'product.productImages',
            'product.colors',
            'product.sizes',
        ])
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $product = $landingPage->product;

        if (!$product || (int) $product->status !== 1) {
            abort(404);
        }

        return view('frontend.landing-pages.show', [
            'landingPage' => $landingPage,
            'product' => $product,
            'isPreview' => false,
            'tracking' => $this->trackingConfig(),
            'storefrontPhone' => $this->storefrontPhone($landingPage),
        ]);
    }

    /**
     * Admin-only preview.
     *
     * Route must be protected with the web
     * and isAdmin middleware.
     */
    public function preview(LandingPage $landingPage)
    {
        $landingPage->load([
            'product.productImages',
            'product.colors',
            'product.sizes',
        ]);

        $product = $landingPage->product;

        if (!$product) {
            abort(404, 'Selected product not found.');
        }

        return view('frontend.landing-pages.show', [
            'landingPage' => $landingPage,
            'product' => $product,
            'isPreview' => true,
            'tracking' => $this->trackingConfig(),
            'storefrontPhone' => $this->storefrontPhone($landingPage),
        ]);
    }

    private function storefrontPhone(LandingPage $landingPage): ?string
    {
        return $landingPage->template === 'storefront_minimal'
            ? GeneralSetting::query()->value('phone')
            : null;
    }

    private function trackingConfig(): array
    {
        $storedGtmId = GoogleFacebookCode::query()
            ->value('gtm_id');

        $gtmId = $storedGtmId
            ?: config('services.tracking.gtm_id');

        $pixelId = config(
            'services.tracking.meta_pixel_id'
        );

        return [
            'gtm_id' => is_string($gtmId) &&
                preg_match('/^GTM-[A-Z0-9]+$/i', $gtmId)
                    ? strtoupper($gtmId)
                    : null,
            'meta_pixel_id' => is_string($pixelId) &&
                preg_match('/^[0-9]{5,25}$/', $pixelId)
                    ? $pixelId
                    : null,
            'ga4_measurement_id' => Ga4ServerCredentials::measurementId(),
        ];
    }
}
