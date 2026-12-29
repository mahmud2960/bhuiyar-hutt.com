@extends('admin.master')

@php
    $theme = $config['theme'] ?? [];
    $hero = $config['hero'] ?? [];
    $sections = $config['sections'] ?? [];
    $mainBannerIds = array_map('strval', (array) ($hero['main_banner_ids'] ?? []));
@endphp

@push('style')
<style>
    .d4-builder { --d4-orange: #f58220; --d4-ink: #17221d; }
    .d4-builder .card { border: 0; border-radius: 18px; box-shadow: 0 10px 30px rgba(15, 23, 42, .07); }
    .d4-builder-head { display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; }
    .d4-builder-head h4 { margin:0; font-weight:800; }
    .d4-builder-head p { margin:.35rem 0 0; color:#64748b; }
    .d4-color { display:flex; align-items:center; gap:8px; }
    .d4-color input[type=color] { width:42px; height:36px; padding:2px; border:1px solid #dbe2ea; border-radius:8px; background:#fff; }
    .d4-canvas { background:#fbfaf7; border:1px solid #eee8df; border-radius:16px; padding:14px; }
    .d4-canvas-head { background:#fff; border-top:4px solid #1539d8; border-radius:10px 10px 0 0; padding:12px; }
    .d4-canvas-logo { width:110px; height:17px; border-radius:5px; background:#f58220; opacity:.8; }
    .d4-canvas-search { width:36%; height:30px; border-radius:7px; background:#f0f1f1; }
    .d4-canvas-nav { height:30px; margin:10px -14px -14px; padding:7px 14px; background:#002522; color:#fff; font-size:11px; white-space:nowrap; overflow:hidden; }
    .d4-canvas-hero { display:grid; grid-template-columns:2fr 1fr; gap:10px; margin-top:14px; }
    .d4-canvas-hero span, .d4-canvas-section { display:grid; place-items:center; min-height:72px; border-radius:9px; background:linear-gradient(135deg,#dce9df,#f6efe3); color:#28483c; font-size:12px; font-weight:700; }
    .d4-canvas-sections { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; margin-top:10px; }
    .d4-canvas-section { min-height:55px; background:#fff; border:1px dashed #d7d4ce; color:#48535b; text-align:center; padding:8px; }
    .d4-editor-card { margin-top:12px; border:1px solid #e4e8ee; border-radius:14px; background:#fff; overflow:hidden; }
    .d4-editor-card > summary { cursor:pointer; display:flex; align-items:center; justify-content:space-between; gap:12px; padding:14px 16px; font-weight:700; list-style:none; }
    .d4-editor-card > summary::-webkit-details-marker { display:none; }
    .d4-editor-card > summary:after { content:'+'; color:#64748b; font-size:20px; }
    .d4-editor-card[open] > summary:after { content:'−'; }
    .d4-editor-card > summary:hover { background:#fffaf5; }
    .d4-editor-body { padding:0 16px 16px; border-top:1px solid #eef1f4; }
    .d4-editor-meta { color:#94a3b8; font-size:12px; font-weight:500; }
    .d4-visibility-badge { display:inline-flex; align-items:center; margin-left:8px; padding:3px 8px; border-radius:999px; font-size:11px; font-weight:800; line-height:1; vertical-align:middle; }
    .d4-visibility-badge.is-visible { color:#166534; background:#dcfce7; }
    .d4-visibility-badge.is-hidden { color:#991b1b; background:#fee2e2; }
    .d4-multi { min-height:130px; }
    .d4-picker { margin-top:2px; }
    .d4-picker-toolbar { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; margin-bottom:7px; }
    .d4-picker-count { color:#475569; font-size:12px; font-weight:700; }
    .d4-picker-actions { display:flex; gap:6px; flex-wrap:wrap; }
    .d4-picker-actions button { border:0; background:transparent; color:#3157c9; font-size:12px; font-weight:700; padding:0; }
    .d4-picker-actions button:hover { color:#f58220; text-decoration:underline; }
    .d4-picker .select2-container { width:100% !important; }
    .d4-picker .select2-selection--multiple { min-height:48px; border:1px solid #ced6e0; border-radius:9px; padding:3px 6px; }
    .d4-picker .select2-selection--multiple .select2-selection__rendered { display:flex; flex-wrap:wrap; gap:4px; padding:0; }
    .d4-picker .select2-selection--multiple .select2-selection__choice { margin:2px 0; border:1px solid #d8e0ec; border-radius:5px; background:#f3f6fb; color:#26364c; padding:2px 6px 2px 5px; font-size:12px; }
    .d4-picker .select2-selection--multiple .select2-selection__choice__remove { color:#f58220; margin-right:4px; }
    .d4-product-option, .d4-simple-option { display:flex; align-items:center; gap:10px; min-height:42px; }
    .d4-product-option img { width:38px; height:38px; border-radius:6px; object-fit:contain; background:#f8fafc; border:1px solid #edf0f4; flex:0 0 38px; }
    .d4-product-option .d4-option-copy, .d4-simple-option .d4-option-copy { min-width:0; flex:1; }
    .d4-option-title { color:#1e293b; font-size:13px; font-weight:700; line-height:1.25; }
    .d4-option-meta { color:#64748b; font-size:11px; line-height:1.3; white-space:normal; }
    .d4-option-price { color:#f58220; font-size:12px; font-weight:800; white-space:nowrap; }
    .d4-selection-note { color:#64748b; font-size:12px; margin-top:6px; }
    .d4-banner-preview { display:flex; gap:7px; flex-wrap:wrap; margin-top:8px; }
    .d4-banner-preview img { width:86px; height:45px; object-fit:cover; border-radius:6px; border:1px solid #dbe2ea; background:#f8fafc; }
    .d4-section-card.is-new { animation:d4NewSection .7s ease both; }
    @keyframes d4NewSection { from { opacity:0; transform:translateY(-8px); } to { opacity:1; transform:none; } }
    .d4-guide { border:1px solid #dce7ff; border-radius:12px; background:#f7faff; padding:12px 14px; color:#475569; font-size:12px; }
    .d4-guide strong { color:#1e3a8a; }
    .d4-upload-card { border:1px dashed #b9c9ee; border-radius:12px; background:linear-gradient(135deg,#f8fbff,#fff); padding:14px; }
    .d4-upload-card input[type=file] { border:1px solid #cfd8e5; border-radius:8px; background:#fff; padding:9px; }
    .d4-upload-preview { display:flex; flex-wrap:wrap; gap:8px; margin-top:10px; }
    .d4-upload-preview figure { position:relative; width:112px; margin:0; border:1px solid #dbe2ea; border-radius:8px; background:#fff; overflow:hidden; }
    .d4-upload-preview img { display:block; width:112px; height:58px; object-fit:cover; background:#f8fafc; }
    .d4-upload-preview figcaption { padding:4px 6px; color:#64748b; font-size:10px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .d4-help { color:#64748b; font-size:12px; margin-top:5px; }
    .d4-sticky-save { position:sticky; bottom:14px; z-index:3; display:flex; justify-content:flex-end; margin-top:16px; pointer-events:none; }
    .d4-sticky-save button { pointer-events:auto; box-shadow:0 8px 20px rgba(245,130,32,.35); }
    @media (max-width: 767px) {
        .d4-canvas-hero { grid-template-columns:1fr; }
        .d4-canvas-sections { grid-template-columns:repeat(2,1fr); }
    }
</style>
@endpush

@section('content')
<div class="page-wrapper d4-builder">
    <div class="page-content">
        @if (session('success'))
            <x-alert :message="session('success')" title="Success" type="success"></x-alert>
        @endif
        @if (!$ready)
            <div class="alert alert-warning">Run the Design No 4 database migration before saving this builder.</div>
        @endif
        @error('design4_home_config')
            <div class="alert alert-danger">{{ $message }}</div>
        @enderror

        <div class="card mb-3">
            <div class="card-body">
                <div class="d4-builder-head">
                    <div>
                        <h4>Design No 4 Homepage Builder</h4>
                        <p>Click a section to edit its title, visibility, banner and product list. Save once to publish the full homepage.</p>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a class="btn btn-outline-secondary" href="{{ route('admin.storefront-theme') }}">Theme Settings</a>
                        <a class="btn btn-primary" href="{{ url('/') }}" target="_blank" rel="noopener">Open Storefront</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 align-items-start">
            <div class="col-xl-4">
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="mb-3">Homepage Preview</h5>
                        <div class="d4-canvas" aria-label="Design No 4 homepage preview">
                            <div class="d4-canvas-head d-flex align-items-center justify-content-between gap-2">
                                <span class="d4-canvas-logo"></span><span class="d4-canvas-search"></span><span class="text-muted small">Cart · More</span>
                            </div>
                            <div class="d4-canvas-nav">Offer Zone &nbsp; Combos &nbsp; Honey &nbsp; Oil &amp; Ghee &nbsp; Gurr &nbsp; Dates &nbsp; Spices &nbsp; Nuts &amp; Seeds</div>
                            <div class="d4-canvas-hero"><span>Hero Banner</span><span>Side Banner</span></div>
                            <div class="d4-canvas-sections">
                                @foreach ($sections as $section)
                                    @if (filter_var($section['visible'] ?? true, FILTER_VALIDATE_BOOLEAN))
                                        <span class="d4-canvas-section">{{ $section['title'] ?: ucfirst($section['type'] ?? 'Section') }}</span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                        <p class="d4-help mb-0 mt-3">The live storefront uses the same saved section order on desktop and mobile.</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h5 class="mb-3">Design Colors</h5>
                        <div class="row g-3">
                            <div class="col-12 d4-color"><input type="color" name="theme[primary_color]" form="design4-form" value="{{ old('theme.primary_color', $theme['primary_color'] ?? '#f58220') }}"><div><strong>Primary / Button</strong><div class="d4-help">Orange action color</div></div></div>
                            <div class="col-12 d4-color"><input type="color" name="theme[nav_color]" form="design4-form" value="{{ old('theme.nav_color', $theme['nav_color'] ?? '#002522') }}"><div><strong>Navigation</strong><div class="d4-help">Top category bar</div></div></div>
                            <div class="col-12 d4-color"><input type="color" name="theme[page_background]" form="design4-form" value="{{ old('theme.page_background', $theme['page_background'] ?? '#fbfaf7') }}"><div><strong>Page Background</strong><div class="d4-help">Main storefront background</div></div></div>
                            <div class="col-12"><label class="form-label fw-bold">Card radius (px)</label><input class="form-control" type="number" min="0" max="28" name="theme[card_radius]" form="design4-form" value="{{ old('theme.card_radius', $theme['card_radius'] ?? '8') }}"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-8">
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-2">
                            <div>
                                <h5 class="mb-1">Upload Design No. 4 Banners</h5>
                                <p class="d4-help mb-0">Upload the three homepage banners from this page. Each uploaded image will automatically be assigned to its matching Design No. 4 position.</p>
                            </div>
                            <a class="btn btn-outline-secondary btn-sm" href="{{ url('/banner/list') }}" target="_blank" rel="noopener">View Banner Library</a>
                        </div>
                        <form method="post" action="{{ route('admin.storefront-design4.banners.upload') }}" enctype="multipart/form-data" id="d4-banner-upload-form">
                            @csrf
                            <div class="d4-upload-card">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold mb-1" for="d4-hero-banner">Hero Banner</label>
                                        <input class="form-control" id="d4-hero-banner" type="file" name="hero_banner_image" accept="image/jpeg,image/png,image/webp">
                                        <div class="d4-help">Recommended: 1600×680 px</div>
                                        <div class="d4-upload-preview" id="d4-hero-preview"></div>
                                        @error('hero_banner_image')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold mb-1" for="d4-side-banner">Side Banner</label>
                                        <input class="form-control" id="d4-side-banner" type="file" name="side_banner_image" accept="image/jpeg,image/png,image/webp">
                                        <div class="d4-help">Recommended: 800×680 px</div>
                                        <div class="d4-upload-preview" id="d4-side-preview"></div>
                                        @error('side_banner_image')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold mb-1" for="d4-middle-banner">Middle Banner</label>
                                        <input class="form-control" id="d4-middle-banner" type="file" name="middle_banner_image" accept="image/jpeg,image/png,image/webp">
                                        <div class="d4-help">Recommended: 1600×420 px</div>
                                        <div class="d4-upload-preview" id="d4-middle-preview"></div>
                                        @error('middle_banner_image')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                                <div class="d4-help mt-3">Choose one or all three images. Maximum 5 MB per image. JPG, PNG or WebP supported.</div>
                            </div>
                            <button class="btn btn-primary mt-3" type="submit"><i class="bx bx-upload me-1"></i> Upload &amp; Use Banners</button>
                        </form>
                    </div>
                </div>

                <form id="design4-form" method="post" action="{{ route('admin.storefront-design4.update') }}">
                    @csrf
                    <div class="card mb-3">
                        <div class="card-body">
                            <h5 class="mb-1">Hero Banners</h5>
                                <p class="d4-help mb-2">Select multiple main banners for the slider and one right-side banner. Upload new images from the existing Banner List.</p>
                                <div class="d4-guide mb-3"><strong>Quick tip:</strong> type in any selector to search, click several items to keep the exact display order, and use the selection count to confirm what will show on the homepage.</div>
                            <div class="row g-3">
                                <div class="col-md-7">
                                    <label class="form-label fw-bold">Main slider banners</label>
                                    <div class="d4-picker">
                                    <div class="d4-picker-toolbar"><span class="d4-picker-count" data-selection-count>0 selected</span><div class="d4-picker-actions"><button type="button" data-select-all>Select all</button><button type="button" data-clear-selection>Clear</button></div></div>
                                    <select class="form-select d4-multi" name="hero[main_banner_ids][]" multiple data-d4-picker="banners" data-placeholder="Search banner filename">
                                        @foreach ($banners as $banner)
                                            <option value="{{ $banner->id }}" data-image="{{ asset('/setting/'.basename($banner->image)) }}" {{ in_array((string) $banner->id, old('hero.main_banner_ids', $mainBannerIds), true) ? 'selected' : '' }}>Banner #{{ $banner->id }} — {{ basename($banner->image) }}</option>
                                        @endforeach
                                    </select>
                                    <div class="d4-banner-preview" data-banner-preview></div>
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label fw-bold">Right-side banner</label>
                                    <select class="form-select" name="hero[side_banner_id]" data-d4-picker="banner" data-placeholder="Choose a side banner">
                                        <option value="">Automatic / second banner</option>
                                        @foreach ($banners as $banner)
                                            <option value="{{ $banner->id }}" data-image="{{ asset('/setting/'.basename($banner->image)) }}" {{ (string) ($hero['side_banner_id'] ?? '') === (string) $banner->id ? 'selected' : '' }}>Banner #{{ $banner->id }} — {{ basename($banner->image) }}</option>
                                        @endforeach
                                    </select>
                                    <div class="d4-help">Need a new image? <a href="{{ url('/banner/add') }}">Add banner</a>.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                <div><h5 class="mb-1">Homepage Sections</h5><p class="d4-help mb-0">Each section can have its own product/category/review selection.</p></div>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="d4-add-section">+ Add Product Section</button>
                            </div>

                            <div id="d4-sections">
                                @foreach ($sections as $index => $section)
                                    @php
                                        $type = $section['type'] ?? 'products';
                                        $selectedProducts = array_map('strval', (array) old("sections.$index.product_ids", $section['product_ids'] ?? []));
                                        $selectedCategories = array_map('strval', (array) old("sections.$index.category_ids", $section['category_ids'] ?? []));
                                        $selectedBrands = array_map('strval', (array) old("sections.$index.brand_ids", $section['brand_ids'] ?? []));
                                        $selectedReviews = array_map('strval', (array) old("sections.$index.review_ids", $section['review_ids'] ?? []));
                                        $visibleInput = old("sections.$index.visible", null);
                                        $isVisible = $visibleInput === null
                                            ? filter_var($section['visible'] ?? true, FILTER_VALIDATE_BOOLEAN)
                                            : filter_var($visibleInput, FILTER_VALIDATE_BOOLEAN);
                                    @endphp
                                    <details class="d4-editor-card d4-section-card" data-section-card>
                                        <summary><span><span data-section-label>{{ $section['title'] ?: 'Untitled section' }}</span> <span class="d4-editor-meta">({{ $type }})</span><span class="d4-visibility-badge {{ $isVisible ? 'is-visible' : 'is-hidden' }}" data-section-visibility>{{ $isVisible ? 'Visible' : 'Hidden' }}</span></span><span class="d4-editor-meta">Click to edit</span></summary>
                                        <div class="d4-editor-body">
                                            <div class="row g-3 pt-3">
                                                <div class="col-md-8"><label class="form-label fw-bold">Section title</label><input type="text" class="form-control" name="sections[{{ $index }}][title]" value="{{ old("sections.$index.title", $section['title'] ?? '') }}" data-section-title></div>
                                                <div class="col-md-4"><label class="form-label fw-bold">Section type</label><select class="form-select" name="sections[{{ $index }}][type]" data-section-type><option value="products" {{ $type === 'products' ? 'selected' : '' }}>Products</option><option value="categories" {{ $type === 'categories' ? 'selected' : '' }}>Categories</option><option value="brands" {{ $type === 'brands' ? 'selected' : '' }}>Brands</option><option value="banner" {{ $type === 'banner' ? 'selected' : '' }}>Banner</option><option value="reviews" {{ $type === 'reviews' ? 'selected' : '' }}>Reviews</option></select></div>
                                                <div class="col-md-4"><label class="form-label fw-bold">Internal key</label><input type="text" class="form-control" name="sections[{{ $index }}][key]" value="{{ old("sections.$index.key", $section['key'] ?? 'section_'.$index) }}"></div>
                                                <div class="col-md-4"><label class="form-label fw-bold">Product layout</label><select class="form-select" name="sections[{{ $index }}][variant]"><option value="standard" {{ ($section['variant'] ?? 'standard') === 'standard' ? 'selected' : '' }}>Standard cards</option><option value="featured" {{ ($section['variant'] ?? '') === 'featured' ? 'selected' : '' }}>Featured 2-column</option><option value="combo" {{ ($section['variant'] ?? '') === 'combo' ? 'selected' : '' }}>Combo offer</option></select></div>
                                                <div class="col-md-4"><label class="form-label fw-bold">View button text</label><input type="text" class="form-control" name="sections[{{ $index }}][button_label]" value="{{ old("sections.$index.button_label", $section['button_label'] ?? 'View All Items') }}"></div>
                                                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="sections[{{ $index }}][visible]" value="1" {{ $isVisible ? 'checked' : '' }} data-section-visible><label class="form-check-label fw-bold">Show this section on homepage</label></div></div>
                                                <div class="col-12 d4-control" data-for="products">
                                                    <label class="form-label fw-bold">Choose products for this section</label>
                                                    <div class="d4-picker">
                                                        <div class="d4-picker-toolbar"><span class="d4-picker-count" data-selection-count>{{ count($selectedProducts) }} selected</span><div class="d4-picker-actions"><button type="button" data-select-all>Select all</button><button type="button" data-clear-selection>Clear</button></div></div>
                                                        <select class="form-select d4-multi" name="sections[{{ $index }}][product_ids][]" multiple data-d4-picker="products" data-placeholder="Search product name, SKU, category or brand">
                                                            @foreach ($products as $product)
                                                                @php($productCode = $product->product_code ?: $product->sku)
                                                                <option value="{{ $product->id }}" data-image="{{ $product->imageUrl }}" data-category="{{ optional($product->category)->name }}" data-brand="{{ optional($product->brand)->name }}" data-code="{{ $productCode }}" data-price="{{ $product->discount_price ?: $product->regular_price }}" {{ in_array((string) $product->id, $selectedProducts, true) ? 'selected' : '' }}>{{ $product->name }}</option>
                                                            @endforeach
                                                        </select>
                                                        <div class="d4-selection-note">Selected products appear in this exact order on the homepage. Leave empty only when you want the automatic product group.</div>
                                                    </div>
                                                </div>
                                                <div class="col-12 d4-control" data-for="categories">
                                                    <label class="form-label fw-bold">Choose categories</label>
                                                    <div class="d4-picker"><div class="d4-picker-toolbar"><span class="d4-picker-count" data-selection-count>{{ count($selectedCategories) }} selected</span><div class="d4-picker-actions"><button type="button" data-select-all>Select all</button><button type="button" data-clear-selection>Clear</button></div></div><select class="form-select d4-multi" name="sections[{{ $index }}][category_ids][]" multiple data-d4-picker="categories" data-placeholder="Search category name">@foreach ($categories as $category)<option value="{{ $category->id }}" {{ in_array((string) $category->id, $selectedCategories, true) ? 'selected' : '' }}>{{ $category->name }}</option>@endforeach</select></div>
                                                </div>
                                                <div class="col-12 d4-control" data-for="brands">
                                                    <label class="form-label fw-bold">Choose brands</label>
                                                    <div class="d4-picker"><div class="d4-picker-toolbar"><span class="d4-picker-count" data-selection-count>{{ count($selectedBrands) }} selected</span><div class="d4-picker-actions"><button type="button" data-select-all>Select all</button><button type="button" data-clear-selection>Clear</button></div></div><select class="form-select d4-multi" name="sections[{{ $index }}][brand_ids][]" multiple data-d4-picker="brands" data-placeholder="Search brand name">@foreach ($brands as $brand)<option value="{{ $brand->id }}" {{ in_array((string) $brand->id, $selectedBrands, true) ? 'selected' : '' }}>{{ $brand->name }}</option>@endforeach</select></div>
                                                </div>
                                                <div class="col-12 d4-control" data-for="banner"><label class="form-label fw-bold">Choose a banner</label><select class="form-select" name="sections[{{ $index }}][banner_id]" data-d4-picker="banner" data-placeholder="Search banner filename"><option value="">No banner selected</option>@foreach ($banners as $banner)<option value="{{ $banner->id }}" data-image="{{ asset('/setting/'.basename($banner->image)) }}" {{ (string) ($section['banner_id'] ?? '') === (string) $banner->id ? 'selected' : '' }}>Banner #{{ $banner->id }} — {{ basename($banner->image) }}</option>@endforeach</select></div>
                                                <div class="col-12 d4-control" data-for="reviews">
                                                    <label class="form-label fw-bold">Choose customer reviews</label>
                                                    <div class="d4-picker"><div class="d4-picker-toolbar"><span class="d4-picker-count" data-selection-count>{{ count($selectedReviews) }} selected</span><div class="d4-picker-actions"><button type="button" data-select-all>Select all</button><button type="button" data-clear-selection>Clear</button></div></div><select class="form-select d4-multi" name="sections[{{ $index }}][review_ids][]" multiple data-d4-picker="reviews" data-placeholder="Search reviewer or review text">@foreach ($reviews as $review)<option value="{{ $review->id }}" data-meta="{{ $review->rating }}/5 · {{ optional($review->product)->name }}" {{ in_array((string) $review->id, $selectedReviews, true) ? 'selected' : '' }}>{{ $review->name }} — {{ IlluminateSupportStr::limit($review->message, 60) }}</option>@endforeach</select><div class="d4-help">Add or edit reviews from <a href="{{ url('/admin/customer/review') }}">Customer Reviews</a>.</div></div>
                                                </div>
                                            </div>
                                        </div>
                                    </details>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="d4-sticky-save"><button class="btn btn-primary btn-lg" type="submit" {{ !$ready ? 'disabled' : '' }}>Save Design No 4 Homepage</button></div>
                </form>
            </div>
        </div>
    </div>
</div>

<template id="d4-section-template">
    <details class="d4-editor-card d4-section-card" data-section-card>
        <summary><span><span data-section-label>New Product Section</span> <span class="d4-editor-meta">(products)</span><span class="d4-visibility-badge is-visible" data-section-visibility>Visible</span></span><span class="d4-editor-meta">Click to edit</span></summary>
        <div class="d4-editor-body">
            <div class="row g-3 pt-3">
                <div class="col-md-8"><label class="form-label fw-bold">Section title</label><input type="text" class="form-control" name="sections[__INDEX__][title]" value="New Product Section" data-section-title></div>
                <div class="col-md-4"><label class="form-label fw-bold">Section type</label><select class="form-select" name="sections[__INDEX__][type]" data-section-type><option value="products" selected>Products</option><option value="categories">Categories</option><option value="brands">Brands</option><option value="banner">Banner</option><option value="reviews">Reviews</option></select></div>
                <div class="col-md-4"><label class="form-label fw-bold">Internal key</label><input type="text" class="form-control" name="sections[__INDEX__][key]" value="new_section"></div>
                <div class="col-md-4"><label class="form-label fw-bold">Product layout</label><select class="form-select" name="sections[__INDEX__][variant]"><option value="standard" selected>Standard cards</option><option value="featured">Featured 2-column</option><option value="combo">Combo offer</option></select></div>
                <div class="col-md-4"><label class="form-label fw-bold">View button text</label><input type="text" class="form-control" name="sections[__INDEX__][button_label]" value="View All Items"></div>
                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="sections[__INDEX__][visible]" value="1" checked data-section-visible><label class="form-check-label fw-bold">Show this section on homepage</label></div></div>
                <div class="col-12 d4-control" data-for="products"><label class="form-label fw-bold">Choose products for this section</label><div class="d4-picker"><div class="d4-picker-toolbar"><span class="d4-picker-count" data-selection-count>0 selected</span><div class="d4-picker-actions"><button type="button" data-select-all>Select all</button><button type="button" data-clear-selection>Clear</button></div></div><select class="form-select d4-multi" name="sections[__INDEX__][product_ids][]" multiple data-d4-picker="products" data-placeholder="Search product name, SKU, category or brand">@foreach ($products as $product)<option value="{{ $product->id }}" data-image="{{ $product->imageUrl }}" data-category="{{ optional($product->category)->name }}" data-brand="{{ optional($product->brand)->name }}" data-code="{{ $product->product_code ?: $product->sku }}">{{ $product->name }}</option>@endforeach</select><div class="d4-selection-note">Selected products appear in this exact order on the homepage.</div></div></div>
                <div class="col-12 d4-control" data-for="categories"><label class="form-label fw-bold">Choose categories</label><div class="d4-picker"><div class="d4-picker-toolbar"><span class="d4-picker-count" data-selection-count>0 selected</span><div class="d4-picker-actions"><button type="button" data-select-all>Select all</button><button type="button" data-clear-selection>Clear</button></div></div><select class="form-select d4-multi" name="sections[__INDEX__][category_ids][]" multiple data-d4-picker="categories" data-placeholder="Search category name">@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div></div>
                <div class="col-12 d4-control" data-for="brands"><label class="form-label fw-bold">Choose brands</label><div class="d4-picker"><div class="d4-picker-toolbar"><span class="d4-picker-count" data-selection-count>0 selected</span><div class="d4-picker-actions"><button type="button" data-select-all>Select all</button><button type="button" data-clear-selection>Clear</button></div></div><select class="form-select d4-multi" name="sections[__INDEX__][brand_ids][]" multiple data-d4-picker="brands" data-placeholder="Search brand name">@foreach ($brands as $brand)<option value="{{ $brand->id }}">{{ $brand->name }}</option>@endforeach</select></div></div>
                <div class="col-12 d4-control" data-for="banner"><label class="form-label fw-bold">Choose a banner</label><select class="form-select" name="sections[__INDEX__][banner_id]" data-d4-picker="banner" data-placeholder="Search banner filename"><option value="">No banner selected</option>@foreach ($banners as $banner)<option value="{{ $banner->id }}" data-image="{{ asset('/setting/'.basename($banner->image)) }}">Banner #{{ $banner->id }} — {{ basename($banner->image) }}</option>@endforeach</select></div>
                <div class="col-12 d4-control" data-for="reviews"><label class="form-label fw-bold">Choose customer reviews</label><div class="d4-picker"><div class="d4-picker-toolbar"><span class="d4-picker-count" data-selection-count>0 selected</span><div class="d4-picker-actions"><button type="button" data-select-all>Select all</button><button type="button" data-clear-selection>Clear</button></div></div><select class="form-select d4-multi" name="sections[__INDEX__][review_ids][]" multiple data-d4-picker="reviews" data-placeholder="Search reviewer or review text">@foreach ($reviews as $review)<option value="{{ $review->id }}" data-meta="{{ $review->rating }}/5 · {{ optional($review->product)->name }}">{{ $review->name }} — {{ IlluminateSupportStr::limit($review->message, 60) }}</option>@endforeach</select></div></div>
            </div>
        </div>
    </details>
</template>

@push('script')
<script>
(() => {
    const list = document.getElementById('d4-sections');
    const add = document.getElementById('d4-add-section');
    const template = document.getElementById('d4-section-template');
    if (!list || !add || !template) return;

    const uploadForm = document.getElementById('d4-banner-upload-form');
    [
        ['d4-hero-banner', 'd4-hero-preview'],
        ['d4-side-banner', 'd4-side-preview'],
        ['d4-middle-banner', 'd4-middle-preview'],
    ].forEach(([inputId, previewId]) => {
        const uploadInput = document.getElementById(inputId);
        const uploadPreview = document.getElementById(previewId);
        if (!uploadInput || !uploadPreview) return;
        uploadInput.addEventListener('change', () => {
            uploadPreview.replaceChildren();
            const file = uploadInput.files?.[0];
            if (file) {
                const figure = document.createElement('figure');
                const image = document.createElement('img');
                const caption = document.createElement('figcaption');
                image.src = URL.createObjectURL(file);
                image.alt = file.name;
                caption.textContent = file.name;
                figure.append(image, caption);
                uploadPreview.appendChild(figure);
            }
        });
    });
    uploadForm?.addEventListener('submit', () => {
        const button = uploadForm.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Uploading...';
        }
    });

    const optionData = (option) => option?.dataset || {};

    const resultTemplate = (data) => {
        if (!data.id || !data.element) return data.text;

        const option = data.element;
        const meta = optionData(option);
        const row = document.createElement('div');
        row.className = meta.image ? 'd4-product-option' : 'd4-simple-option';

        if (meta.image) {
            const image = document.createElement('img');
            image.src = meta.image;
            image.alt = '';
            image.loading = 'lazy';
            image.onerror = () => image.remove();
            row.appendChild(image);
        }

        const copy = document.createElement('div');
        copy.className = 'd4-option-copy';
        const title = document.createElement('div');
        title.className = 'd4-option-title';
        title.textContent = data.text;
        copy.appendChild(title);

        const details = [meta.code, meta.category, meta.brand, meta.meta].filter(Boolean);
        if (details.length) {
            const detail = document.createElement('div');
            detail.className = 'd4-option-meta';
            detail.textContent = details.join(' · ');
            copy.appendChild(detail);
        }
        row.appendChild(copy);

        if (meta.price) {
            const price = document.createElement('span');
            price.className = 'd4-option-price';
            price.textContent = `৳${meta.price}`;
            row.appendChild(price);
        }
        return row;
    };

    const matcher = (params, data) => {
        const term = (params.term || '').trim().toLowerCase();
        if (!term || !data.element) return data;
        const meta = optionData(data.element);
        const searchable = [data.text, meta.code, meta.category, meta.brand, meta.meta].filter(Boolean).join(' ').toLowerCase();
        return searchable.includes(term) ? data : null;
    };

    const updatePicker = (select) => {
        const picker = select.closest('.d4-picker');
        const count = picker?.querySelector('[data-selection-count]');
        if (count) count.textContent = `${select.selectedOptions.length} selected`;

        const preview = picker?.querySelector('[data-banner-preview]');
        if (preview) {
            preview.replaceChildren();
            Array.from(select.selectedOptions).forEach((option) => {
                const image = option.dataset.image;
                if (!image) return;
                const thumbnail = document.createElement('img');
                thumbnail.src = image;
                thumbnail.alt = option.textContent.trim();
                thumbnail.title = option.textContent.trim();
                thumbnail.loading = 'lazy';
                thumbnail.onerror = () => thumbnail.remove();
                preview.appendChild(thumbnail);
            });
        }
    };

    const initPicker = (select) => {
        if (!select || !window.jQuery || !jQuery.fn.select2 || jQuery(select).hasClass('select2-hidden-accessible')) return;
        const $select = jQuery(select);
        $select.select2({
            width: '100%',
            closeOnSelect: !select.multiple,
            allowClear: !select.multiple,
            placeholder: select.dataset.placeholder || 'Search and choose',
            matcher,
            templateResult: resultTemplate,
            templateSelection: (data) => {
                const label = document.createElement('span');
                label.textContent = data.text || '';
                return label;
            },
        });
        $select.on('change.d4Picker select2:select.d4Picker select2:unselect.d4Picker', () => updatePicker(select));
        updatePicker(select);
    };

    const initPickers = (root) => {
        root.querySelectorAll?.('[data-d4-picker]').forEach(initPicker);
    };

    const wirePickerActions = (root) => {
        root.querySelectorAll?.('[data-select-all]').forEach((button) => {
            if (button.dataset.bound) return;
            button.dataset.bound = 'true';
            button.addEventListener('click', () => {
                const picker = button.closest('.d4-picker');
                const select = picker?.querySelector('select[multiple]');
                if (!select) return;
                Array.from(select.options).forEach((option) => { option.selected = true; });
                jQuery(select).trigger('change');
            });
        });
        root.querySelectorAll?.('[data-clear-selection]').forEach((button) => {
            if (button.dataset.bound) return;
            button.dataset.bound = 'true';
            button.addEventListener('click', () => {
                const picker = button.closest('.d4-picker');
                const select = picker?.querySelector('select[multiple]');
                if (!select) return;
                Array.from(select.options).forEach((option) => { option.selected = false; });
                jQuery(select).trigger('change');
            });
        });
    };

    const syncCard = (card) => {
        const type = card.querySelector('[data-section-type]')?.value || 'products';
        card.querySelectorAll('[data-for]').forEach((control) => {
            control.hidden = control.dataset.for !== type;
        });
        const title = card.querySelector('[data-section-title]')?.value.trim() || 'Untitled section';
        const label = card.querySelector('[data-section-label]');
        if (label) label.textContent = title;
        const meta = card.querySelector('.d4-editor-meta');
        if (meta && meta.parentElement?.contains(label)) meta.textContent = `(${type})`;
        const visibility = card.querySelector('[data-section-visibility]');
        const visible = card.querySelector('[data-section-visible]')?.checked;
        if (visibility) {
            visibility.textContent = visible ? 'Visible' : 'Hidden';
            visibility.classList.toggle('is-visible', visible);
            visibility.classList.toggle('is-hidden', !visible);
        }
    };

    const wireCard = (card) => {
        syncCard(card);
        initPickers(card);
        wirePickerActions(card);
        card.querySelector('[data-section-type]')?.addEventListener('change', () => syncCard(card));
        card.querySelector('[data-section-title]')?.addEventListener('input', () => syncCard(card));
        card.querySelector('[data-section-visible]')?.addEventListener('change', () => syncCard(card));
    };

    initPickers(document);
    wirePickerActions(document);
    list.querySelectorAll('[data-section-card]').forEach(wireCard);

    add.addEventListener('click', () => {
        const index = list.querySelectorAll('[data-section-card]').length;
        const html = template.innerHTML.replaceAll('__INDEX__', String(index));
        list.insertAdjacentHTML('beforeend', html);
        const card = list.lastElementChild;
        card.classList.add('is-new');
        wireCard(card);
        card.open = true;
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
})();
</script>
@endpush
@endsection
