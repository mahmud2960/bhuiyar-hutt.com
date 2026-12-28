<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LandingPageController extends Controller
{
    private const TEMPLATES = [
        'premium_dark',
        'modern_clean',
        'flash_sale',
        'storefront_minimal',
        'neon_tech',
    ];

    private const MAX_GALLERY_IMAGES = 12;

    public function index(Request $request)
    {
        $query = LandingPage::with('product')->latest();

        if ($request->filled('search')) {
            $search = trim((string) $request->search);

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                    ->orWhere('slug', 'like', '%' . $search . '%');
            });
        }

        if (
            $request->filled('status') &&
            in_array(
                $request->status,
                ['draft', 'published', 'unpublished'],
                true
            )
        ) {
            $query->where('status', $request->status);
        }

        $landingPages = $query->paginate(15);

        return view(
            'admin.landing-pages.index',
            compact('landingPages')
        );
    }

    public function create()
    {
        $products = Product::orderBy('name')
            ->get([
                'id',
                'name',
                'slug',
                'image',
                'status',
            ]);

        return view(
            'admin.landing-pages.create',
            compact('products')
        );
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        $data['status'] = 'draft';
        $data['published_at'] = null;

        $data['template'] = $data['template']
            ?? 'premium_dark';

        $data['hero_media_type'] = $data['hero_media_type']
            ?? 'image';

        $data['benefits'] = $data['benefits'] ?? [];
        $data['features'] = $data['features'] ?? [];
        $data['trust_badges'] = $data['trust_badges'] ?? [];
        $data['gallery_images'] = [];

        $uploadedFiles = [];

        try {
            if ($request->hasFile('banner_image')) {
                $path = $request->file('banner_image')
                    ->store('landing-pages/banners', 'public');

                if (!$path) {
                    throw new \RuntimeException(
                        'Banner upload failed.'
                    );
                }

                $data['banner_image'] = $path;
                $uploadedFiles[] = $path;
            }

            if ($request->hasFile('gallery_images')) {
                foreach (
                    $request->file('gallery_images') as $file
                ) {
                    $path = $file->store(
                        'landing-pages/gallery',
                        'public'
                    );

                    if (!$path) {
                        throw new \RuntimeException(
                            'Gallery upload failed.'
                        );
                    }

                    $uploadedFiles[] = $path;
                    $data['gallery_images'][] = $path;
                }
            }

            $landingPage = DB::transaction(
                function () use ($data) {
                    return LandingPage::create($data);
                }
            );

            return redirect()
                ->route(
                    'admin.landing-pages.edit',
                    $landingPage->id
                )
                ->with(
                    'success',
                    'Landing page created successfully.'
                );

        } catch (\Throwable $exception) {
            $this->deleteUploadedFiles($uploadedFiles);

            throw $exception;
        }
    }

    public function edit(LandingPage $landingPage)
    {
        $landingPage->load('product');

        $products = Product::orderBy('name')
            ->get([
                'id',
                'name',
                'slug',
                'image',
                'status',
            ]);

        return view(
            'admin.landing-pages.edit',
            compact('landingPage', 'products')
        );
    }

    public function update(
        Request $request,
        LandingPage $landingPage
    ) {
        $data = $this->validatedData(
            $request,
            $landingPage->id,
            $landingPage
        );

        $existingGallery = $landingPage->gallery_images;

        if (!is_array($existingGallery)) {
            $existingGallery = [];
        }

        $removeGallery = $request->input(
            'remove_gallery_images',
            []
        );

        if (!is_array($removeGallery)) {
            $removeGallery = [];
        }

        $removeGallery = array_values(
            array_intersect(
                $existingGallery,
                $removeGallery
            )
        );

        $galleryToKeep = array_values(
            array_diff(
                $existingGallery,
                $removeGallery
            )
        );

        $newGalleryCount = $request->hasFile('gallery_images')
            ? count($request->file('gallery_images'))
            : 0;

        if (
            count($galleryToKeep) + $newGalleryCount
            > self::MAX_GALLERY_IMAGES
        ) {
            throw ValidationException::withMessages([
                'gallery_images' =>
                    'A landing page can contain a maximum of '
                    . self::MAX_GALLERY_IMAGES
                    . ' gallery images.',
            ]);
        }

        $uploadedFiles = [];

        try {
            if ($request->hasFile('banner_image')) {
                $path = $request->file('banner_image')
                    ->store('landing-pages/banners', 'public');

                if (!$path) {
                    throw new \RuntimeException(
                        'Banner upload failed.'
                    );
                }

                $uploadedFiles[] = $path;
                $data['banner_image'] = $path;
            }

            if ($request->boolean('remove_banner_image')) {
                if (!$request->hasFile('banner_image')) {
                    $data['banner_image'] = null;
                }
            }

            if ($request->hasFile('gallery_images')) {
                foreach (
                    $request->file('gallery_images') as $file
                ) {
                    $path = $file->store(
                        'landing-pages/gallery',
                        'public'
                    );

                    if (!$path) {
                        throw new \RuntimeException(
                            'Gallery upload failed.'
                        );
                    }

                    $uploadedFiles[] = $path;
                    $galleryToKeep[] = $path;
                }
            }

            if (
                $request->has('remove_gallery_images') ||
                $request->hasFile('gallery_images')
            ) {
                $data['gallery_images'] = array_values(
                    $galleryToKeep
                );
            }

            DB::transaction(function () use (
                $landingPage,
                $data
            ) {
                $landingPage->update($data);
            });

            /*
             * Old files are intentionally retained.
             * They may be referenced elsewhere.
             * Unused media can be cleaned up
             * separately after reference checks.
             */

            return redirect()
                ->route(
                    'admin.landing-pages.edit',
                    $landingPage->id
                )
                ->with(
                    'success',
                    'Landing page updated successfully.'
                );

        } catch (\Throwable $exception) {
            $this->deleteUploadedFiles($uploadedFiles);

            throw $exception;
        }
    }

    public function publish(LandingPage $landingPage)
    {
        $product = $landingPage->product;

        if (
            !$product ||
            (int) $product->status !== 1
        ) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Activate the selected product before publishing.'
                );
        }

        if (
            !in_array(
                $landingPage->template,
                self::TEMPLATES,
                true
            )
        ) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Please select a valid landing page design.'
                );
        }

        $landingPage->update([
            'status' => 'published',
            'published_at' => now(),
        ]);

        return redirect()
            ->back()
            ->with(
                'success',
                'Landing page published successfully.'
            );
    }

    public function unpublish(LandingPage $landingPage)
    {
        $landingPage->update([
            'status' => 'unpublished',
            'published_at' => null,
        ]);

        return redirect()
            ->back()
            ->with(
                'success',
                'Landing page unpublished successfully.'
            );
    }

    private function validatedData(
        Request $request,
        $ignoreId = null,
        ?LandingPage $existingPage = null
    ): array {
        $slugRule = Rule::unique(
            'landing_pages',
            'slug'
        );

        if ($ignoreId !== null) {
            $slugRule->ignore($ignoreId);
        }

        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                'exists:products,id',
            ],

            'delivery_mode' => ['sometimes', 'required', Rule::in(['standard', 'free'])],
            'free_delivery_unit_price' => [
                'exclude_unless:delivery_mode,free',
                'nullable',
                'numeric',
                'between:0.01,999999.99',
                'regex:/^\d+(?:\.\d{1,2})?$/',
            ],
            'delivery_note' => ['nullable', 'string', 'max:500'],

            'title' => [
                'required',
                'string',
                'max:191',
            ],

            'slug' => [
                'required',
                'string',
                'max:191',
                'regex:/^[a-z0-9-]+$/',
                $slugRule,
            ],

            'headline' => [
                'nullable',
                'string',
                'max:191',
            ],

            'subtitle' => [
                'nullable',
                'string',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'benefits_text' => [
                'nullable',
                'string',
                'max:30000',
            ],

            'hero_media_type' => [
                'sometimes',
                'required',
                Rule::in(['image', 'video']),
            ],

            'video_url' => [
                'nullable',
                'url',
                'max:191',
            ],

            'banner_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
            ],

            'remove_banner_image' => [
                'sometimes',
                'boolean',
            ],

            'features_text' => [
                'nullable',
                'string',
                'max:30000',
            ],

            'specifications_text' => ['nullable', 'string', 'max:10000'],

            'trust_badges_text' => [
                'nullable',
                'string',
                'max:15000',
            ],

            'features_enabled' => [
                'sometimes',
                'boolean',
            ],

            'trust_badges_enabled' => [
                'sometimes',
                'boolean',
            ],

            'gallery_enabled' => [
                'sometimes',
                'boolean',
            ],

            'gallery_images' => [
                'sometimes',
                'array',
                'max:12',
            ],

            'gallery_images.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
            ],

            'remove_gallery_images' => [
                'sometimes',
                'array',
            ],

            'remove_gallery_images.*' => [
                'string',
                'max:255',
            ],

            'offer_enabled' => [
                'sometimes',
                'boolean',
            ],

            'offer_text' => [
                'nullable',
                'string',
                'max:191',
            ],

            'offer_deadline' => [
                'nullable',
                'date',
            ],

            'button_text' => [
                'nullable',
                'string',
                'max:191',
            ],

            'theme_color' => [
                'nullable',
                'regex:/^#[0-9a-fA-F]{6}$/',
            ],

            'button_color' => [
                'nullable',
                'regex:/^#[0-9a-fA-F]{6}$/',
            ],

            'seo_title' => [
                'nullable',
                'string',
                'max:191',
            ],

            'seo_description' => [
                'nullable',
                'string',
            ],

            'template' => [
                'sometimes',
                'required',
                Rule::in(self::TEMPLATES),
            ],

            'advanced_settings_present' => [
                'sometimes',
                'boolean',
            ],
        ]);

        $data = $validated;

        $data['slug'] = Str::lower(
            trim($validated['slug'])
        );

        /*
         * Convert multiline form inputs
         * to database-friendly arrays.
         */
        if ($request->has('benefits_text')) {
            $data['benefits'] = $this->textLines(
                $validated['benefits_text'] ?? ''
            );
        }

        if ($request->has('features_text')) {
            $data['features'] = $this->parseFeatures(
                $validated['features_text'] ?? ''
            );
        }

        $sections = $existingPage?->sections;
        $sections = is_array($sections) ? $sections : [];

        if (isset($validated['delivery_mode']) || array_key_exists('delivery_note', $validated)) {
            $checkout = $sections['checkout'] ?? [];
            $checkout = is_array($checkout) ? $checkout : [];

            if (isset($validated['delivery_mode'])) {
                $checkout['delivery_mode'] = $validated['delivery_mode'];
                $checkout['unit_price'] = isset($validated['free_delivery_unit_price'])
                    ? (float) $validated['free_delivery_unit_price']
                    : null;
            }

            if (array_key_exists('delivery_note', $validated)) {
                $note = trim($validated['delivery_note'] ?? '');
                if ($note === '') {
                    unset($checkout['delivery_note']);
                } else {
                    $checkout['delivery_note'] = $note;
                }
            }

            $sections['checkout'] = $checkout;
            $data['sections'] = $sections;
        }

        if ($request->has('specifications_text') && ($validated['template'] ?? $existingPage?->template) === 'neon_tech') {
            $sections['specifications'] = array_values(array_filter(
                $this->parseFeatures($validated['specifications_text'] ?? ''),
                fn ($row) => $row['description'] !== ''
            ));
            $data['sections'] = $sections;
        }

        if ($request->has('trust_badges_text')) {
            $data['trust_badges'] = $this->parseBadges(
                $validated['trust_badges_text'] ?? ''
            );
        }

        /*
         * HTML form sends hidden 0 fields
         * followed by checked 1 fields.
         */
        if ($request->boolean('advanced_settings_present')) {
            foreach ([
                'features_enabled',
                'trust_badges_enabled',
                'gallery_enabled',
                'offer_enabled',
            ] as $field) {
                $data[$field] = $request->boolean($field);
            }
        }

        if ($request->has('offer_deadline')) {
            $data['offer_deadline'] =
                $validated['offer_deadline'] ?? null;
        }

        /*
         * Uploads and helper inputs must not
         * be passed through mass assignment.
         */
        unset(
            $data['delivery_mode'],
            $data['free_delivery_unit_price'],
            $data['delivery_note'],
            $data['benefits_text'],
            $data['features_text'],
            $data['specifications_text'],
            $data['trust_badges_text'],
            $data['banner_image'],
            $data['gallery_images'],
            $data['remove_gallery_images'],
            $data['remove_banner_image'],
            $data['advanced_settings_present']
        );

        if (
            $existingPage &&
            $existingPage->status === 'published'
        ) {
            $product = Product::find($data['product_id']);

            if (
                !$product ||
                (int) $product->status !== 1
            ) {
                throw ValidationException::withMessages([
                    'product_id' =>
                        'Published landing pages require an active product.',
                ]);
            }
        }

        return $data;
    }

    private function textLines(?string $text): array
    {
        $lines = preg_split(
            '/\r\n|\r|\n/',
            $text ?? ''
        );

        $lines = array_map(
            'trim',
            $lines ?: []
        );

        return array_values(
            array_filter(
                $lines,
                function ($line) {
                    return $line !== '';
                }
            )
        );
    }

    private function parseFeatures(?string $text): array
    {
        $features = [];

        foreach ($this->textLines($text) as $line) {
            $parts = explode('|', $line, 2);

            $title = trim($parts[0] ?? '');
            $description = trim($parts[1] ?? '');

            if ($title === '') {
                continue;
            }

            $features[] = [
                'title' => $title,
                'description' => $description,
            ];
        }

        return $features;
    }

    private function parseBadges(?string $text): array
    {
        $badges = [];

        foreach ($this->textLines($text) as $line) {
            $parts = explode('|', $line, 2);

            if (count($parts) === 2) {
                $icon = trim($parts[0]);
                $textValue = trim($parts[1]);
            } else {
                $icon = '✓';
                $textValue = trim($line);
            }

            if ($textValue === '') {
                continue;
            }

            $badges[] = [
                'icon' => $icon ?: '✓',
                'text' => $textValue,
            ];
        }

        return $badges;
    }

    private function deleteUploadedFiles(array $files): void
    {
        foreach ($files as $path) {
            if (
                is_string($path) &&
                Str::startsWith($path, 'landing-pages/')
            ) {
                Storage::disk('public')->delete($path);
            }
        }
    }
}
