<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\GeneralSetting;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use Illuminate\Support\Collection;

class StorefrontDesignFourController extends Controller
{
    public function index()
    {
        $settings = GeneralSetting::first();
        $config = $settings?->activeDesign4HomeConfig() ?? GeneralSetting::defaultDesign4HomeConfig();
        $banners = Setting::where('status', 1)->latest()->get(['id', 'image']);
        $bannerMap = $banners->keyBy('id');

        $mainBanners = $this->orderedModels(
            $bannerMap,
            $this->ids($config['hero']['main_banner_ids'] ?? [])
        );
        if ($mainBanners->isEmpty()) {
            $mainBanners = $banners->take(3)->values();
        }

        $sideBanner = $bannerMap->get((int) ($config['hero']['side_banner_id'] ?? 0));
        if (!$sideBanner) {
            $sideBanner = $banners->get(1) ?: $banners->first();
        }

        $sections = collect($config['sections'] ?? [])
            ->filter(fn ($section) => filter_var($section['visible'] ?? true, FILTER_VALIDATE_BOOLEAN))
            ->map(function (array $section) use ($bannerMap) {
                $section['items'] = match ($section['type'] ?? 'products') {
                    'categories' => $this->categories($section['category_ids'] ?? []),
                    'brands' => $this->brands($section['brand_ids'] ?? []),
                    'reviews' => $this->reviews($section['review_ids'] ?? []),
                    'banner' => [],
                    default => $this->products($section['product_ids'] ?? [], $section['key'] ?? ''),
                };

                if (($section['type'] ?? '') === 'banner') {
                    $section['banner'] = $this->serialiseBanner(
                        $bannerMap->get((int) ($section['banner_id'] ?? 0))
                    );
                }

                return $section;
            })
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Design No 4 homepage retrieved successfully',
            'data' => [
                'config' => [
                    'theme' => $config['theme'] ?? [],
                ],
                'hero' => [
                    'main' => $mainBanners->map(fn ($banner) => $this->serialiseBanner($banner))->values(),
                    'side' => $this->serialiseBanner($sideBanner),
                ],
                'sections' => $sections,
            ],
        ])->header('Cache-Control', 'no-store');
    }

    private function products(array $ids, string $key): Collection
    {
        $ids = $this->ids($ids);

        if ($ids) {
            $models = Product::with('reviews')
                ->where('status', 1)
                ->whereIn('id', $ids)
                ->get()
                ->keyBy('id');

            return collect($ids)->map(fn ($id) => $models->get($id))->filter()->values();
        }

        $query = Product::with('reviews')->where('status', 1);

        if ($key === 'top_selling') {
            $query->whereIn('product_type', ['top', 'hot']);
        } elseif ($key === 'natural_honey') {
            $query->where(function ($builder) {
                $builder
                    ->where('name', 'like', '%honey%')
                    ->orWhereHas('category', fn ($category) => $category->where('name', 'like', '%honey%'));
            });
        } elseif ($key === 'combo_deals') {
            $query->where('product_type', 'discount');
        } elseif ($key === 'premium_dates') {
            $query->where(function ($builder) {
                $builder
                    ->where('name', 'like', '%date%')
                    ->orWhereHas('category', fn ($category) => $category->where('name', 'like', '%date%'));
            });
        } elseif ($key === 'cooking_essentials') {
            $query->where('product_type', 'feature');
        }

        return $query->orderBy('priority', 'desc')->take(10)->get();
    }

    private function categories(array $ids): Collection
    {
        $query = Category::where('status', 1)->orderBy('priority')->orderBy('name');
        $ids = $this->ids($ids);

        if ($ids) {
            $models = $query->whereIn('id', $ids)->get()->keyBy('id');
            return collect($ids)->map(fn ($id) => $models->get($id))->filter()->values();
        }

        return $query->get();
    }

    private function brands(array $ids): Collection
    {
        $query = Brand::orderBy('name');
        $ids = $this->ids($ids);

        if ($ids) {
            $models = $query->whereIn('id', $ids)->get()->keyBy('id');
            $models->each(function ($brand) {
                $brand->setAttribute('imageUrl', $this->brandImage($brand->image));
            });

            return collect($ids)->map(fn ($id) => $models->get($id))->filter()->values();
        }

        return $query->get()->each(function ($brand) {
            $brand->setAttribute('imageUrl', $this->brandImage($brand->image));
        });
    }

    private function reviews(array $ids): Collection
    {
        $query = Review::with('product')->latest();
        $ids = $this->ids($ids);

        if ($ids) {
            $models = $query->whereIn('id', $ids)->get()->keyBy('id');
            return collect($ids)->map(fn ($id) => $models->get($id))->filter()->values();
        }

        return $query->take(6)->get();
    }

    private function orderedModels(Collection $models, array $ids): Collection
    {
        return collect($ids)->map(fn ($id) => $models->get($id))->filter()->values();
    }

    private function serialiseBanner($banner): ?array
    {
        if (!$banner || !$banner->image) {
            return null;
        }

        return [
            'id' => $banner->id,
            'imageUrl' => url('/setting/' . rawurlencode(basename($banner->image))),
        ];
    }

    private function brandImage(?string $image): ?string
    {
        if (!$image || !is_file(public_path('brand/' . basename($image)))) {
            return null;
        }

        return url('/brand/' . rawurlencode(basename($image)));
    }

    private function ids(array $values): array
    {
        return array_values(array_unique(array_map('intval', array_filter($values, static fn ($value) => $value !== null && $value !== ''))));
    }
}
