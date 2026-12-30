<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\About;
use App\Models\Banner;
use App\Models\GeneralSetting;
use App\Support\SiteBrand;
use App\Models\FraudCheckerSetting;
use App\Models\SteadfastSetting;
use App\Models\OtpSetting;
use App\Models\GoogleFacebookCode;
use App\Models\PaymentPolicy;
use App\Models\PrivacyPolicy;
use App\Models\RefundPolicy;
use App\Models\TermsCondition;
use Carbon\Carbon;
use Codeboxr\PathaoCourier\Facade\PathaoCourier;
use Illuminate\Http\Request;
use Intervention\Image\Facades\Image;
use File;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;

class SettingController extends Controller
{
    public function otpForm()
    {
        $setting = OtpSetting::current();
        $enabled = OtpSetting::isEnabled();
        $maskedApiKey = $this->maskCredential(optional($setting)->api_key);

        return view('admin.settings.checkout-otp', compact('setting', 'enabled', 'maskedApiKey'));
    }

    public function otpStore(Request $request)
    {
        $validated = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'api_key' => ['nullable', 'string', 'min:8', 'max:500'],
            'sender_id' => ['nullable', 'string', 'min:3', 'max:100'],
            'message_template' => ['required', 'string', 'max:320', 'regex:/\{otp\}/'],
        ], [
            'message_template.regex' => 'The SMS message must contain the {otp} placeholder.',
        ]);

        // Always update the same row shown by otpForm/current(). Older
        // deployments may already contain a setting row whose ID is not 1.
        $setting = OtpSetting::current() ?: new OtpSetting();
        $enabled = (string) $request->input('enabled', '0') === '1';
        $apiKey = trim((string) ($validated['api_key'] ?? ''));
        $senderId = trim((string) ($validated['sender_id'] ?? ''));

        if ($enabled && ! $apiKey && ! $setting->api_key) {
            return redirect()->back()->withErrors([
                'api_key' => 'BulkSMSBD API key is required before enabling OTP.',
            ])->withInput();
        }

        if ($enabled && ! $senderId && ! $setting->sender_id) {
            return redirect()->back()->withErrors([
                'sender_id' => 'BulkSMSBD Sender ID is required before enabling OTP.',
            ])->withInput();
        }

        $setting->enabled = $enabled;
        $setting->sender_id = $senderId ?: $setting->sender_id;
        $setting->message_template = $validated['message_template'];

        if ($apiKey) {
            $setting->api_key = $apiKey;
        }

        $setting->save();

        // Keep this configuration as a true singleton. This also repairs
        // duplicate rows created by older deployments.
        OtpSetting::where('id', '!=', $setting->id)->delete();

        return redirect()->back()->with(
            'success',
            $enabled
                ? 'Checkout OTP verification is now enabled.'
                : 'Checkout OTP verification is now disabled.'
        );
    }

    public function steadfastForm()
    {
        $setting = SteadfastSetting::first();
        $maskedApiKey = $this->maskCredential(optional($setting)->api_key);
        $maskedSecretKey = $this->maskCredential(optional($setting)->secret_key);

        return view('admin.settings.steadfast', compact('maskedApiKey', 'maskedSecretKey'));
    }

    public function steadfastStore(Request $request)
    {
        $validated = $request->validate([
            'api_key' => ['required', 'string', 'min:8', 'max:500'],
            'secret_key' => ['required', 'string', 'min:8', 'max:500'],
        ]);

        SteadfastSetting::updateOrCreate(
            ['id' => 1],
            [
                'api_key' => trim($validated['api_key']),
                'secret_key' => trim($validated['secret_key']),
            ]
        );

        return redirect()->back()->with('success', 'Steadfast API credentials saved successfully.');
    }

    public function fraudCheckerForm()
    {
        $setting = FraudCheckerSetting::first();
        $maskedKey = $setting && $setting->api_key
            ? str_repeat('•', 12) . substr($setting->api_key, -4)
            : null;

        return view('admin.settings.fraud-checker', compact('maskedKey'));
    }

    public function fraudCheckerStore(Request $request)
    {
        $validated = $request->validate([
            'api_key' => ['required', 'string', 'min:8', 'max:500'],
        ]);

        FraudCheckerSetting::updateOrCreate(
            ['id' => 1],
            ['api_key' => trim($validated['api_key'])]
        );

        return redirect()->back()->with('success', 'Fraud Checker API key saved successfully.');
    }

    private function maskCredential(?string $value): ?string
    {
        return $value ? str_repeat('•', 12) . substr($value, -4) : null;
    }

    public function bannerAdd()
    {
        return view('admin.settings.banner-create');
    }

    public function bannerList()
    {
        $banners = Banner::orderBy('created_at', 'desc')->get();
        return view('admin.settings.banner-list', compact('banners'));
    }

    public function bannerStore(Request $request)
    {
        $this->validate($request, [
            'type' => 'required',
            'image' => 'required',
        ]);
        $bannerImage = $request->file('image');
        $imageName = time().'.'.$bannerImage->getClientOriginalExtension();
        $destinationPath = 'setting';
        $imgFile = Image::make($bannerImage->getRealPath());
        $imgFile->save($destinationPath.'/'.$imageName);
        $bannerImage->move($destinationPath, $imageName);

        $addNewBanner = new Banner();
        $addNewBanner->type = $request->type;
        $addNewBanner->image = $imageName;
        $addNewBanner->save();
        return redirect('/banner/list')->with('success', 'Banner has been created.');
    }

    public function bannerEdit($id)
    {
        $banner = Banner::find($id);
        return view('admin.settings.banner-edit', compact('banner'));
    }

    public function bannerUpdate(Request $request, $id)
    {
        $this->validate($request, [
            'type' => 'required',
            'image' => 'required',
        ]);
        $banner = Banner::find($id);
        if ($request->hasFile('image')){
            if ($banner->image && file_exists(public_path('/setting/'.$banner->image))){
                unlink(public_path('/setting/'.$banner->image));
            }

            $update_bannerImage = $request->file('image');
            $update_imageName = time().'.'.$update_bannerImage->getClientOriginalExtension();
            $update_destinationPath = 'setting';
            $update_imgFile = Image::make($update_bannerImage->getRealPath());
            $update_imgFile->save($update_destinationPath.'/'.$update_imageName);
            $update_bannerImage->move($update_destinationPath, $update_imageName);
            $banner->image = $update_imageName;
        }
        $banner->type = $request->type;
        $banner->save();
        return redirect('/banner/list')->with('success', 'Banner has been created.');
    }

    public function bannerDelete($id)
    {
        $banner = Banner::find($id);
        $banner->delete();
        File::delete(public_path('setting/'.$banner->image));
        return redirect()->back()->with('success', 'Banner has been deleted');
    }


    public function privacyPolicy()
    {
        $privacyPolicy = PrivacyPolicy::first();
        return view('admin.settings.privacy-policy', compact('privacyPolicy'));
    }

    public function privacyPolicyStore(Request $request)
    {
        PrivacyPolicy::updateOrCreate([
            'id' => 1
        ], [
            'privacy_policy' => $request->privacy_policy
        ]);
        $this->setSuccessMessage('Privacy Policy has been updated');
        return redirect()->back();
    }

    public function termsCondition()
    {
        $termsCondition = TermsCondition::first();
        return view('admin.settings.terms-condition', compact('termsCondition'));
    }

    public function termsConditionStore(Request $request)
    {
        TermsCondition::updateOrCreate([
            'id' => 1
        ], [
            'terms_condition' => $request->terms_condition
        ]);
        $this->setSuccessMessage('Terms Condition has been updated');
        return redirect()->back();
    }

    public function refundPolicy()
    {
        $refundPolicy = RefundPolicy::first();
        return view('admin.settings.refund-policy', compact('refundPolicy'));
    }

    public function refundPolicyStore(Request $request)
    {
        RefundPolicy::updateOrCreate([
            'id' => 1
        ], [
            'refund_policy' => $request->refund_policy
        ]);
        $this->setSuccessMessage('Terms Condition has been updated');
        return redirect()->back();
    }

    public function paymentPolicy()
    {
        $paymentPolicy = PaymentPolicy::first();
        return view('admin.settings.payment-policy', compact('paymentPolicy'));
    }

    public function paymentPolicyStore(Request $request)
    {
        PaymentPolicy::updateOrCreate([
            'id' => 1
        ], [
            'payment_policy' => $request->payment_policy
        ]);
        $this->setSuccessMessage('Payment policy has been updated');
        return redirect()->back();
    }

    public function adminAbout()
    {
        $about = About::first();
        return view('admin.settings.about', compact('about'));
    }

    public function adminAboutStore(Request $request)
    {
        About::updateOrCreate([
            'id' => 1
        ], [
            'about' => $request->about
        ]);
        $this->setSuccessMessage('About has been updated');
        return redirect()->back();
    }

    public function showPathaoCourier(){
        return view('admin.settings.pathao-courier');
    }

    public function pathaoCourierStore(Request $request)
    {
       PathaoCourier::order()->create([
            "store_id"            => $request->store_id, // Find in store list,
            "merchant_order_id"   => $request->merchant_order_id, // Unique order id
            "recipient_name"      => $request->recipient_name, // Customer name
            "recipient_phone"     => $request->recipient_phone, // Customer phone
            "recipient_address"   => $request->recipient_address, // Customer address
            "recipient_city"      => $request->recipient_city, // Find in city method
            "recipient_zone"      => $request->recipient_zone, // Find in zone method
            "recipient_area"      => $request->recipient_area, // Find in Area method
            "delivery_type"       => $request->delivery_type, // 48 for normal delivery or 12 for on demand delivery
            "item_type"           => $request->item_type, // 1 for document,
            "special_instruction" => $request->speciali_instruction,
            "item_quantity"       => $request->item_quantity, // item quantity
            "item_weight"         => $request->item_weight, // parcel weight
            "amount_to_collect"   => $request->amount_to_collect, // amount to collect
            "item_description"    => $request->item_description // product details
        ]);

        return redirect()->back()->with('success', 'Parcel has been created');
    }


    public function gtmForm()
    {
        $code = GoogleFacebookCode::find(1);
        return view('admin.settings.gtm', compact('code'));
    }

    public function gtmStore(Request $request)
    {
        $this->validate($request, [
            'gtm_id' => ['required', 'string', 'max:30', 'regex:/^GTM-[A-Z0-9]+$/i'],
        ]);

        GoogleFacebookCode::updateOrCreate([
            'id' => 1
        ],[
            'gtm_id' => $request->gtm_id,
        ]);

        return redirect()->back()->with('success', 'Code has been updtaed');
    }

    public function generalSetting ()
    {
        $general_setting = GeneralSetting::first();
        return view('admin.general_setting.index', compact('general_setting'));
    }

    public function updateGeneralSetting (Request $request)
    {
        $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'admin_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'branding_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $general_setting = GeneralSetting::first();
        $general_setting->site_name = trim($request->site_name);
        if($request->hasFile('logo')){
            if(file_exists(public_path('setting/'.$general_setting->logo))){
                File::delete(public_path('setting/'.$general_setting->logo));
                $name = time() . '.' . $request->logo->getClientOriginalExtension();
                $request->logo->move('setting/', $name);
                $general_setting->logo = $name;
                $imageUrl = url('setting/'.$name);
                $general_setting->logo_url = $imageUrl;
            }
            else{
                $name = time() . '.' . $request->logo->getClientOriginalExtension();
                $request->logo->move('setting/', $name);
                $general_setting->logo = $name;
                $imageUrl = url('setting/'.$name);
                $general_setting->logo_url = $imageUrl;
            }

        }

        if ($request->hasFile('admin_logo')) {
            $directory = public_path('setting/admin');
            File::ensureDirectoryExists($directory);

            if (filled($general_setting->admin_logo)) {
                $currentLogo = $directory.'/'.basename($general_setting->admin_logo);

                if (File::exists($currentLogo)) {
                    File::delete($currentLogo);
                }
            }

            $adminLogo = 'admin-'.Str::uuid().'.'.$request->file('admin_logo')->getClientOriginalExtension();
            $request->file('admin_logo')->move($directory, $adminLogo);
            $general_setting->admin_logo = $adminLogo;
        }

        if (Schema::hasColumn('general_settings', 'branding_logo')
            && Schema::hasColumn('general_settings', 'branding_logo_enabled')) {
            if ($request->hasFile('branding_logo')) {
                $directory = public_path('setting/branding');
                File::ensureDirectoryExists($directory);

                if (filled($general_setting->branding_logo)) {
                    $currentLogo = $directory.'/'.basename($general_setting->branding_logo);

                    if (File::exists($currentLogo)) {
                        File::delete($currentLogo);
                    }
                }

                $brandingLogo = 'branding-'.Str::uuid().'.'.$request->file('branding_logo')->getClientOriginalExtension();
                $request->file('branding_logo')->move($directory, $brandingLogo);
                $general_setting->branding_logo = $brandingLogo;
            }

            $general_setting->branding_logo_enabled = $request->boolean('branding_logo_enabled');
        }

        $general_setting->phone = $request->phone;
        $general_setting->email = $request->email;
        $general_setting->facebook = $request->facebook;
        $general_setting->instagram = $request->instagram;
        $general_setting->twitter = $request->twitter;
        $general_setting->youtube = $request->youtube;
        $general_setting->address = $request->address;
        $offerTime = date('Y-m-d', strtotime($request->input('offer_time'))) . 'T' . date('H:i:s', strtotime($request->input('offer_time')));
        $general_setting->offer_time = $offerTime;

        $general_setting->save();
        SiteBrand::reset();

        return redirect()->back()->withSuccess('Updated Successfully!!');
    }
}
