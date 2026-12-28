@php
    $neonDescription = \App\Support\LandingDescription::format($landingPage->description ?: $product->long_description);
    $neonDetailImage = ($landingPage->gallery_enabled ? \App\Models\LandingPage::mediaUrl($gallery[0] ?? null) : null)
        ?: $product->productImages->first(fn ($image) => $image->imageUrl)?->imageUrl
        ?: $heroImage;
    $specifications = $landingPage->sections['specifications'] ?? [];
@endphp

@if($neonDescription !== '' || count($benefits))
    <section class="section neon-details" aria-labelledby="neonDetailsTitle">
        <div class="container {{ $neonDetailImage ? 'hero-grid' : '' }}">
            @if($neonDetailImage)
                <div class="neon-media"><img src="{{ $neonDetailImage }}" alt="{{ $product->name }}" loading="lazy"></div>
            @endif
            <div>
                <span class="eyebrow">PRODUCT DETAILS</span>
                <h2 id="neonDetailsTitle">পণ্যটি <span>একনজরে</span></h2>
                @if($neonDescription !== '')
                    <div class="neon-detail-copy">{!! $neonDescription !!}</div>
                @endif
                @if(count($benefits))
                    <ul class="benefits">
                        @foreach($benefits as $benefit)<li>{{ $benefit }}</li>@endforeach
                    </ul>
                @endif
            </div>
        </div>
    </section>
@endif

@if(count($specifications))
    <section class="section neon-specs" aria-labelledby="neonSpecsTitle">
        <div class="container">
            <div class="section-head"><span class="eyebrow">SPECS</span><h2 id="neonSpecsTitle">স্পেসিফিকেশন</h2></div>
            <dl class="card">
                @foreach($specifications as $row)
                    <div><dt>{{ $row['title'] ?? '' }}</dt><dd>{{ $row['description'] ?? '' }}</dd></div>
                @endforeach
            </dl>
        </div>
    </section>
@endif
