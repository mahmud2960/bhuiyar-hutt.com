<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ga4ServerSetting;
use App\Models\Order;
use App\Models\OrderGa4Purchase;
use App\Services\Ga4PurchaseSender;
use App\Support\Ga4ServerCredentials;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Ga4ServerSettingController extends Controller
{
    public function edit()
    {
        $installed = Ga4ServerCredentials::available();
        $setting = $installed ? Ga4ServerSetting::find(1) : null;
        [$envMeasurement, , $envEnabled] = Ga4ServerCredentials::fromEnvironment();
        try {
            $secretSaved = $setting ? (bool) $setting->api_secret : (bool) config('services.ga4_server.api_secret');
        } catch (DecryptException) {
            $secretSaved = false;
        }
        $summary = collect();
        $events = null;
        if ($installed) {
            $summary = OrderGa4Purchase::query()->selectRaw('state, COUNT(*) AS total')
                ->groupBy('state')->pluck('total', 'state');
            $events = OrderGa4Purchase::query()->with('order:id,orderId,name,phone,price,created_at')
                ->orderByDesc('order_id')->paginate(20);
        }

        return response()->view('admin.settings.ga4-server', [
            'installed' => $installed,
            'savedInAdmin' => $setting !== null,
            'secretSaved' => $secretSaved,
            'measurementId' => $setting?->measurement_id ?: $envMeasurement,
            'enabled' => $setting ? (bool) $setting->enabled : $envEnabled,
            'credentialsReady' => Ga4ServerCredentials::resolve() !== null,
            'summary' => $summary,
            'events' => $events,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function update(Request $request)
    {
        if (!Ga4ServerCredentials::available()) {
            return back()->withErrors(['ga4_server' => 'Import ga4-server-tracking.sql before saving.']);
        }

        $validated = $request->validate([
            'measurement_id' => ['required', 'string', 'regex:' . Ga4ServerCredentials::MEASUREMENT_PATTERN],
            'ga4_api_secret' => ['nullable', 'string', 'regex:' . Ga4ServerCredentials::SECRET_PATTERN],
            'ga4_enabled' => ['sometimes', 'accepted'],
        ]);
        $enabled = $request->boolean('ga4_enabled');

        DB::transaction(function () use ($validated, $enabled) {
            $current = Ga4ServerSetting::lockForUpdate()->find(1);
            $measurement = strtoupper($validated['measurement_id']);
            $secret = $validated['ga4_api_secret'] ?? null;
            if ($secret === null && $current && $current->measurement_id === $measurement) {
                try {
                    $secret = $current->api_secret;
                } catch (DecryptException) {
                    $secret = null;
                }
            } elseif ($secret === null && !$current) {
                [$envMeasurement, $envSecret] = Ga4ServerCredentials::fromEnvironment();
                if ($envMeasurement === $measurement) {
                    $secret = $envSecret;
                }
            }
            if (!preg_match(Ga4ServerCredentials::SECRET_PATTERN, (string) $secret)) {
                throw ValidationException::withMessages(['ga4_api_secret' => 'Enter the API secret for this Measurement ID.']);
            }

            $encrypted = new Ga4ServerSetting();
            $encrypted->api_secret = $secret;
            Ga4ServerSetting::upsert([[
                'id' => 1,
                'measurement_id' => $measurement,
                'api_secret' => $encrypted->getAttributes()['api_secret'],
                'enabled' => $enabled ? 1 : 0,
            ]], ['id'], ['measurement_id', 'api_secret', 'enabled']);
        });

        return redirect()->route('admin.ga4-server')->with(
            'ga4ServerSuccess',
            $enabled
                ? 'GA4 server tracking enabled and settings saved.'
                : 'GA4 server tracking disabled and settings saved.'
        );
    }

    public function retry(Order $order, Ga4PurchaseSender $sender)
    {
        $record = OrderGa4Purchase::find($order->id);
        if (!$record || $record->state === 'sent') {
            return back()->withErrors(['ga4_server' => $record ? 'This Purchase was already sent.' : 'No GA4 event was recorded for this order.']);
        }

        return $sender->send($order->id)
            ? back()->with('ga4ServerSuccess', 'GA4 Purchase sent for ' . $order->orderId . '.')
            : back()->withErrors(['ga4_server' => 'GA4 did not confirm the Purchase. Check its status and configuration.']);
    }
}
