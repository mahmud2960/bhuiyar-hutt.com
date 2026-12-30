<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\About;
use App\Models\Category;
use App\Models\Contact;
use App\Models\GeneralSetting;
use App\Models\GoogleFacebookCode;
use App\Support\Ga4ServerCredentials;
use App\Models\Offer;
use App\Models\OfferProduct;
use App\Models\Payment;
use App\Models\PaymentPolicy;
use App\Models\PrivacyPolicy;
use App\Models\RefundPolicy;
use App\Models\Setting;
use App\Models\TermsCondition;
use App\Support\SiteBrand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class GeneralDataController extends Controller
{
    public function getSettings()
    {
        try {
            $settings = GeneralSetting::first();

            if (!$settings) {
                return response()->json([
                    'error' => true,
                    'message' => 'Settings not found',
                    'generalData' => null
                ], 404);
            }

            $settings->setAttribute('storefront_theme', $settings->activeStorefrontTheme());
            $settings->setAttribute('market_product_actions', $settings->activeMarketProductActions());
            $settings->setAttribute('site_name', trim((string) $settings->site_name) ?: SiteBrand::name());
            $settings->setAttribute('site_url', SiteBrand::url());
            if (filled($settings->logo)) {
                $settings->setAttribute('logo_url', url('setting/'.rawurlencode(basename($settings->logo))));
            }

            $brandingLogoReady = Schema::hasColumn('general_settings', 'branding_logo')
                && Schema::hasColumn('general_settings', 'branding_logo_enabled');
            $brandingLogoFile = filled($settings->getAttribute('branding_logo'))
                ? public_path('setting/branding/'.basename($settings->getAttribute('branding_logo')))
                : null;
            $brandingLogoEnabled = $brandingLogoReady
                && (bool) $settings->getAttribute('branding_logo_enabled')
                && $brandingLogoFile
                && is_file($brandingLogoFile);
            $settings->setAttribute('branding_logo_enabled', $brandingLogoEnabled);
            $settings->setAttribute(
                'branding_logo_url',
                $brandingLogoEnabled
                    ? url('setting/branding/'.rawurlencode(basename($settings->getAttribute('branding_logo'))))
                    : null
            );

            return response()->json([
                'error' => false,
                'message' => 'Settings retrieved successfully',
                'generalData' => $settings
            ], 200)->header('Cache-Control', 'no-store');
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => 'An error occurred while retrieving settings',
                'generalData' => null
            ], 500);
        }
    }

    public function getCategories ()
    {
        try {
            $categories = Category::where('status', 1)->orderBy('priority', 'asc')->with('subcategories')->get();

            if ($categories->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Categories not found',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Categories retrieved successfully',
                'data' => $categories
            ], 200);
        } catch (\Exception $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve categories.',
                'data' => null
            ], 500);
        }
    }

    public function getSliders ()
    {
        try {
            $sliders = Setting::get();

            if ($sliders->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sliders not found',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'sliders retrieved successfully',
                'data' => $sliders
            ], 200);
        } catch (\Exception $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve sliders.',
                'data' => null
            ], 500);
        }
    }

    public function gtm()
    {
        $code = GoogleFacebookCode::first();

        $gtmId = $code->gtm_id
            ?? config('services.tracking.gtm_id');

        return response()->json([
            'gtm' => [
                'gtm_id' => $gtmId ?: null,
                'meta_pixel_id' =>
                    config('services.tracking.meta_pixel_id') ?: null,
                'ga4_measurement_id' => Ga4ServerCredentials::measurementId(),
            ]
        ]);
    }

    public function getOffers ()
    {
        try {
            $offers = Offer::where('is_active', 1)->get();

            if ($offers->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'offers not found',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'offers retrieved successfully',
                'data' => $offers
            ], 200);
        } catch (\Exception $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve offers.',
                'data' => null
            ], 500);
        }
    }

    public function getOfferProducts ($slug)
    {
        try {

            $offer = Offer::where('slug', $slug)->first();
            if($offer == null){
                return response()->json([
                    'success' => false,
                    'message' => 'offer not found',
                    'data' => null
                ], 404);
            }

            $offerProducts = OfferProduct::where('offer_id', $offer->id)->orderBy('id', 'desc')->with('product')->get();

            if ($offerProducts->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Products not found',
                    'data' => null
                ], 404);
            }

            $products = $offerProducts->pluck('product');

            return response()->json([
                'success' => true,
                'message' => 'Products retrieved successfully',
                'data' => [
                    'offer' => $offer->name,
                    'products' => $products
                ]
            ], 200);
        } catch (\Exception $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve products.',
                'data' => null
            ], 500);
        }
    }

    public function aboutUs ()
    {
        try {
            $aboutUs = About::first();

            if (!$aboutUs) {
                return response()->json([
                    'error' => true,
                    'message' => 'Data not found',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'error' => false,
                'message' => 'Data retrieved successfully',
                'data' => $aboutUs
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => 'An error occurred while retrieving data',
                'data' => null
            ], 500);
        }
    }

    public function privacyPolicy ()
    {
        try {
            $privacyPolicy = PrivacyPolicy::first();

            if (!$privacyPolicy) {
                return response()->json([
                    'error' => true,
                    'message' => 'Data not found',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'error' => false,
                'message' => 'Data retrieved successfully',
                'data' => $privacyPolicy
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => 'An error occurred while retrieving data',
                'data' => null
            ], 500);
        }
    }

    public function termsConditions ()
    {
        try {
            $termsConditions = TermsCondition::first();

            if (!$termsConditions) {
                return response()->json([
                    'error' => true,
                    'message' => 'Data not found',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'error' => false,
                'message' => 'Data retrieved successfully',
                'data' => $termsConditions
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => 'An error occurred while retrieving data',
                'data' => null
            ], 500);
        }
    }

    public function refundPolicy ()
    {
        try {
            $refundPolicy = RefundPolicy::first();

            if (!$refundPolicy) {
                return response()->json([
                    'error' => true,
                    'message' => 'Data not found',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'error' => false,
                'message' => 'Data retrieved successfully',
                'data' => $refundPolicy
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => 'An error occurred while retrieving data',
                'data' => null
            ], 500);
        }
    }

    public function paymentPolicy ()
    {
        try {
            $paymentPolicy = PaymentPolicy::first();

            if (!$paymentPolicy) {
                return response()->json([
                    'error' => true,
                    'message' => 'Data not found',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'error' => false,
                'message' => 'Data retrieved successfully',
                'data' => $paymentPolicy
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => 'An error occurred while retrieving data',
                'data' => null
            ], 500);
        }
    }

    public function ContactStore (Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string',
            'phone' => 'required|string',
            'message' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try{
            $contact = new Contact();

            $contact->name    = $request->name;
            $contact->phone   = $request->phone;
            $contact->message = $request->message;

            $contact->save();

            return response()->json([
                'success' => true,
                'message' => 'Contact form is submitted successfully',
                'data' => $contact
            ], 201);
        }

        catch(\Exception $e){
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit.',
                'data' => null
            ], 500);
        }
    }

    public function getOfferTime ()
    {
        try {
            $settings = GeneralSetting::first();
            $offerTime = $settings ? $settings->offer_time : null;

            if (!$offerTime) {
                return response()->json([
                    'error' => true,
                    'message' => 'Data not found',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'error' => false,
                'message' => 'Data retrieved successfully',
                'data' => [
                    'offer_time' => $offerTime
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => 'An error occurred while retrieving data',
                'data' => null
            ], 500);
        }
    }

}
