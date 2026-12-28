<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GeneralSetting;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class StorefrontThemeController extends Controller
{
    public function edit()
    {
        $settings = GeneralSetting::first();
        $marketHomeReady = $settings && Schema::hasColumn('general_settings', 'market_home_products');

        return view('admin.general_setting.storefront-theme', [
            'theme' => $settings?->activeStorefrontTheme() ?? 'classic',
            'themes' => GeneralSetting::STOREFRONT_THEMES,
            'ready' => $settings && Schema::hasColumn('general_settings', 'storefront_theme'),
            'marketAction' => $settings?->activeMarketProductActions() ?? 'cart',
            'marketActions' => GeneralSetting::MARKET_PRODUCT_ACTIONS,
            'marketActionsReady' => $settings && Schema::hasColumn('general_settings', 'market_product_actions'),
            'marketHomeReady' => $marketHomeReady,
            'marketHomeSelections' => $settings?->market_home_products ?? [],
            'marketHomeProducts' => $marketHomeReady
                ? Product::where('status', 1)->orderBy('name')->get(['id', 'name', 'product_code'])->keyBy('id')
                : collect(),
        ]);
    }

    public function updateMarketHome(Request $request)
    {
        $settings = GeneralSetting::first();
        if (!$settings || !Schema::hasColumn('general_settings', 'market_home_products')) {
            return back()->withErrors(['market_home_products' => 'Apply the storefront homepage products database update first.']);
        }

        $sections = [];
        foreach (GeneralSetting::MARKET_HOME_SECTIONS as $section => $label) {
            $selections = $request->input($section);
            $sections[$section] = is_array($selections)
                ? array_values(array_filter($selections, static fn ($id) => $id !== null && $id !== ''))
                : $selections;
        }
        $request->merge($sections);

        $rules = [];
        foreach (GeneralSetting::MARKET_HOME_SECTIONS as $section => $label) {
            $rules[$section] = ['present', 'array', 'max:'.GeneralSetting::MARKET_HOME_PRODUCT_LIMIT];
            $rules[$section.'.*'] = ['required', 'integer', 'distinct', Rule::exists('products', 'id')->where('status', 1)];
        }
        $settings->update(['market_home_products' => $request->validate($rules)]);

        return redirect()->route('admin.storefront-theme')->with('success', 'Storefront homepage products updated.');
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'storefront_theme' => ['required', 'string', Rule::in(array_keys(GeneralSetting::STOREFRONT_THEMES))],
            'market_product_actions' => ['sometimes', 'required', 'string', Rule::in(array_keys(GeneralSetting::MARKET_PRODUCT_ACTIONS))],
        ]);

        $settings = GeneralSetting::first();
        if (!$settings || !Schema::hasColumn('general_settings', 'storefront_theme')) {
            return back()->withErrors(['storefront_theme' => 'Website settings and the storefront theme database update are required before switching themes.']);
        }

        if (isset($validated['market_product_actions']) && !Schema::hasColumn('general_settings', 'market_product_actions')) {
            return back()->withErrors(['market_product_actions' => 'Apply the Market product buttons database update before saving this option.']);
        }

        $settings->update($validated);

        return redirect()->route('admin.storefront-theme')->with('success', 'Storefront design updated.');
    }
}
