<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderSmsSetting;
use App\Models\OtpSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;

class OrderSmsSettingController extends Controller
{
    public function edit()
    {
        $installed = OrderSmsSetting::isInstalled();
        $orderSmsSetting = $installed ? OrderSmsSetting::find(1) : null;
        $credentialsReady = $this->credentialsReady();

        return view('admin.settings.order-confirmation-sms', compact('installed', 'orderSmsSetting', 'credentialsReady'));
    }

    public function update(Request $request)
    {
        if (! OrderSmsSetting::isInstalled()) {
            return back()->withErrors(['enabled' => 'Import order-sms-settings.sql before saving.']);
        }

        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
            'message_template' => ['required', 'string', 'max:320', 'regex:/\{order_id\}/', 'regex:/\{cod_amount\}/', 'regex:/\{tracking_link\}/'],
        ], [
            'message_template.regex' => 'Keep {order_id}, {cod_amount}, and {tracking_link} in the SMS template.',
        ]);

        $enabled = $request->boolean('enabled');
        if ($enabled && ! $this->credentialsReady()) {
            return back()->withErrors(['enabled' => 'Save the BulkSMSBD API key and Sender ID in Checkout OTP first.'])->withInput();
        }

        OrderSmsSetting::upsert([[
            'id' => 1,
            'enabled' => $enabled,
            'message_template' => $validated['message_template'],
        ]], ['id'], ['enabled', 'message_template']);

        return redirect()->route('admin.order-confirmation-sms')->with('success', 'Order SMS settings saved.');
    }

    private function credentialsReady(): bool
    {
        try {
            $credentials = OtpSetting::current();

            return $credentials && $credentials->api_key && $credentials->sender_id;
        } catch (DecryptException $exception) {
            return false;
        }
    }
}
