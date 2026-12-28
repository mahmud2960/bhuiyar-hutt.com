@php
    $editing = isset($landingPage);
    $page = $editing ? $landingPage : null;
    $deliveryMode = old('delivery_mode', $page?->hasFreeDelivery() ? 'free' : 'standard');

    $selectedTemplate = old(
        'template',
        $page ? $page->template : 'premium_dark'
    );

    $featuresText = $page
        ? collect($page->features ?: [])->map(function ($feature) {
            return ($feature['title'] ?? '') . ' | ' .
                ($feature['description'] ?? '');
        })->implode("\n")
        : '';

    $badgesText = $page
        ? collect($page->trust_badges ?: [])->map(function ($badge) {
            return ($badge['icon'] ?? '✓') . ' | ' .
                ($badge['text'] ?? '');
        })->implode("\n")
        : '';

    $benefitsText = $page
        ? implode("\n", $page->benefits ?: [])
        : '';

    $gallery = $page ? ($page->gallery_images ?: []) : [];
    $specificationsText = collect($page?->sections['specifications'] ?? [])->map(
        fn ($row) => ($row['title'] ?? '') . ' | ' . ($row['description'] ?? '')
    )->implode("\n");

    $templates = [
        'premium_dark' => [
            'name' => 'Premium Dark',
            'description' => 'Black + Gold, elegant presentation.',
            'background' => '#171410',
            'accent' => '#d7b572',
        ],
        'modern_clean' => [
            'name' => 'Modern Clean',
            'description' => 'White + Blue, minimal product focus.',
            'background' => '#f0f5ff',
            'accent' => '#3563ed',
        ],
        'flash_sale' => [
            'name' => 'Flash Sale',
            'description' => 'Orange + Red, bold offer presentation.',
            'background' => '#fff3e8',
            'accent' => '#ea580c',
        ],
        'storefront_minimal' => [
            'name' => 'Storefront Minimal',
            'description' => 'White storefront with a photo gallery, black Buy Now button and product video.',
            'background' => '#ffffff',
            'accent' => '#111111',
        ],
        'neon_tech' => [
            'name' => 'Neon Tech',
            'description' => 'Dark grid, blue glow, feature cards and a compact checkout.',
            'background' => '#0a0e1a',
            'accent' => 'linear-gradient(110deg,#285de8,#36b9e9)',
        ],
    ];

    $selectedProductId = old(
        'product_id',
        $page ? $page->product_id : ''
    );

    $selectedHeroType = old(
        'hero_media_type',
        $page ? $page->hero_media_type : 'image'
    );
@endphp

