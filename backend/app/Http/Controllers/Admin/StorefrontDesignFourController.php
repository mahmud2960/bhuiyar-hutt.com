<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\GeneralSetting;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

class StorefrontDesignFourController extends Controller
{
    public function edit()
    {
        $settings = GeneralSetting::first();

        return view('admin.general_setting.storefront-design4', [
            'config' => $settings?->activeDesign4HomeConfig() ?? GeneralSetting::defaultDesign4HomeConfig(),
            'products' => Product::with([
                'category:id,name',
                'brand:id,name',
            ])->where('status', 1)->orderBy('priority')->orderBy('name')->get(),
            'categories' => Category::where('status', 1)->orderBy('priority')->orderBy('name')->get(['id', 'name']),
            'brands' => Brand::orderBy('name')->get(['id', 'name']),
            'banners' => Setting::where('status', 1)->latest()->get(['id', 'image']),
            'reviews' => Review::with('product')->latest()->get(['id', 'product_id', 'name', 'rating', 'message']),
            'ready' => $settings && Schema::hasColumn('general_settings', 'design4_home_config'),
        ]);
    }

    public function update(Request $request)
    {
        $settings = GeneralSetting::first();

        if (!$settings || !Schema::hasColumn('general_settings', 'design4_home_config')) {
            return back()->withErrors([
                'design4_home_config' => 'Apply the Design No 4 database update before saving this page.',
            ])->withInput();
        }

        $validated = $request->validate([
            'theme.primary_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme.nav_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme.page_background' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme.card_radius' => ['nullable', 'integer', 'between:0,28'],
            'hero.main_banner_ids' => ['nullable', 'array', 'max:8'],
            'hero.main_banner_ids.*' => ['integer', 'exists:settings,id'],
            'hero.side_banner_id' => ['nullable', 'integer', 'exists:settings,id'],
            'sections' => ['required', 'array', 'min:1', 'max:40'],
            'sections.*.key' => ['nullable', 'string', 'max:80'],
            'sections.*.type' => ['required', Rule::in(['products', 'categories', 'brands', 'banner', 'reviews'])],
            'sections.*.title' => ['nullable', 'string', 'max:120'],
            'sections.*.visible' => ['nullable', 'boolean'],
            'sections.*.variant' => ['nullable', Rule::in(['standard', 'featured', 'combo'])],
            'sections.*.button_label' => ['nullable', 'string', 'max:80'],
            'sections.*.product_ids' => ['nullable', 'array', 'max:30'],
            'sections.*.product_ids.*' => [
                'integer',
                Rule::exists('products', 'id')->where(fn ($query) => $query->where('status', 1)),
            ],
            'sections.*.category_ids' => ['nullable', 'array', 'max:30'],
            'sections.*.category_ids.*' => [
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('status', 1)),
            ],
            'sections.*.brand_ids' => ['nullable', 'array', 'max:30'],
            'sections.*.brand_ids.*' => [
                'integer',
                'exists:brands,id',
            ],
            'sections.*.banner_id' => ['nullable', 'integer', 'exists:settings,id'],
            'sections.*.review_ids' => ['nullable', 'array', 'max:30'],
            'sections.*.review_ids.*' => ['integer', 'exists:reviews,id'],
        ]);

        $currentConfig = $settings->activeDesign4HomeConfig();
        $currentSections = array_values($currentConfig['sections'] ?? []);
        $currentSectionsByKey = collect($currentSections)
            ->filter(static fn ($section) => filled($section['key'] ?? null))
            ->keyBy('key');

        $sections = [];
        $usedKeys = [];

