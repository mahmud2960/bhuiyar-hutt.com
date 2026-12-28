@php
    $neonHeadline = trim((string) $landingPage->headline);
    $neonHasLongHeadline = mb_strlen($neonHeadline) > 76;
    $neonTitle = $neonHeadline !== '' && !$neonHasLongHeadline ? $neonHeadline : $product->name;
    $neonSubtitle = trim((string) $landingPage->subtitle);
    $neonIntro = $neonSubtitle === '' && !$neonHasLongHeadline
        ? \Illuminate\Support\Str::limit(trim(strip_tags($product->short_description ?? '')), 230)
        : '';
@endphp
<section class="hero neon-hero" aria-labelledby="neonTitle">
    <div class="container neon-hero-grid">
        <div class="neon-copy">
            <span class="neon-pill"><span aria-hidden="true"></span>{{ $landingPage->offer_text ?: 'PRODUCT SPOTLIGHT' }}</span>
            <h1 id="neonTitle">{{ $neonTitle }}</h1>
        </div>
        <div class="neon-hero-actions">
            <div class="neon-price">
                <strong id="heroPrice">৳{{ number_format($basePrice, 2) }}</strong>
                <span>ডেলিভারি চার্জ আলাদা</span>
            </div>
            <a class="btn neon-cta" href="#order-form">{{ $buttonText }} <span aria-hidden="true">→</span></a>
        </div>
        <div class="neon-media neon-hero-media">
            @if($videoHero)
                <div class="video">
                    <a class="neon-video-cover" data-landing-video href="{{ $embedUrl }}" aria-label="পণ্যের ভিডিও দেখুন">
                        @if($heroImage)
                            <img src="{{ $heroImage }}" alt="" fetchpriority="high">
                        @endif
                        <span class="neon-video-label" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 20 20" fill="currentColor" focusable="false"><path d="M6 3.8v12.4L16 10z"/></svg> ভিডিও দেখুন</span>
                    </a>
                </div>
            @elseif($heroImage)
                <img src="{{ $heroImage }}" alt="{{ $product->name }}" fetchpriority="high">
            @else
                <div class="neon-placeholder">Product image unavailable</div>
            @endif
        </div>
        <div class="neon-hero-notes">
            @if($neonHasLongHeadline)
                <p class="neon-lead">{{ $neonHeadline }}</p>
            @endif
            @if($neonSubtitle !== '' || $neonIntro !== '')
                <p class="neon-intro">{{ $neonSubtitle ?: $neonIntro }}</p>
            @endif
            <ul class="neon-chips" aria-label="Order information">
                <li>✓ ক্যাশ অন ডেলিভারি</li>
                @if($landingPage->trust_badges_enabled)
                    @foreach($badges as $badge)
                        <li>{{ $badge['icon'] ?? '✓' }} {{ $badge['text'] ?? '' }}</li>
                    @endforeach
                @endif
            </ul>
        </div>
    </div>
</section>