<style>
    .lp-form-card {
        background: #fff;
        border: 1px solid #e5eaf3 !important;
        border-radius: 18px !important;
        margin-bottom: 22px;
        overflow: hidden;
    }

    .lp-form-card .card-header {
        background: #f8fafc;
        padding: 17px 20px;
        border-bottom: 1px solid #e5eaf3;
    }

    .lp-form-card .card-header h5 {
        font-weight: 800;
        font-size: 16px;
        margin: 0;
    }

    .lp-form-card .card-body {
        padding: 22px;
    }

    .lp-form-label {
        display: block;
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 7px;
        color: #334155;
    }

    .lp-hint {
        font-size: 12px;
        margin-top: 6px;
        color: #64748b;
    }

    .lp-gallery-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
        gap: 12px;
    }

    .lp-gallery-item {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 8px;
        background: #f8fafc;
    }

    .lp-gallery-item img {
        width: 100%;
        height: 105px;
        object-fit: cover;
        border-radius: 9px;
    }

    .lp-template-card {
        display: block;
        height: 100%;
        padding: 12px;
        border: 2px solid #e2e8f0;
        border-radius: 18px;
        background: #fff;
        cursor: pointer;
        transition: .2s;
    }

    .lp-template-card.lp-selected {
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79,70,229,.12);
    }

    .lp-template-thumbnail {
        height: 180px;
        overflow: hidden;
        border-radius: 12px;
        padding: 12px;
    }

    .lp-template-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 13px;
    }

    .lp-template-photo {
        width: 42%;
        height: 72px;
        border-radius: 8px;
        background: rgba(128,128,128,.20);
    }

    .lp-template-line {
        height: 8px;
        width: 100%;
        margin-bottom: 9px;
        border-radius: 5px;
        background: rgba(128,128,128,.27);
    }

    .lp-template-cta {
        display: block;
        width: 65%;
        height: 22px;
        border-radius: 7px;
        margin-top: 10px;
    }

    .lp-template-footer {
        margin-top: 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .lp-save-bar {
        position: sticky;
        bottom: 0;
        z-index: 20;
        padding: 15px;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        background: rgba(255,255,255,.97);
        box-shadow: 0 -8px 24px rgba(15,23,42,.07);
    }

    @media(max-width:768px) {
        .lp-form-card .card-body {
            padding: 15px;
        }
    }
</style>

<!-- 01. BASIC INFORMATION -->
<div class="card lp-form-card">
    <div class="card-header">
        <h5>01. Basic Information</h5>
    </div>

    <div class="card-body">
        <div class="row g-3">

            <div class="col-12">
                <label class="lp-form-label">Select Product *</label>

                <select name="product_id"
                        class="form-select"
                        required>
                    <option value="">Select Product</option>

                    @foreach($products as $product)
                        <option
                            value="{{ $product->id }}"
                            {{ (string) $selectedProductId === (string) $product->id ? 'selected' : '' }}
                        >
                            #{{ $product->id }} - {{ $product->name }}
                            {{ (int) $product->status !== 1 ? '(Inactive)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="lp-form-label" for="lpDeliveryMode">Delivery Charge</label>
                <select id="lpDeliveryMode" name="delivery_mode" class="form-select">
                    <option value="standard" {{ $deliveryMode === 'standard' ? 'selected' : '' }}>Standard Delivery Charge</option>
                    <option value="free" {{ $deliveryMode === 'free' ? 'selected' : '' }}>Free Delivery (৳0)</option>
                </select>
                <div class="lp-hint">Applies only to orders placed on this landing page.</div>
            </div>

            <div class="col-md-6" id="lpFreeDeliveryPriceField" @if($deliveryMode !== 'free') hidden @endif>
                <label class="lp-form-label" for="lpFreeDeliveryPrice">Landing Page Price per Unit (৳)</label>
                <input type="number" name="free_delivery_unit_price" id="lpFreeDeliveryPrice"
                       class="form-control" min="0.01" max="999999.99" step="0.01"
                       value="{{ old('free_delivery_unit_price', $page?->sections['checkout']['unit_price'] ?? '') }}"
                       aria-describedby="lpFreeDeliveryPriceHint" @if($deliveryMode !== 'free') disabled @endif>
                <div id="lpFreeDeliveryPriceHint" class="lp-hint">Optional. Leave blank to use the product’s current price. No delivery charge is added.</div>
            </div>

            <div class="col-12">
                <label class="lp-form-label" for="lpDeliveryNote">Delivery Note</label>
                <textarea name="delivery_note" id="lpDeliveryNote" class="form-control"
                          rows="3" maxlength="500" aria-describedby="lpDeliveryNoteHint"
                          placeholder="যেমন: অর্ডার করার আগে ঠিকানা ও মোবাইল নম্বর মিলিয়ে নিন।">{{ old('delivery_note', $page?->deliveryNote()) }}</textarea>
                <div id="lpDeliveryNoteHint" class="lp-hint">Optional. Shown to customers above the order button. Leave blank to hide it.</div>
                @error('delivery_note')
                    <div class="text-danger small" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="lp-form-label">Landing Page Title *</label>

                <input type="text"
                       name="title"
                       id="lpTitle"
                       class="form-control"
                       maxlength="191"
                       required
                       value="{{ old('title', $page ? $page->title : '') }}">
            </div>

            <div class="col-md-6">
                <label class="lp-form-label">URL Slug *</label>

                <div class="input-group">
                    <input type="text"
                           name="slug"
                           id="lpSlug"
                           class="form-control"
                           maxlength="191"
                           pattern="[a-z0-9-]+"
                           required
                           value="{{ old('slug', $page ? $page->slug : '') }}">

                    <button type="button"
                            class="btn btn-outline-secondary"
                            id="lpRegenerateSlug">
                        Auto
                    </button>
                </div>

                <div class="lp-hint">
                    Page URL: /lp/<span id="lpSlugDisplay">{{ old('slug', $page ? $page->slug : 'your-page') }}</span>
                </div>
            </div>

            <div class="col-12">
                <label class="lp-form-label">Main Headline</label>

                <input type="text"
                       name="headline"
                       class="form-control"
                       maxlength="191"
                       value="{{ old('headline', $page ? $page->headline : '') }}">
            </div>

            <div class="col-12">
                <label class="lp-form-label">Subtitle</label>

                <textarea name="subtitle"
                          class="form-control"
                          rows="3">{{ old('subtitle', $page ? $page->subtitle : '') }}</textarea>
            </div>

            <div class="col-12">
                <label class="lp-form-label">Sales Description</label>

                <textarea name="description"
                          class="form-control"
                          rows="5">{{ old('description', $page ? $page->description : '') }}</textarea>
            </div>

            <div class="col-12">
                <label class="lp-form-label">Product Benefits</label>

                <textarea name="benefits_text"
                          class="form-control"
                          rows="4"
                          placeholder="One benefit per line">{{ old('benefits_text', $benefitsText) }}</textarea>
            </div>

        </div>
    </div>
</div>

<!-- 02. HERO MEDIA -->
<div class="card lp-form-card">
    <div class="card-header">
        <h5>02. Hero Media & YouTube Video</h5>
    </div>

    <div class="card-body">
        <div class="row g-3">

            <div class="col-md-6">
                <label class="lp-form-label">Hero Media Type</label>

                <select name="hero_media_type" class="form-select">
                    <option value="image"
                        {{ $selectedHeroType === 'image' ? 'selected' : '' }}>
                        Product Image / Banner
                    </option>

                    <option value="video"
                        {{ $selectedHeroType === 'video' ? 'selected' : '' }}>
                        YouTube Video
                    </option>
                </select>
            </div>

            <div class="col-md-6">
                <label class="lp-form-label">YouTube Video URL</label>

                <input type="url"
                       name="video_url"
                       class="form-control"
                       maxlength="191"
                       placeholder="https://www.youtube.com/watch?v=..."
                       value="{{ old('video_url', $page ? $page->video_url : '') }}">
            </div>

            <div class="col-12">
                <label class="lp-form-label">Hero Banner Image</label>

                <input type="file"
                       name="banner_image"
                       class="form-control"
                       accept="image/jpeg,image/png,image/webp">

                <div class="lp-hint">
                    JPG, PNG or WebP. Maximum 4 MB.
                    Leave empty to keep the existing banner.
                </div>
            </div>

            @if($page && $page->banner_image)
                <div class="col-12">
                    <img src="{{ \App\Models\LandingPage::mediaUrl($page->banner_image) }}"
                         alt="Existing Banner"
                         style="max-width:100%;max-height:220px;object-fit:contain;border-radius:12px;">
                </div>
            @endif

        </div>
    </div>
</div>

<!-- 03. FEATURES AND BADGES -->
<div class="card lp-form-card">
    <div class="card-header">
        <h5>03. Product Features & Trust Badges</h5>
    </div>

    <div class="card-body">
        <input type="hidden" name="advanced_settings_present" value="1">

        <div class="row g-4">

            <div class="col-md-6">
                <label class="lp-form-label">Features Section</label>

                <input type="hidden" name="features_enabled" value="0">

                <label class="form-check mb-3">
                    <input type="checkbox"
                           name="features_enabled"
                           class="form-check-input"
                           value="1"
                           {{ old('features_enabled', $page ? $page->features_enabled : true) ? 'checked' : '' }}>

                    <span class="form-check-label">Show Features</span>
                </label>

                <textarea name="features_text"
                          class="form-control"
                          rows="7"
                          placeholder="Premium Fabric | Soft and comfortable&#10;Modern Design | Beautiful premium finish">{{ old('features_text', $featuresText) }}</textarea>

                <div class="lp-hint">
                    Each line: Feature Title | Description
                </div>
            </div>

            <div class="col-md-6">
                <label class="lp-form-label">Trust Badges Section</label>

                <input type="hidden" name="trust_badges_enabled" value="0">

                <label class="form-check mb-3">
                    <input type="checkbox"
                           name="trust_badges_enabled"
                           class="form-check-input"
                           value="1"
                           {{ old('trust_badges_enabled', $page ? $page->trust_badges_enabled : true) ? 'checked' : '' }}>

                    <span class="form-check-label">Show Trust Badges</span>
                </label>

                <textarea name="trust_badges_text"
                          class="form-control"
                          rows="7"
                          placeholder="🚚 | সারা বাংলাদেশে হোম ডেলিভারি&#10;💵 | ক্যাশ অন ডেলিভারি">{{ old('trust_badges_text', $badgesText) }}</textarea>

                <div class="lp-hint">
                    Each line: Emoji | Badge Text
                </div>
            </div>

        </div>
    </div>
</div>

<div class="card lp-form-card">
    <div class="card-body">
        <label for="lpSpecifications" class="lp-form-label">Specifications (Neon Tech)</label>
        <textarea id="lpSpecifications" name="specifications_text" class="form-control" rows="4" maxlength="10000"
                  aria-describedby="lpSpecificationsHint" placeholder="Color | Black&#10;In the box | Charging cable">{{ old('specifications_text', $specificationsText) }}</textarea>
        <div id="lpSpecificationsHint" class="lp-hint">Optional. One specification per line: Label | Value. Only shown on Neon Tech.</div>
        @error('specifications_text') <div class="text-danger small">{{ $message }}</div> @enderror
    </div>
</div>

<!-- 04. GALLERY -->
<div class="card lp-form-card">
    <div class="card-header">
        <h5>04. Product Gallery</h5>
    </div>

    <div class="card-body">
        <input type="hidden" name="gallery_enabled" value="0">

        <label class="form-check mb-3">
            <input type="checkbox"
                   name="gallery_enabled"
                   class="form-check-input"
                   value="1"
                   {{ old('gallery_enabled', $page ? $page->gallery_enabled : true) ? 'checked' : '' }}>

            <span class="form-check-label">
                Show Gallery Section
            </span>
        </label>

        <label class="lp-form-label">Upload Gallery Images</label>

        <input type="file"
               name="gallery_images[]"
               class="form-control"
               accept="image/jpeg,image/png,image/webp"
               multiple>

        <div class="lp-hint">
            Maximum 12 images per upload, 4 MB each.
        </div>

        @if($editing && is_array($gallery) && count($gallery))
            <div class="lp-gallery-grid mt-3">
                @foreach($gallery as $image)
                    <div class="lp-gallery-item">
                        <img src="{{ \App\Models\LandingPage::mediaUrl($image) }}"
                             alt="Gallery Image">

                        <label class="form-check mt-2">
                            <input type="checkbox"
                                   class="form-check-input"
                                   name="remove_gallery_images[]"
                                   value="{{ $image }}">

                            <span class="form-check-label small text-danger">
                                Remove
                            </span>
                        </label>
                    </div>
                @endforeach
            </div>
        @endif

    </div>
</div>

<!-- 05. OFFERS -->
<div class="card lp-form-card">
    <div class="card-header">
        <h5>05. Offer & Countdown</h5>
    </div>

    <div class="card-body">
        <input type="hidden" name="offer_enabled" value="0">

        <label class="form-check mb-3">
            <input type="checkbox"
                   name="offer_enabled"
                   class="form-check-input"
                   value="1"
                   {{ old('offer_enabled', $page ? $page->offer_enabled : false) ? 'checked' : '' }}>

            <span class="form-check-label">
                Enable Offer / Countdown Section
            </span>
        </label>

        <div class="row g-3">

            <div class="col-md-6">
                <label class="lp-form-label">Offer Message</label>

                <input type="text"
                       name="offer_text"
                       class="form-control"
                       maxlength="191"
                       value="{{ old('offer_text', $page ? $page->offer_text : '') }}"
                       placeholder="🔥 বিশেষ অফার চলছে">
            </div>

            <div class="col-md-6">
                <label class="lp-form-label">Offer Deadline</label>

                <input type="datetime-local"
                       name="offer_deadline"
                       class="form-control"
                       value="{{ old('offer_deadline', ($page && $page->offer_deadline) ? $page->offer_deadline->format('Y-m-d\TH:i') : '') }}">
            </div>

            <div class="col-md-6">
                <label class="lp-form-label">Order Button Text</label>

                <input type="text"
                       name="button_text"
                       class="form-control"
                       maxlength="191"
                       value="{{ old('button_text', $page ? $page->button_text : 'এখনই অর্ডার করুন') }}">
            </div>

        </div>
    </div>
</div>

<!-- 06. DESIGN COLORS AND SEO -->
<div class="card lp-form-card">
    <div class="card-header">
        <h5>06. Colors & SEO</h5>
    </div>

    <div class="card-body">
        <div class="row g-3">

            <div class="col-md-6">
                <label class="lp-form-label">Theme Color</label>

                <input type="color"
                       name="theme_color"
                       class="form-control form-control-color"
                       value="{{ old('theme_color', $page ? $page->theme_color : '#4f46e5') }}">
            </div>

            <div class="col-md-6">
                <label class="lp-form-label">Order Button Color</label>

                <input type="color"
                       name="button_color"
                       class="form-control form-control-color"
                       value="{{ old('button_color', $page ? $page->button_color : '#16a34a') }}">
            </div>

            <div class="col-12">
                <label class="lp-form-label">SEO Title</label>

                <input type="text"
                       name="seo_title"
                       class="form-control"
                       maxlength="191"
                       value="{{ old('seo_title', $page ? $page->seo_title : '') }}">
            </div>

            <div class="col-12">
                <label class="lp-form-label">SEO Description</label>

                <textarea name="seo_description"
                          rows="3"
                          class="form-control">{{ old('seo_description', $page ? $page->seo_description : '') }}</textarea>
            </div>

        </div>
    </div>
</div>

<!-- 07. DESIGN SELECTION -->
<div class="card lp-form-card" id="lpDesignSelection">
    <div class="card-header">
        <h5>07. Choose Landing Page Design</h5>
    </div>

    <div class="card-body">
        <p class="text-muted small">
            Preview a theme and choose the design for this landing page.
        </p>

        <div class="row g-3">

            @foreach($templates as $key => $template)
                <div class="col-lg-4 col-md-6">

                    <div class="lp-template-card {{ $selectedTemplate === $key ? 'lp-selected' : '' }}">

                        <div class="lp-template-thumbnail"
                             style="background:{{ $template['background'] }};color:{{ in_array($key, ['premium_dark', 'neon_tech'], true) ? '#fff' : '#172033' }};">

                            <div class="lp-template-header">
                                <strong style="font-size:12px;">
                                    MASEMART
                                </strong>
                                <span style="font-size:10px;">
                                    ORDER
                                </span>
                            </div>

                            <div class="d-flex gap-2">
                                <div class="lp-template-photo"></div>

                                <div style="width:55%;">
                                    <div class="lp-template-line"></div>
                                    <div class="lp-template-line" style="width:78%;"></div>
                                    <div class="lp-template-line" style="width:58%;"></div>

                                    <span class="lp-template-cta"
                                          style="background:{{ $template['accent'] }};"></span>
                                </div>
                            </div>

                            <div class="lp-template-line mt-3"></div>
                            <div class="lp-template-line" style="width:65%;"></div>

                            <div style="margin-top:12px;background:rgba(128,128,128,.15);height:26px;border-radius:8px;"></div>
                        </div>

                        <div class="lp-template-footer">
                            <strong>{{ $template['name'] }}</strong>

                            <input type="radio"
                                   name="template"
                                   value="{{ $key }}"
                                   {{ $selectedTemplate === $key ? 'checked' : '' }}
                                   required>
                        </div>

                        <p class="small text-muted mt-2 mb-3">
                            {{ $template['description'] }}
                        </p>

                        <button type="button"
                                class="btn btn-outline-primary btn-sm w-100 lp-preview-trigger"
                                data-template="{{ $key }}">
                            Preview Design
                        </button>
                    </div>

                </div>
            @endforeach

        </div>

        <div class="alert alert-light border mt-3 mb-0 small">
            All templates will contain the same product details,
            YouTube video, features, gallery and bottom order form.
        </div>
    </div>
</div>

<div class="lp-save-bar d-flex justify-content-between align-items-center gap-3 flex-wrap">
    <a href="{{ route('admin.landing-pages.index') }}"
       class="btn btn-outline-secondary">
        Cancel
    </a>

    <button type="submit"
            id="lpSaveButton"
            class="btn btn-primary px-4">
        <i class="bx bx-save me-1"></i>
        {{ $editing ? 'Save Changes' : 'Save Landing Page as Draft' }}
    </button>
</div>

<!-- DESIGN PREVIEW MODAL -->
<div class="modal fade" id="lpDesignModal" tabindex="-1"
     aria-labelledby="lpDesignModalTitle" aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="lpDesignModalTitle">
                    Design Preview
                </h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div id="lpPreviewCanvas"
                     style="border-radius:16px;padding:28px;min-height:300px;">

                    <div class="d-flex justify-content-between align-items-center">
                        <strong>MASEMART</strong>
                        <span>Order Now</span>
                    </div>

                    <hr>

                    <div class="row align-items-center g-3">
                        <div class="col-5">
                            <div style="height:150px;border-radius:14px;background:rgba(128,128,128,.18);display:flex;align-items:center;justify-content:center;">
                                <i class="bx bx-play-circle" style="font-size:48px;"></i>
                            </div>
                        </div>

                        <div class="col-7">
                            <h4 id="lpPreviewProductTitle">
                                Your Product
                            </h4>

                            <p style="opacity:.7;font-size:13px;">
                                Product images, YouTube video,
                                features and offer
                            </p>

                            <span id="lpPreviewCta"
                                  style="display:inline-block;padding:10px 16px;border-radius:9px;">
                                এখনই অর্ডার করুন
                            </span>
                        </div>
                    </div>

                    <hr>

                    <div class="text-center">
                        <strong>Features • Gallery • Customer Trust</strong>

                        <p class="small mt-2" style="opacity:.7;">
                            Bottom section: Name, Phone, Address
                            and Order Summary
                        </p>
                    </div>

                </div>

                <p class="text-muted small mt-3 mb-0">
                    This is a concept preview. Save the page to preview the full design with your content.
                </p>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const title = document.getElementById('lpTitle');
    const slug = document.getElementById('lpSlug');
    const slugDisplay = document.getElementById('lpSlugDisplay');
    const regenerate = document.getElementById('lpRegenerateSlug');

    function makeSlug(value) {
        return value.toLowerCase()
            .trim()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .substring(0, 191);
    }

    let manualSlug = false;

    if (title && slug) {
        title.addEventListener('input', function () {
            if (!manualSlug) {
                slug.value = makeSlug(title.value);

                if (slugDisplay) {
                    slugDisplay.textContent = slug.value;
                }
            }
        });

        slug.addEventListener('input', function () {
            manualSlug = true;

            if (slugDisplay) {
                slugDisplay.textContent = slug.value;
            }
        });
    }

    if (regenerate && title && slug) {
        regenerate.addEventListener('click', function () {
            manualSlug = false;
            slug.value = makeSlug(title.value);

            if (slugDisplay) {
                slugDisplay.textContent = slug.value;
            }
        });
    }

    const designStyles = {
        premium_dark: {
            name: 'Premium Dark',
            bg: '#171410',
            color: '#f8f2e9',
            accent: '#d7b572'
        },
        modern_clean: {
            name: 'Modern Clean',
            bg: '#f0f5ff',
            color: '#162442',
            accent: '#3563ed'
        },
        flash_sale: {
            name: 'Flash Sale',
            bg: '#fff3e8',
            color: '#432016',
            accent: '#ea580c'
        },
        storefront_minimal: {
            name: 'Storefront Minimal',
            bg: '#ffffff',
            color: '#181824',
            accent: '#111111'
        },
        neon_tech: {
            name: 'Neon Tech',
            bg: '#0a0e1a',
            color: '#f2f6ff',
            accent: 'linear-gradient(110deg,#285de8,#36b9e9)'
        }
    };

    document.querySelectorAll('.lp-preview-trigger').forEach(function (button) {
        button.addEventListener('click', function (event) {
            event.preventDefault();

            const design = designStyles[this.dataset.template];

            if (!design) {
                return;
            }

            const canvas = document.getElementById('lpPreviewCanvas');
            const heading = document.getElementById('lpDesignModalTitle');
            const cta = document.getElementById('lpPreviewCta');
            const productTitle = document.getElementById('lpPreviewProductTitle');

            canvas.style.background = design.bg;
            canvas.style.color = design.color;
            cta.style.background = design.accent;
            cta.style.color = design.name === 'Premium Dark' ? '#171410' : '#fff';

            heading.textContent = design.name + ' - Concept Preview';
            productTitle.textContent = title.value.trim() || 'Your Product';

            const modalElement = document.getElementById('lpDesignModal');

            if (typeof bootstrap !== 'undefined') {
                const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
                modal.show();
            }
        });
    });

    // Highlight selected design.
    document.querySelectorAll('input[name="template"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.querySelectorAll('.lp-template-card').forEach(function (card) {
                card.classList.remove('lp-selected');
            });

            const card = radio.closest('.lp-template-card');

            if (card) {
                card.classList.add('lp-selected');
            }
        });
    });

    const form = document.getElementById('lpAdvancedForm');
    const saveButton = document.getElementById('lpSaveButton');
    const deliveryMode = document.getElementById('lpDeliveryMode');
    const freePriceField = document.getElementById('lpFreeDeliveryPriceField');
    const freePrice = document.getElementById('lpFreeDeliveryPrice');

    function syncDeliveryMode() {
        const isFree = deliveryMode.value === 'free';
        freePriceField.hidden = !isFree;
        freePrice.disabled = !isFree;
    }

    deliveryMode.addEventListener('change', syncDeliveryMode);
    syncDeliveryMode();

    if (form && saveButton) {
        form.addEventListener('submit', function () {
            if (!form.checkValidity()) {
                return;
            }

            saveButton.disabled = true;
            saveButton.textContent = 'Saving...';
        });
    }
});
</script>
