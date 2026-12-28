<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MetaCapiSetting;
use App\Support\MetaCapiCredentials;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MetaCapiSettingController extends Controller
{
    public function edit()
    {
        $installed = MetaCapiCredentials::available();
        $setting = $installed ? MetaCapiSetting::find(1) : null;
        [$envDataset, $envVersion, $envToken] = MetaCapiCredentials::fromEnvironment();
        try {
            $tokenSaved = $setting ? (bool) $setting->access_token : $envToken !== '';
        } catch (DecryptException) {
            $tokenSaved = false;
        }

        return response()->view('admin.settings.meta-capi', [
            'installed' => $installed, 'savedInAdmin' => $setting !== null, 'tokenSaved' => $tokenSaved,
            'dataset' => $setting ? $setting->dataset_id : $envDataset,
            'version' => $setting ? $setting->graph_version : $envVersion,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function update(Request $request)
    {
        if (!MetaCapiCredentials::available()) {
            return back()->withErrors(['meta_capi' => 'Import meta-capi-settings.sql before saving.']);
        }

        $validated = $request->validate([
            'dataset_id' => ['required', 'string', 'regex:' . MetaCapiCredentials::DATASET_PATTERN],
            'graph_version' => ['required', 'string', 'max:16', 'regex:' . MetaCapiCredentials::VERSION_PATTERN],
            'meta_capi_access_token' => ['nullable', 'string', 'regex:' . MetaCapiCredentials::TOKEN_PATTERN],
        ]);

        DB::transaction(function () use ($validated) {
            $current = MetaCapiSetting::lockForUpdate()->find(1);
            $dataset = $validated['dataset_id'];
            $token = $validated['meta_capi_access_token'] ?? null;
            if ($token === null) {
                [$envDataset, , $envToken] = MetaCapiCredentials::fromEnvironment();
                if ($current && $current->dataset_id === $dataset) {
                    try {
                        $token = $current->access_token;
                    } catch (DecryptException) {
                        $token = null;
                    }
                } elseif (!$current && $envDataset === $dataset) {
                    $token = $envToken;
                }
            }
            if (!preg_match(MetaCapiCredentials::TOKEN_PATTERN, (string) $token)) {
                throw ValidationException::withMessages([
                    'meta_capi_access_token' => 'Enter an access token for this Dataset ID.',
                ]);
            }

            $setting = new MetaCapiSetting();
            $setting->access_token = $token;
            MetaCapiSetting::upsert([[
                'id' => 1, 'dataset_id' => $dataset, 'graph_version' => $validated['graph_version'],
                'access_token' => $setting->getAttributes()['access_token'],
            ]], ['id'], ['dataset_id', 'graph_version', 'access_token']);
        });

        return redirect()->route('admin.meta-capi')->with('metaCapiSuccess', 'Meta CAPI settings saved. No event was sent.');
    }
}