        foreach ($validated['sections'] as $index => $section) {
            $key = Str::slug((string) ($section['key'] ?? $section['title'] ?? 'section'), '_') ?: 'section';
            $baseKey = $key;
            $suffix = 2;
            while (in_array($key, $usedKeys, true)) {
                $key = $baseKey . '_' . $suffix++;
            }
            $usedKeys[] = $key;

            $previous = $currentSectionsByKey->get($section['key'] ?? '')
                ?? ($currentSections[$index] ?? []);

            $normalized = array_merge(is_array($previous) ? $previous : [], [
                'key' => $key,
                'type' => $section['type'],
                'title' => trim((string) ($section['title'] ?? '')),
                'visible' => filter_var($section['visible'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'variant' => $section['variant'] ?? 'standard',
                'button_label' => trim((string) ($section['button_label'] ?? 'View All Items')),
            ]);

            if ($section['type'] === 'products') {
                $normalized['product_ids'] = $this->ids($section['product_ids'] ?? []);
            } elseif ($section['type'] === 'categories') {
                $normalized['category_ids'] = $this->ids($section['category_ids'] ?? []);
            } elseif ($section['type'] === 'brands') {
                $normalized['brand_ids'] = $this->ids($section['brand_ids'] ?? []);
            } elseif ($section['type'] === 'banner') {
                $normalized['banner_id'] = $section['banner_id'] ?? null;
            } elseif ($section['type'] === 'reviews') {
                $normalized['review_ids'] = $this->ids($section['review_ids'] ?? []);
            }

            $sections[] = $normalized;
        }

        $settings->update([
            'design4_home_config' => array_merge($currentConfig, [
                'schema_version' => 3,
                'theme' => array_merge($currentConfig['theme'] ?? [], [
                    'primary_color' => $validated['theme']['primary_color'] ?? ($currentConfig['theme']['primary_color'] ?? '#f58220'),
                    'nav_color' => $validated['theme']['nav_color'] ?? ($currentConfig['theme']['nav_color'] ?? '#002522'),
                    'page_background' => $validated['theme']['page_background'] ?? ($currentConfig['theme']['page_background'] ?? '#fbfaf7'),
                    'card_radius' => (string) ($validated['theme']['card_radius'] ?? ($currentConfig['theme']['card_radius'] ?? '8')),
                ]),
                'hero' => array_merge($currentConfig['hero'] ?? [], [
                    'main_banner_ids' => $this->ids($validated['hero']['main_banner_ids'] ?? []),
                    'side_banner_id' => $validated['hero']['side_banner_id'] ?? null,
                ]),
                'sections' => $sections,
            ]),
        ]);

        return redirect()->route('admin.storefront-design4')->with('success', 'Design No 4 homepage updated successfully.');
    }

    public function uploadBanners(Request $request)
    {
        $validated = $request->validate([
            'hero_banner_image' => ['nullable', 'required_without_all:side_banner_image,middle_banner_image', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'side_banner_image' => ['nullable', 'required_without_all:hero_banner_image,middle_banner_image', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'middle_banner_image' => ['nullable', 'required_without_all:hero_banner_image,side_banner_image', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'hero_banner_image.required_without_all' => 'Choose at least one of the three banner images.',
            'side_banner_image.required_without_all' => 'Choose at least one of the three banner images.',
            'middle_banner_image.required_without_all' => 'Choose at least one of the three banner images.',
            'hero_banner_image.max' => 'The Hero Banner must be 5 MB or smaller.',
            'side_banner_image.max' => 'The Side Banner must be 5 MB or smaller.',
            'middle_banner_image.max' => 'The Middle Banner must be 5 MB or smaller.',
        ]);

        $directory = public_path('setting');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $uploaded = [];
        foreach ([
            'hero' => 'hero_banner_image',
            'side' => 'side_banner_image',
            'middle' => 'middle_banner_image',
        ] as $kind => $field) {
            if ($request->hasFile($field)) {
                $uploaded[$kind] = $this->storeBannerImage($request->file($field), $directory);
            }
        }

        $settings = GeneralSetting::first();
        if ($settings && Schema::hasColumn('general_settings', 'design4_home_config')) {
            $config = $settings->activeDesign4HomeConfig();
            $config['hero']['main_banner_ids'] = $config['hero']['main_banner_ids'] ?? [];

            if (isset($uploaded['hero'])) {
                $config['hero']['main_banner_ids'] = [$uploaded['hero']->id];
            }
            if (isset($uploaded['side'])) {
                $config['hero']['side_banner_id'] = $uploaded['side']->id;
            }
            if (isset($uploaded['middle'])) {
                $sections = $config['sections'] ?? [];
                $middleIndex = null;
                foreach ($sections as $index => $section) {
                    if (($section['key'] ?? '') === 'mid_banner' || ($section['type'] ?? '') === 'banner') {
                        $middleIndex = $index;
                        break;
                    }
                }
                if ($middleIndex === null) {
                    $sections[] = [
                        'key' => 'mid_banner',
                        'type' => 'banner',
                        'title' => 'Featured Banner',
                        'visible' => true,
                        'variant' => 'standard',
                        'button_label' => '',
                        'banner_id' => $uploaded['middle']->id,
                    ];
                } else {
                    $sections[$middleIndex]['type'] = 'banner';
                    $sections[$middleIndex]['visible'] = true;
                    $sections[$middleIndex]['banner_id'] = $uploaded['middle']->id;
                }
                $config['sections'] = $sections;
            }

            $config['schema_version'] = 3;
            $settings->update(['design4_home_config' => $config]);
        }

        $labels = array_map(static fn ($kind) => ucfirst($kind) . ' Banner', array_keys($uploaded));
        return redirect()->route('admin.storefront-design4')
            ->with('success', implode(', ', $labels) . ' uploaded and selected for Design No. 4 successfully.');
    }

    private function storeBannerImage($bannerImage, string $directory): Setting
    {
        $image = Image::make($bannerImage->getRealPath())
            ->orientate()
            ->resize(2200, 2200, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });
        $baseName = Str::uuid()->toString();
        $imageName = $baseName . '.webp';
        $imagePath = $directory . DIRECTORY_SEPARATOR . $imageName;

        try {
            $image->encode('webp', 82)->save($imagePath);
        } catch (\Throwable $exception) {
            // Some older hosting GD builds do not have WebP enabled. JPEG is
            // still much smaller than an uploaded PNG and works everywhere.
            if (is_file($imagePath)) {
                @unlink($imagePath);
            }
            $imageName = $baseName . '.jpg';
            $image->encode('jpg', 82)->save($directory . DIRECTORY_SEPARATOR . $imageName);
        }

        return Setting::create([
            'image' => $imageName,
            'status' => true,
        ]);
    }

    private function ids(array $values): array
    {
        return array_values(array_unique(array_map('intval', array_filter($values, static fn ($value) => $value !== null && $value !== ''))));
    }
}
