@php
    $photos = collect([$heroImage, $product->imageUrl])
        ->merge($landingPage->gallery_enabled ? collect($gallery)->map(fn ($path) => \App\Models\LandingPage::mediaUrl($path)) : [])
        ->merge($product->productImages->map(fn ($image) => $image->imageUrl))
        ->filter()->unique()->values();
    $storePhone = trim((string) ($storefrontPhone ?? '')) ?: '+8801754177162';
    $phoneHref = preg_replace('/[^+0-9]/', '', $storePhone);
    $discountPercent = $regularPrice > $basePrice ? (int) round(100 * ($regularPrice - $basePrice) / $regularPrice) : 0;
@endphp

<section class="sf-hero" aria-labelledby="sfProductTitle">
    <div class="container hero-grid sf-hero-grid">
        <div class="sf-gallery">
            <div class="sf-stage">
                @if($photos->isNotEmpty())
                    <img id="sfMainPhoto" src="{{ $photos->first() }}" alt="{{ $product->name }}" fetchpriority="high">
                @else
                    <div class="sf-placeholder">Product image unavailable</div>
                @endif
            </div>
            @if($photos->count() > 1)
                <div class="sf-thumbnails" aria-label="Product photos">
                    @foreach($photos as $photo)
                        <button type="button" data-sf-photo="{{ $photo }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" aria-label="View product photo {{ $loop->iteration }}">
                            <img src="{{ $photo }}" alt="" width="64" height="64" loading="lazy">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="sf-product">
            <h1 id="sfProductTitle">{{ $landingPage->headline ?: $product->name }}</h1>
            @if($landingPage->subtitle)
                <p class="sf-subtitle">{{ $landingPage->subtitle }}</p>
            @endif
            @if($product->sku)
                <p class="sf-sku">SKU: <strong>{{ $product->sku }}</strong></p>
            @endif

            <div class="sf-price-line">
                <strong id="heroPrice">৳{{ number_format($basePrice, 2) }}</strong>
                <s id="sfRegularPrice" @if($discountPercent < 1) hidden @endif>৳{{ number_format($regularPrice, 2) }}</s>
                <span id="sfDiscount" @if($discountPercent < 1) hidden @endif>−{{ $discountPercent }}%</span>
            </div>
            <p class="quote-status" id="quoteStatus" role="status">Checking price and stock…</p>
            @include('frontend.landing-pages.product-options')

            <div class="sf-actions">
                @unless($freeDelivery)
                    <button type="button" id="sfAddToCart" class="sf-action sf-outline" disabled>
                        <svg class="sf-icon" aria-hidden="true"><use href="#sf-cart-icon"/></svg> Add to Cart
                    </button>
                @endunless
                <a href="#order-form" class="sf-action sf-buy">{{ $landingPage->button_text ?: 'Buy Now' }}</a>
                @if($freeDelivery)
                    <p class="sf-cart-status">ফ্রি ডেলিভারি পেতে এই পেজ থেকেই অর্ডার করুন।</p>
                @endif
                <div class="sf-social">
                    <a class="sf-action sf-whatsapp" href="https://wa.me/8801754177162" target="_blank" rel="noopener noreferrer">
                        <svg class="sf-icon" aria-hidden="true"><use href="#sf-chat-icon"/></svg> WhatsApp
                    </a>
                    <a class="sf-action sf-messenger" href="https://m.me/masemart.masemart" target="_blank" rel="noopener noreferrer">
                        <svg class="sf-icon" aria-hidden="true"><use href="#sf-chat-icon"/></svg> Messenger
                    </a>
                </div>
                @if($phoneHref)
                    <a class="sf-action sf-phone" href="tel:{{ $phoneHref }}">
                        <svg class="sf-icon" aria-hidden="true"><use href="#sf-phone-icon"/></svg> {{ $storePhone }}
                    </a>
                @endif
                @unless($freeDelivery)
                    <p class="sf-cart-status" id="sfCartStatus" role="status"></p>
                @endunless
            </div>
        </div>
    </div>
</section>
