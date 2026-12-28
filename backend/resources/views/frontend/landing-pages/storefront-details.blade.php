@if($embedUrl)
    <section class="container sf-video-section" aria-label="Product video">
        <div class="video sf-video">
            <a id="sfPlayVideo" data-landing-video href="{{ $embedUrl }}" aria-label="Play product video">
                @if($heroImage)
                    <img src="{{ $heroImage }}" alt="" loading="lazy">
                @endif
                <span class="sf-play" aria-hidden="true">▶</span>
            </a>
        </div>
    </section>
@endif

@php
    $storefrontDescription = \App\Support\LandingDescription::format(
        $landingPage->description ?: ($product->long_description ?: $product->short_description)
    );
@endphp
@if($storefrontDescription !== '')
    <section class="container sf-description" aria-labelledby="sfDescriptionTitle">
        <h2 id="sfDescriptionTitle"><span>Description</span></h2>
        <div class="sf-copy">{!! $storefrontDescription !!}</div>
    </section>
@endif
