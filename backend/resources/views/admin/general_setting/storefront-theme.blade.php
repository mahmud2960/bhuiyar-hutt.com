@extends('admin.master')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="card radius-10 mx-auto" style="max-width: 780px">
            <div class="card-body p-4">
                <h4>Storefront Design</h4>
                <p class="text-muted">Choose the design visitors see on the public storefront. Individual landing page templates are managed separately.</p>
                <p>Currently active: <strong>{{ $themes[$theme] }}</strong></p>
                @if (!$ready)
                    <div class="alert alert-warning">Apply the storefront theme database update before switching designs.</div>
                @endif
                @error('storefront_theme')
                    <div class="alert alert-danger" role="alert">{{ $message }}</div>
                @enderror
                @error('market_product_actions')
                    <div class="alert alert-danger" role="alert">{{ $message }}</div>
                @enderror
                <form method="post" action="{{ route('admin.storefront-theme.update') }}">
                    @csrf
                    <fieldset {{ !$ready ? 'disabled' : '' }}>
                        <legend class="fs-6 fw-bold">Select a storefront theme</legend>
                        <div class="row g-3 mb-4">
                            @foreach ($themes as $key => $label)
                                <div class="col-sm-6 col-lg-4">
                                    <label class="d-flex gap-2 border rounded p-3 h-100">
                                        <input class="form-check-input flex-shrink-0" type="radio" name="storefront_theme" value="{{ $key }}" {{ old('storefront_theme', $theme) === $key ? 'checked' : '' }}>
                                        <span>
                                            <strong class="d-block">{{ $label }}</strong>
                                            <span class="text-muted">
                                                @if ($key === 'classic')
                                                    The original {{ $siteName }} storefront.
                                                @elseif ($key === 'market')
                                                    Dark navigation, split banners and compact product cards.
                                                @elseif ($key === 'design4')
                                                    A fully editable grocery storefront with dynamic sections, banners and reviews.
                                                @else
                                                    A polished catalogue storefront with live search and mobile shopping navigation.
                                                @endif
                                            </span>
                                        </span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <div class="mb-4">
                            <label for="market-product-actions" class="form-label fw-bold">Product Card Buttons</label>
                            <select id="market-product-actions" name="market_product_actions" class="form-select" aria-describedby="market-product-actions-help" {{ !$marketActionsReady ? 'disabled' : '' }}>
                                @foreach ($marketActions as $key => $label)
                                    <option value="{{ $key }}" {{ old('market_product_actions', $marketAction) === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="form-text mb-0" id="market-product-actions-help">
                                {{ $marketActionsReady ? 'Applies to '.$siteName.' Market and Design No 3 product cards. Order Now takes the customer to checkout; they still confirm the order there.' : 'Apply the product buttons database update to enable this setting.' }}
                            </p>
                        </div>
                        <button class="btn btn-primary" type="submit">Save Active Design</button>
                        <a class="btn btn-outline-secondary" href="{{ url('/') }}" target="_blank" rel="noopener">Open Storefront</a>
                    </fieldset>
                </form>
            </div>
        </div>
        <div class="card radius-10 mx-auto mt-3" style="max-width: 780px">
            <div class="card-body p-4">
                <h4>Market & Design No 3 Homepage Products</h4>
                <p class="text-muted">Pick up to five products per section in display order. Leave a section empty to use its existing product list. These selections are shared by {{ $siteName }} Market and Design No 3; {{ $siteName }} Classic is not changed.</p>
                @if (!$marketHomeReady)
                    <div class="alert alert-warning">Apply the Market homepage products database update to enable these settings.</div>
                @else
                    <form method="post" action="{{ route('admin.storefront-theme.market-home') }}">
                        @csrf
                        <div class="row g-3 mb-4">
                            @foreach (\App\Models\GeneralSetting::MARKET_HOME_SECTIONS as $section => $label)
                                <div class="col-sm-6">
                                    <fieldset class="border rounded p-3 h-100">
                                        <legend class="float-none w-auto px-2 fs-6 fw-bold">{{ $label }}</legend>
                                        @for ($i = 0; $i < \App\Models\GeneralSetting::MARKET_HOME_PRODUCT_LIMIT; $i++)
                                            @php
                                                $selected = old($section.'.'.$i, $marketHomeSelections[$section][$i] ?? '');
                                                $selected = is_scalar($selected) ? (string) $selected : '';
                                            @endphp
                                            <label class="form-label" for="market-{{ $section }}-{{ $i }}">Position {{ $i + 1 }}</label>
                                            <select id="market-{{ $section }}-{{ $i }}" name="{{ $section }}[]" class="form-select mb-2">
                                                <option value="">— Select a product —</option>
                                                @if ($selected !== '' && !$marketHomeProducts->has($selected))
                                                    <option value="{{ $selected }}" selected>Unavailable product — clear or replace</option>
                                                @endif
                                                @foreach ($marketHomeProducts as $product)
                                                    <option value="{{ $product->id }}" @selected($selected === (string) $product->id)>{{ $product->name }}{{ $product->product_code ? ' · '.$product->product_code : '' }}</option>
                                                @endforeach
                                            </select>
                                        @endfor
                                        @foreach (array_merge($errors->get($section), ...array_values($errors->get($section.'.*'))) as $message)
                                            <div class="text-danger" role="alert">{{ $message }}</div>
                                        @endforeach
                                    </fieldset>
                                </div>
                            @endforeach
                        </div>
                        <button class="btn btn-primary" type="submit">Save Homepage Products</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
