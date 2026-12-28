@php
    $isPreview = $isPreview ?? false;
    $product = $product ?? $landingPage->product;

    $pageTitle = $landingPage->seo_title
        ?: ($landingPage->headline ?: $landingPage->title);

    $pageDescription = $landingPage->seo_description
        ?: ($landingPage->subtitle ?: $product->name);

    $buttonText = $landingPage->button_text
        ?: 'এখনই অর্ডার করুন';

    $benefits = $landingPage->benefits ?: [];
    $features = $landingPage->features ?: [];
    $badges = $landingPage->trust_badges ?: [];
    $gallery = $landingPage->gallery_images ?: [];

    $colors = $product->colors->pluck('color')
        ->merge($product->productImages->pluck('color'))
        ->filter(function ($value) {
            return $value !== null && trim((string) $value) !== '';
        })
        ->unique()
        ->values();

    $sizes = $product->sizes->pluck('size')
        ->merge($product->productImages->pluck('size'))
        ->filter(function ($value) {
            return $value !== null && trim((string) $value) !== '';
        })
        ->unique()
        ->values();

    $regularPrice = (float) ($product->regular_price ?? 0);

    $basePrice = (
        is_numeric($product->discount_price) &&
        (float) $product->discount_price > 0
    )
        ? (float) $product->discount_price
        : $regularPrice;
    $freeDelivery = $landingPage->hasFreeDelivery();
    $basePrice = $landingPage->checkoutUnitPrice($basePrice);
    $deliveryNote = $landingPage->deliveryNote();

    $heroImage = $landingPage->banner_image
        ? \App\Models\LandingPage::mediaUrl($landingPage->banner_image)
        : (
            $product->image
                ? asset('product/images/' . $product->image)
                : null
        );

    $videoId = null;
    $videoUrl = $landingPage->video_url;

    if ($videoUrl) {
        $host = strtolower(
            parse_url($videoUrl, PHP_URL_HOST) ?: ''
        );

        $path = trim(
            parse_url($videoUrl, PHP_URL_PATH) ?: '',
            '/'
        );

        if (in_array($host, [
            'youtube.com',
            'www.youtube.com',
            'm.youtube.com',
            'youtube-nocookie.com',
            'www.youtube-nocookie.com',
        ], true)) {
            parse_str(
                parse_url($videoUrl, PHP_URL_QUERY) ?: '',
                $videoQuery
            );

            if (isset($videoQuery['v'])) {
                $videoId = $videoQuery['v'];
            } elseif (preg_match(
                '~^(?:shorts|embed|live)/([A-Za-z0-9_-]{11})~',
                $path,
                $matches
            )) {
                $videoId = $matches[1];
            }
        } elseif (in_array($host, [
            'youtu.be',
            'www.youtu.be',
        ], true)) {
            $videoId = explode('/', $path)[0] ?? null;
        }

        if (!preg_match(
            '/^[A-Za-z0-9_-]{11}$/',
            (string) $videoId
        )) {
            $videoId = null;
        }
    }

    $embedUrl = $videoId
        ? 'https://www.youtube-nocookie.com/embed/' . $videoId
        : null;

    $videoHero = $landingPage->hero_media_type === 'video'
        && $embedUrl;

    $deadline = $landingPage->offer_deadline
        ? $landingPage->offer_deadline->toIso8601String()
        : null;

    $template = $landingPage->template ?: 'premium_dark';

    if (!in_array($template, [
        'premium_dark',
        'modern_clean',
        'flash_sale',
        'storefront_minimal',
        'neon_tech',
    ], true)) {
        $template = 'premium_dark';
    }

    $isStorefront = $template === 'storefront_minimal';
    $isNeon = $template === 'neon_tech';

    $palettes = [
        'premium_dark' => [
            'bg' => '#12100e',
            'surface' => '#211c17',
            'soft' => '#2c251e',
            'text' => '#fffaf1',
            'muted' => '#bdaf9d',
            'accent' => '#d8b676',
            'button' => '#d8b676',
            'buttonText' => '#21170b',
        ],
        'modern_clean' => [
            'bg' => '#f1f5ff',
            'surface' => '#ffffff',
            'soft' => '#e9efff',
            'text' => '#182544',
            'muted' => '#657490',
            'accent' => '#3563ed',
            'button' => '#3563ed',
            'buttonText' => '#ffffff',
        ],
        'flash_sale' => [
            'bg' => '#fff5e9',
            'surface' => '#ffffff',
            'soft' => '#ffead5',
            'text' => '#442619',
            'muted' => '#865c4c',
            'accent' => '#ea580c',
            'button' => '#ea580c',
            'buttonText' => '#ffffff',
        ],
        'storefront_minimal' => [
            'bg' => '#ffffff',
            'surface' => '#ffffff',
            'soft' => '#f5f5f6',
            'text' => '#191923',
            'muted' => '#595960',
            'accent' => '#151515',
            'button' => '#111111',
        ],
        'neon_tech' => [
            'bg' => '#080b12',
            'surface' => '#101620',
            'soft' => '#171e2a',
            'text' => '#f3f6ff',
            'muted' => '#adbed1',
            'accent' => '#49c8ff',
            'button' => '#245cdb',
        ],
    ];

    $palette = $palettes[$template];

    $themeColor = $landingPage->theme_color;

    if (
        !is_string($themeColor) ||
        !preg_match('/^#[0-9a-fA-F]{6}$/', $themeColor)
    ) {
        $themeColor = $palette['accent'];
    }

    $buttonColor = $landingPage->button_color;

    if (
        !is_string($buttonColor) ||
        !preg_match('/^#[0-9a-fA-F]{6}$/', $buttonColor)
    ) {
        $buttonColor = $palette['button'];
    }

    $hex = ltrim($buttonColor, '#');
    $red = hexdec(substr($hex, 0, 2));
    $green = hexdec(substr($hex, 2, 2));
    $blue = hexdec(substr($hex, 4, 2));

    $brightness = (
        $red * 299 +
        $green * 587 +
        $blue * 114
    ) / 1000;

    $buttonTextColor = $brightness > 155
        ? '#182033'
        : '#ffffff';

    $quoteUrl = route('landing-pages.public.price', [
        'slug' => $landingPage->slug,
    ]);

    $orderUrl = route('landing-pages.public.order', [
        'slug' => $landingPage->slug,
    ]);

    $incompleteOrderUrl = route('landing-pages.public.incomplete-order', [
        'slug' => $landingPage->slug,
    ]);
@endphp

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <meta name="description"
          content="{{ $pageDescription }}">

    <title>{{ $pageTitle }} | {{ $siteName }}</title>

    @if(!$isPreview && !empty($tracking['gtm_id']))
        <script>
            window.dataLayer = window.dataLayer || [];
            window.dataLayer.push({
                'gtm.start': new Date().getTime(),
                event: 'gtm.js'
            });
            (function(w,d,s,l,i){
                var f=d.getElementsByTagName(s)[0],
                    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';
                j.async=true;
                j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;
                f.parentNode.insertBefore(j,f);
            })(window,document,'script','dataLayer',@json($tracking['gtm_id']));
        </script>
    @endif

    @if(!$isPreview && !empty($tracking['meta_pixel_id']))
        <script>
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){
            n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};
            if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
            n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;
            s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}
            (window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', @json($tracking['meta_pixel_id']));
        </script>
    @endif

    @if($isPreview)
        <meta name="robots" content="noindex,nofollow">
    @endif

    <style>
        :root {
            --bg: {{ $palette['bg'] }};
            --surface: {{ $palette['surface'] }};
            --soft: {{ $palette['soft'] }};
            --text: {{ $palette['text'] }};
            --muted: {{ $palette['muted'] }};
            --accent: {{ $themeColor }};
            --button: {{ $buttonColor }};
            --button-text: {{ $buttonTextColor }};
            --border: rgba(128,128,128,.22);
            --shadow: 0 12px 42px rgba(15,23,42,.07);
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            color: var(--text);
            background: var(--bg);
            font-family: -apple-system, BlinkMacSystemFont,
                "Segoe UI", Arial, sans-serif;
            line-height: 1.65;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        button,
        input,
        select,
        textarea {
            font: inherit;
        }

        img {
            display: block;
            max-width: 100%;
        }

        .container {
            width: min(1160px, calc(100% - 32px));
            margin: auto;
        }

        .header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
        }

        .header-inner {
            min-height: 72px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .logo {
            font-size: 25px;
            font-weight: 900;
            letter-spacing: .5px;
            color: var(--accent);
        }

        .btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            padding: 13px 25px;
            border: 1px solid var(--button);
            border-radius: 999px;
            color: var(--button-text);
            background: var(--button);
            font-weight: 800;
            cursor: pointer;
            text-align: center;
            transition: transform .2s;
        }

        .btn:hover:not(:disabled) {
            transform: translateY(-2px);
        }

        .btn:disabled {
            opacity: .5;
            cursor: not-allowed;
        }

        .btn-outline {
            background: transparent;
            color: var(--accent);
            border-color: var(--accent);
        }

        .preview-banner {
            padding: 12px;
            background: #fff0c5;
            color: #694900;
            text-align: center;
            font-size: 13px;
            font-weight: 700;
        }

        .hero {
            padding: 44px 0 65px;
        }

        .hero-grid {
            display: grid;
            grid-template-columns: minmax(0,1fr) minmax(0,1fr);
            align-items: start;
            gap: 34px;
        }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 23px;
            box-shadow: var(--shadow);
        }

        .hero-media {
            padding: 12px;
            overflow: hidden;
            position: sticky;
            top: 95px;
        }

        .hero-media img {
            width: 100%;
            max-height: 590px;
            object-fit: contain;
            border-radius: 15px;
        }

        .video {
            width: 100%;
            aspect-ratio: 16/9;
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            background: #000;
        }

        .video iframe {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            border: 0;
        }

        .video-cover {
            position: absolute;
            inset: 0;
            display: grid;
            place-items: center;
            color: #fff;
        }

        .video-cover:focus-visible { outline-offset: -4px; }
        .video-cover img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: contain; opacity: .75; }
        .video-cover span { position: relative; padding: 10px 20px; border-radius: 999px; background: #151923; }

        .landing-video-sound {
            position: absolute;
            z-index: 2;
            inset: 0;
            margin: auto;
            width: max-content;
            max-width: calc(100% - 24px);
            height: max-content;
            min-height: 44px;
            padding: 10px 16px;
            border: 1px solid #fff;
            border-radius: 999px;
            background: #151923;
            color: #fff;
            font: inherit;
            font-weight: 700;
            box-shadow: 0 4px 16px #0008;
            cursor: pointer;
        }

        .landing-video-sound:focus-visible { outline: 3px solid #7dd3fc; outline-offset: 3px; }

        .eyebrow {
            display: inline-block;
            color: var(--accent);
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 1.4px;
        }

        .hero-title {
            font-size: clamp(29px,3.7vw,47px);
            line-height: 1.2;
            margin: 15px 0 19px;
            font-weight: 900;
            overflow-wrap: anywhere;
        }

        .subtitle {
            font-size: 16px;
            color: var(--muted);
            white-space: pre-line;
        }

        .description {
            color: var(--muted);
            font-size: 15px;
            line-height: 1.85;
            white-space: pre-line;
        }

        .benefits {
            list-style: none;
            margin: 22px 0;
            padding: 0;
            display: grid;
            gap: 10px;
        }

        .benefits li {
            display: flex;
            gap: 10px;
            align-items: flex-start;
        }

        .benefits li::before {
            content: "✓";
            flex-shrink: 0;
            color: var(--accent);
            font-weight: 900;
        }

        .price-card {
            margin-top: 23px;
            padding: 24px;
        }

        .price-label {
            color: var(--accent);
            font-weight: 800;
            font-size: 12px;
            letter-spacing: 1px;
        }

        .price-line {
            display: flex;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 13px;
            margin: 8px 0 20px;
        }

        .current-price {
            color: var(--accent);
            font-size: 34px;
            font-weight: 900;
        }

        .old-price {
            color: var(--muted);
            text-decoration: line-through;
        }

        .field label {
            display: block;
            font-size: 13px;
            font-weight: 800;
            margin-bottom: 7px;
        }

        .field input,
        .field select,
        .field textarea {
            width: 100%;
            display: block;
            background: var(--soft);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 13px;
            color: var(--text);
            outline: none;
        }

        .field input:focus,
        .field select:focus,
        .field textarea:focus {
            border-color: var(--accent);
        }

        .field textarea {
            min-height: 115px;
            resize: vertical;
        }

        .option-grid {
            display: grid;
            grid-template-columns: repeat(2,minmax(0,1fr));
            gap: 15px;
            margin: 18px 0;
        }

        .qty-box {
            display: inline-flex;
            align-items: center;
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
        }

        .qty-box button {
            width: 43px;
            height: 43px;
            cursor: pointer;
            border: 0;
            background: var(--soft);
            color: var(--accent);
            font-weight: 900;
            font-size: 20px;
        }

        .qty-box input {
            width: 58px;
            height: 43px;
            border: 0;
            text-align: center;
            background: var(--surface);
            color: var(--text);
        }

        .quote-status,
        .order-status {
            font-size: 13px;
            margin: 12px 0;
            min-height: 19px;
            color: var(--muted);
        }

        .error {
            color: #e65a5a;
        }

        .success {
            color: #16a34a;
        }

        .section {
            padding: 65px 0;
            border-top: 1px solid var(--border);
        }

        .section-head {
            text-align: center;
            margin-bottom: 34px;
        }

        .section-head h2 {
            font-size: clamp(27px,3vw,39px);
            margin: 8px 0;
        }

        .section-head p {
            color: var(--muted);
            margin: 8px 0;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(2,minmax(0,1fr));
            gap: 17px;
        }

        .feature {
            padding: 23px;
        }

        .feature strong {
            display: block;
            margin-bottom: 8px;
            font-size: 18px;
        }

        .feature p {
            color: var(--muted);
            margin: 0;
        }

        .badge-grid {
            display: grid;
            grid-template-columns: repeat(3,minmax(0,1fr));
            gap: 14px;
        }

        .trust-badge {
            padding: 20px;
            text-align: center;
            font-weight: 700;
        }

        .trust-badge .emoji {
            font-size: 26px;
            display: block;
            margin-bottom: 8px;
        }

        .gallery {
            display: grid;
            grid-template-columns: repeat(3,minmax(0,1fr));
            gap: 16px;
        }

        .gallery img {
            width: 100%;
            aspect-ratio: 1/1;
            object-fit: cover;
            border-radius: 15px;
            border: 1px solid var(--border);
            background: var(--surface);
        }

        .offer {
            padding: 33px 0;
            text-align: center;
            background: var(--soft);
        }

        .countdown {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 18px;
        }

        .count-box {
            min-width: 75px;
            padding: 13px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: var(--surface);
        }

        .count-box strong {
            display: block;
            color: var(--accent);
            font-size: 23px;
        }

        .count-box small {
            color: var(--muted);
        }

        .order-section {
            padding-bottom: 120px;
            scroll-margin-top: 95px;
        }

        .checkout-grid {
            display: grid;
            grid-template-columns: minmax(0,1.05fr) minmax(0,.95fr);
            gap: 22px;
            align-items: start;
        }

        .checkout-card,
        .summary-card {
            padding: 26px;
        }

        .checkout-card h3,
        .summary-card h3 {
            font-size: 23px;
            margin: 0 0 21px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2,minmax(0,1fr));
            gap: 15px;
        }

        .full {
            grid-column: 1/-1;
        }

        .delivery-area {
            min-width: 0;
            margin: 0;
            padding: 0;
            border: 0;
        }

        .delivery-area legend {
            padding: 0;
            margin-bottom: 4px;
            font-size: 13px;
            font-weight: 800;
        }

        .delivery-area-hint {
            margin: 0 0 8px;
            color: var(--muted);
            font-size: 12px;
        }

        .address-hint {
            margin: 0;
            color: var(--muted);
            font-size: 12px;
        }

        .delivery-area-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 205px), 1fr));
            gap: 10px;
        }

        .delivery-area-option {
            display: flex;
            align-items: center;
            gap: 9px;
            min-height: 52px;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: var(--soft);
            font-size: 14px;
            cursor: pointer;
        }

        .delivery-area-option:hover,
        .delivery-area-option:has(input:checked) {
            border-color: var(--accent);
        }

        .delivery-area-option:has(input:checked) {
            box-shadow: inset 0 0 0 1px var(--accent);
        }

        .delivery-area-option input {
            flex: none;
            margin: 0;
            accent-color: var(--accent);
        }

        .delivery-area-option strong {
            margin-inline-start: auto;
            white-space: nowrap;
        }

        .free-delivery-notice {
            padding: 12px 14px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: var(--soft);
            font-size: 14px;
            font-weight: 700;
        }

        .summary-card {
            position: sticky;
            top: 95px;
        }

        .summary-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 14px;
            padding: 12px 0;
            border-bottom: 1px solid var(--border);
        }

        .summary-row span {
            color: var(--muted);
        }

        .summary-row strong {
            text-align: right;
            overflow-wrap: anywhere;
        }

        .summary-row.total strong {
            font-size: 27px;
            color: var(--accent);
        }

        .delivery-note {
            margin: 14px 0 0;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--soft);
            font-size: 13px;
            color: var(--muted);
            overflow-wrap: anywhere;
        }

        .delivery-note strong {
            display: block;
            margin-bottom: 3px;
            color: var(--text);
        }

        .delivery-note p { margin: 0; white-space: pre-line; }

        .thank-you {
            display: none;
            text-align: center;
            padding: 30px;
        }

        .thank-you h2 {
            color: var(--accent);
        }

        .thank-you-icon {
            font-size: 50px;
            color: #16a34a;
        }

        .mobile-bar {
            display: none;
        }

        footer {
            padding: 30px;
            text-align: center;
            color: var(--muted);
            border-top: 1px solid var(--border);
            font-size: 13px;
        }

        @media(max-width:900px) {
            .hero-grid,
            .checkout-grid {
                grid-template-columns: 1fr;
            }

            .hero-media,
            .summary-card {
                position: static;
            }

            .badge-grid {
                grid-template-columns: repeat(2,minmax(0,1fr));
            }
        }

        @media(max-width:650px) {
            .container {
                width: calc(100% - 24px);
            }

            .header-inner {
                min-height: 60px;
            }

            .logo {
                font-size: 20px;
            }

            .header .btn {
                padding: 8px 13px;
                font-size: 12px;
            }

            .hero {
                padding: 22px 0 35px;
            }

            .hero-title {
                font-size: 30px;
            }

            .price-card,
            .checkout-card,
            .summary-card {
                padding: 18px;
            }

            .form-grid,
            .option-grid,
            .feature-grid {
                grid-template-columns: 1fr;
            }

            .gallery {
                grid-template-columns: repeat(2,minmax(0,1fr));
            }

            .section {
                padding: 45px 0;
            }

            .mobile-bar {
                display: block;
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                z-index: 90;
                background: var(--surface);
                border-top: 1px solid var(--border);
                padding: 10px 14px;
            }

            .mobile-bar-inner {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
            }

            .mobile-price {
                color: var(--accent);
                font-weight: 900;
                font-size: 20px;
            }

            .btn.mobile-order-cta {
                padding: 12px 17px;
                font-size: inherit;
                white-space: nowrap;
            }
        }

        @media(prefers-reduced-motion:reduce) {
            html {
                scroll-behavior: auto;
            }
        }
    </style>
    @if($isStorefront)
        @include('frontend.landing-pages.storefront-styles')
    @elseif($isNeon)
        @include('frontend.landing-pages.neon-styles')
    @endif
</head>

<body @if($isStorefront) id="landing-top" @endif @if($isNeon) class="neon-landing" @endif>
@if(!$isPreview && !empty($tracking['gtm_id']))
    <noscript><iframe
        src="https://www.googletagmanager.com/ns.html?id={{ urlencode($tracking['gtm_id']) }}"
        height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
@endif
@if(!$isPreview && !empty($tracking['meta_pixel_id']))
    <noscript><img height="1" width="1" style="display:none"
        src="https://www.facebook.com/tr?id={{ urlencode($tracking['meta_pixel_id']) }}&ev=PageView&noscript=1"
        alt=""></noscript>
@endif

@if($isPreview)
    <div class="preview-banner">
        Admin Preview Mode: এখানে Design ও Form পরীক্ষা করা যাবে।
        বাস্তব Order Save হবে না।
    </div>
@endif

@if($isStorefront)
    @include('frontend.landing-pages.storefront-header')
@else
<header class="header">
    <div class="container header-inner">
        <a href="#top" class="logo">@if($isNeon) MASE<span>MART</span> @else MASEMART @endif</a>

        <a href="#order-form" class="btn btn-outline">
            অর্ডার করুন
        </a>
    </div>
</header>
@endif

<main id="top">

    @if($isStorefront)
        @include('frontend.landing-pages.storefront-hero')
    @elseif($isNeon)
        @include('frontend.landing-pages.neon-hero')
    @else
    <section class="hero">
        <div class="container hero-grid">

            <div class="hero-media card">
                @if($videoHero)
                    <div class="video">
                        @include('frontend.landing-pages.video-cover')
                    </div>
                @elseif($heroImage)
                    <img
                        src="{{ $heroImage }}"
                        alt="{{ $product->name }}">
                @else
                    <div style="padding:90px 20px;text-align:center;">
                        Product Image
                    </div>
                @endif
            </div>

            <div>
                <span class="eyebrow">
                    {{ $landingPage->offer_text ?: 'MASEMART COLLECTION' }}
                </span>

                <h1 class="hero-title">
                    {{ $landingPage->headline ?: $product->name }}
                </h1>

                @if($landingPage->subtitle)
                    <p class="subtitle">
                        {{ $landingPage->subtitle }}
                    </p>
                @endif

                @if($landingPage->description)
                    <p class="description">
                        {{ \Illuminate\Support\Str::limit(
                            strip_tags($landingPage->description),
                            210
                        ) }}
                    </p>
                @endif

                @if(count($benefits))
                    <ul class="benefits">
                        @foreach(array_slice($benefits, 0, 5) as $benefit)
                            <li>{{ $benefit }}</li>
                        @endforeach
                    </ul>
                @endif

                <div class="price-card card">
                    <div class="price-label">
                        PRODUCT PRICE
                    </div>

                    <div class="price-line">
                        <strong class="current-price" id="heroPrice">
                            ৳{{ number_format($basePrice, 2) }}
                        </strong>

                        @if($regularPrice > $basePrice)
                            <span class="old-price">
                                ৳{{ number_format($regularPrice, 2) }}
                            </span>
                        @endif
                    </div>

                    @include('frontend.landing-pages.product-options')

                    <div
                        class="quote-status"
                        id="quoteStatus"
                        role="status"
                        aria-live="polite">
                        Price ও Stock যাচাই হচ্ছে...
                    </div>

                    <a
                        href="#order-form"
                        class="btn"
                        style="width:100%;margin-top:10px;">
                        {{ $buttonText }} ↓
                    </a>
                </div>
            </div>
        </div>
    </section>
    @endif

    @if($landingPage->offer_enabled)
        <section class="offer" id="landing-offer">
            <div class="container">
                <strong class="eyebrow">
                    {{ $landingPage->offer_text ?: 'বিশেষ অফার' }}
                </strong>

                @if($deadline)
                    <div
                        class="countdown"
                        id="countdown"
                        data-deadline="{{ $deadline }}">

                        @foreach(['দিন','ঘণ্টা','মিনিট','সেকেন্ড'] as $unit)
                            <div class="count-box">
                                <strong data-counter>00</strong>
                                <small>{{ $unit }}</small>
                            </div>
                        @endforeach
                    </div>

                    <p
                        id="offerExpired"
                        style="display:none;">
                        অফারের নির্ধারিত সময় শেষ হয়েছে।
                    </p>
                @endif
            </div>
        </section>
    @endif

    @if($landingPage->features_enabled && count($features))
        <section class="section">
            <div class="container">
                <div class="section-head">
                    <span class="eyebrow">{{ $isNeon ? 'FEATURES' : 'PRODUCT HIGHLIGHTS' }}</span>
                    <h2>পণ্যের <span>বিশেষত্ব</span></h2>
                </div>

                <div class="feature-grid">
                    @foreach($features as $feature)
                        <article class="feature card">
                            @if($isNeon)<span class="neon-feature-icon" aria-hidden="true">{{ ['✦','◈','✧','◉'][$loop->index % 4] }}</span>@endif
                            <strong>
                                {{ $feature['title'] ?? '' }}
                            </strong>

                            <p>
                                {{ $feature['description'] ?? '' }}
                            </p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if(!$isNeon && $landingPage->trust_badges_enabled && count($badges))
        <section class="section">
            <div class="container">
                <div class="section-head">
                    <span class="eyebrow">CUSTOMER TRUST</span>
                    <h2>কেন {{ $siteName }} থেকে অর্ডার করবেন?</h2>
                </div>

                <div class="badge-grid">
                    @foreach($badges as $badge)
                        <div class="trust-badge card">
                            <span class="emoji">
                                {{ $badge['icon'] ?? '✓' }}
                            </span>

                            {{ $badge['text'] ?? '' }}
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if($isNeon)
        @include('frontend.landing-pages.neon-details')
    @endif

    @if(!$isStorefront && $landingPage->gallery_enabled && count($gallery))
        <section class="section">
            <div class="container">
                <div class="section-head">
                    <span class="eyebrow">PRODUCT GALLERY</span>
                    <h2>পণ্যের গ্যালারি</h2>
                </div>

                <div class="gallery">
                    @foreach($gallery as $image)
                        <img
                            src="{{ \App\Models\LandingPage::mediaUrl($image) }}"
                            alt="{{ $product->name }}"
                            loading="lazy">
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if($isStorefront)
        @include('frontend.landing-pages.storefront-details')
    @else
    @if($embedUrl && !$videoHero)
        <section class="section">
            <div
                class="container"
                style="max-width:850px;">

                <div class="section-head">
                    <span class="eyebrow">PRODUCT VIDEO</span>
                    <h2>ভিডিওতে পণ্যটি দেখুন</h2>
                </div>

                <div class="video">
                    @include('frontend.landing-pages.video-cover')
                </div>
            </div>
        </section>
    @endif

    @if(!$isNeon && $landingPage->description)
        <section class="section">
            <div
                class="container"
                style="max-width:850px;">

                <div class="section-head">
                    <span class="eyebrow">PRODUCT DETAILS</span>
                    <h2>পণ্যের বিস্তারিত</h2>
                </div>

                <p class="description">
                    {{ strip_tags($landingPage->description) }}
                </p>
            </div>
        </section>
    @endif
    @endif

    <section class="section order-section" id="order-form">
        <div class="container">

            <div class="section-head">
                <span class="eyebrow">SECURE CHECKOUT</span>

                <h2>আপনার অর্ডার সম্পন্ন করুন</h2>

                <p>
                    নিচের তথ্য পূরণ করে Cash on Delivery-তে
                    অর্ডার করুন।
                </p>
            </div>

            <div id="checkoutContent" class="checkout-grid">

                <div class="checkout-card card">
                    <h3>Customer Information</h3>

                    <form id="landingOrderForm" novalidate>
                        <div aria-hidden="true" inert style="position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%);">
                            <label>Leave this field empty <input name="checkout_website" tabindex="-1" autocomplete="off"></label>
                        </div>
                        <div class="form-grid">

                            <div class="field">
                                <label for="customerName">
                                    আপনার নাম *
                                </label>

                                <input
                                    type="text"
                                    id="customerName"
                                    name="customer_name"
                                    maxlength="255"
                                    autocomplete="section-checkout shipping name"
                                    placeholder="আপনার পূর্ণ নাম"
                                    required>
                            </div>

                            <div class="field">
                                <label for="customerPhone">
                                    মোবাইল নম্বর *
                                </label>

                                <input
                                    type="tel"
                                    id="customerPhone"
                                    name="customer_phone"
                                    maxlength="20"
                                    autocomplete="section-checkout shipping tel"
                                    placeholder="01XXXXXXXXX"
                                    required>
                            </div>

                            @if($isNeon)
                                <div class="full neon-order-options">
                                    @include('frontend.landing-pages.product-options')
                                    <div id="quoteStatus" class="quote-status" role="status" aria-live="polite"></div>
                                </div>
                            @endif

                            <div class="field full">
                                <label for="customerAddress">
                                    সম্পূর্ণ ঠিকানা *
                                </label>

                                <textarea
                                    id="customerAddress"
                                    name="customer_address"
                                    maxlength="2000"
                                    autocomplete="section-checkout shipping street-address"
                                    placeholder="বাসা, রোড, এলাকা, জেলা"
                                    aria-describedby="landingAddressHint"
                                    required></textarea>
                                <p id="landingAddressHint" class="address-hint">{{ (new \App\Support\DeliveryAddress)->message() }}</p>
                            </div>

                            @if($freeDelivery)
                                <div class="free-delivery-notice full">ফ্রি ডেলিভারি — কোনো ডেলিভারি চার্জ নেই</div>
                            @else
                                <fieldset id="deliveryArea" class="delivery-area full" aria-describedby="deliveryAreaHint">
                                    <legend>ডেলিভারি এরিয়া *</legend>
                                    <p id="deliveryAreaHint" class="delivery-area-hint">চার্জ ও মোট দেখতে আপনার ডেলিভারি এরিয়া বেছে নিন।</p>
                                    <div class="delivery-area-options">
                                        @foreach([60 => 'ঢাকার ভিতরে', 120 => 'ঢাকার বাইরে'] as $charge => $area)
                                            <label class="delivery-area-option">
                                                <input type="radio" name="delivery_area" value="{{ $charge }}" required>
                                                <span>{{ $area }}</span>
                                                <strong>৳{{ $charge }}</strong>
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endif
                        </div>

                        @if($isNeon)
                            <div class="neon-payment">
                                <span aria-hidden="true">◉</span>
                                <div><strong>ক্যাশ অন ডেলিভারি</strong><small>পণ্য হাতে পেয়ে টাকা দিন।</small></div>
                            </div>
                            @include('frontend.landing-pages.order-summary')
                        @endif

                        @if($deliveryNote !== '')
                            <div class="delivery-note">
                                <strong>ডেলিভারি নোট</strong>
                                <p>{{ $deliveryNote }}</p>
                            </div>
                        @endif

                        <div id="landingCheckoutWidget"></div>
                        <div
                            id="orderStatus"
                            class="order-status"
                            role="status"
                            aria-live="polite"></div>

                        <button type="submit" class="btn" id="placeOrderButton" style="width:100%;" disabled>
                            {{ $isPreview ? 'Preview Mode: Order Disabled' : 'অর্ডার নিশ্চিত করুন' }}
                        </button>

                        <p
                            style="font-size:12px;color:var(--muted);text-align:center;">
                            Order Submit করার সময় Product Price
                            ও Stock আবার যাচাই করা হবে।
                        </p>
                    </form>
                </div>

                @unless($isNeon)
                    @include('frontend.landing-pages.order-summary')
                @endunless
            </div>

            <div id="thankYou" class="thank-you card">
                <div class="thank-you-icon">✓</div>

                <h2>অর্ডার সফল হয়েছে!</h2>

                <p>
                    ধন্যবাদ! আপনার অর্ডার {{ $siteName }}-এ
                    গ্রহণ করা হয়েছে।
                </p>

                <p>
                    Order ID:
                    <strong id="successOrderId"></strong>
                </p>

                <p>
                    Total:
                    <strong id="successTotal"></strong>
                </p>

                <p>Payment: Cash on Delivery</p>
                <p><a id="landingTrackOrder" href="{{ route('orders.track') }}" style="color:inherit;text-decoration:underline;font-weight:700">অর্ডার ট্র্যাক করুন</a></p>
            </div>

        </div>
    </section>

</main>

<div class="mobile-bar" id="mobileOrderBar">
    <div class="mobile-bar-inner">
        <div>
            <small>Product Price</small>

            <div class="mobile-price" id="mobilePrice">
                ৳{{ number_format($basePrice, 2) }}
            </div>
        </div>

        <a href="#order-form" class="btn mobile-order-cta">
            অর্ডার করুন
        </a>
    </div>
</div>

<footer>
    © {{ date('Y') }} {{ $siteName }}. All rights reserved.
</footer>

@unless($isPreview)
    <script src="{{ asset('js/meta-ad-visit.js') }}?v=1"></script>
@endunless
<script>
document.addEventListener('DOMContentLoaded', function () {

    @if($embedUrl)
        @include('frontend.landing-pages.video-script')
    @endif

    const isPreview = @json($isPreview);
    const quoteUrl = @json($quoteUrl);
    const orderUrl = @json($orderUrl);
    const basePrice = @json($basePrice);
    const freeDelivery = @json($freeDelivery);

    const csrfToken = document.querySelector(
        'meta[name="csrf-token"]'
    ).getAttribute('content');

    const trackingEnabled = @json(!$isPreview);
    const directPixelId = @json($tracking['meta_pixel_id'] ?? null);
    const ga4MeasurementId = @json($tracking['ga4_measurement_id'] ?? null);
    const trackingItem = {
        item_id: @json((string) $product->id),
        item_name: @json($product->name),
        item_category: @json(optional($product->category)->name ?: 'Unknown'),
        price: Number(@json($basePrice)),
        quantity: 1
    };

    function trackingEventId(name) {
        return name + '_' + Date.now() + '_' +
            Math.random().toString(36).slice(2, 10);
    }

    function ga4CheckoutContext() {
        if (!/^G-[A-Z0-9]{4,20}$/i.test(ga4MeasurementId || '')) return {};
        const cookie = name => document.cookie.split('; ')
            .find(entry => entry.startsWith(name + '='))?.slice(name.length + 1) || '';
        const client = cookie('_ga').match(/^GA\d+\.\d+\.([0-9]{1,20}\.[0-9]{1,20})$/);
        const session = cookie('_ga_' + ga4MeasurementId.slice(2))
            .match(/^GS\d+\.\d+\.s?([0-9]{10,})(?:[.$]|$)/);
        return {
            ...(client && {ga_client_id: client[1]}),
            ...(session && {ga_session_id: session[1]})
        };
    }

    function trackCommerce(eventName, ecommerce, metaName) {
        if (!trackingEnabled) return;

        const id = trackingEventId(eventName);
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({ ecommerce: null });
        window.dataLayer.push({
            event: eventName,
            event_id: id,
            ecommerce
        });

        // If GTM alone installed fbq, its own tag sends the event; don't send it again.
        if (directPixelId && metaName && typeof window.fbq === 'function') {
            const items = ecommerce.items || [];
            window.fbq('trackSingle', directPixelId, metaName, {
                content_ids: items.map(item => String(item.item_id)),
                contents: items.map(item => ({
                    id: String(item.item_id),
                    quantity: Number(item.quantity || 1),
                    item_price: Number(item.price || 0)
                })),
                content_name: items[0]?.item_name || document.title,
                content_type: 'product',
                currency: ecommerce.currency || 'BDT',
                value: Number(ecommerce.value || 0),
                num_items: items.reduce(
                    (total, item) => total + Number(item.quantity || 1),
                    0
                ),
                order_id: ecommerce.transaction_id || undefined
            }, { eventID: id });
        }
    }

    if (trackingEnabled) {
        window.dataLayer = window.dataLayer || [];
        const pageId = trackingEventId('page_view');
        window.dataLayer.push({
            event: 'page_view',
            event_id: pageId,
            page_path: window.location.pathname,
            page_location: window.location.href,
            page_title: document.title
        });
        if (directPixelId && typeof window.fbq === 'function') {
            window.fbq('trackSingle', directPixelId, 'PageView', {}, { eventID: pageId });
        }
        trackCommerce('view_item', {
            currency: 'BDT',
            value: Number(trackingItem.price),
            items: [trackingItem]
        }, 'ViewContent');
    }

    const colorInput = document.getElementById('heroColor');
    const sizeInput = document.getElementById('heroSize');
    const qtyInput = document.getElementById('heroQty');
    const deliveryArea = document.getElementById('deliveryArea');

    const heroPrice = document.getElementById('heroPrice');
    const mobilePrice = document.getElementById('mobilePrice');

    const quoteStatus = document.getElementById('quoteStatus');
    const orderStatus = document.getElementById('orderStatus');

    const summaryColor = document.getElementById('summaryColor');
    const summarySize = document.getElementById('summarySize');
    const summaryQty = document.getElementById('summaryQty');
    const summaryUnitPrice = document.getElementById('summaryUnitPrice');
    const summarySubtotal = document.getElementById('summarySubtotal');
    const summaryDelivery = document.getElementById('summaryDelivery');
    const summaryTotal = document.getElementById('summaryTotal');

    const orderForm = document.getElementById('landingOrderForm');
    const orderButton = document.getElementById('placeOrderButton');
    const incompleteOrderUrl = @json($incompleteOrderUrl);

    let requestId = 0;
    let validatedQuote = null;
    let quotePending = false;
    let placingOrder = false;
    let orderCompleted = false;
    let incompleteOrderTimer = null;
    let incompleteOrderToken = null;
    let incompleteCapturePhone = null;
    let incompleteCaptureAttempt = null;

    function newCaptureAttempt() {
        return window.crypto?.randomUUID?.() ||
            Date.now() + '-' + Math.random().toString(36).slice(2);
    }

    function scheduleIncompleteOrderCapture() {
        if (isPreview || orderCompleted) return;

        const currentPhone = normalizePhone(
            document.getElementById('customerPhone').value
        );

        if (!/^01[3-9][0-9]{8}$/.test(currentPhone)) {
            incompleteCapturePhone = null;
        }

        window.clearTimeout(incompleteOrderTimer);
        incompleteOrderTimer = window.setTimeout(captureIncompleteOrder, 900);
    }

    async function captureIncompleteOrder() {
        if (isPreview || orderCompleted) return;

        const name = document.getElementById('customerName').value.trim();
        const phone = normalizePhone(document.getElementById('customerPhone').value);

        if (!/^01[3-9][0-9]{8}$/.test(phone)) {
            incompleteCapturePhone = null;
            return;
        }

        if (incompleteCapturePhone !== phone) {
            incompleteCapturePhone = phone;
            incompleteCaptureAttempt = newCaptureAttempt();
            incompleteOrderToken = null;
        }

        if (name.length < 2) return;

        const delivery = getDelivery();
        const data = {
            customer_name: name,
            customer_phone: phone,
            customer_address: document.getElementById('customerAddress').value.trim() || null,
            ...(!freeDelivery && delivery !== null && { delivery_area: String(delivery) }),
            qty: getQty(),
            color: getColor() || null,
            size: getSize() || null,
            capture_attempt: incompleteCaptureAttempt,
            source_path: window.location.pathname + window.location.search
        };

        try {
            const response = await fetch(incompleteOrderUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                credentials: 'same-origin',
                body: JSON.stringify(data)
            });

            if (response.ok) {
                const payload = await response.json();
                if (payload?.data?.token) incompleteOrderToken = payload.data.token;
            }
        } catch (error) {
            // Draft capture must never interrupt the customer's checkout.
        }
    }

    function money(value) {
        return '৳' + Number(value).toLocaleString('en-BD', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function getQty() {
        const value = Number(qtyInput.value);

        if (!Number.isInteger(value)) {
            return 1;
        }

        return Math.max(1, Math.min(100, value));
    }

    function getColor() {
        return colorInput ? colorInput.value : '';
    }

    function getSize() {
        return sizeInput ? sizeInput.value : '';
    }

    function getDelivery() {
        if (freeDelivery) return 0;
        const selected = deliveryArea.querySelector('input:checked');
        return selected ? Number(selected.value) : null;
    }

    function quoteMessage(message, type) {
        quoteStatus.textContent = message;

        quoteStatus.className =
            'quote-status' + (type ? ' ' + type : '');
    }

    function orderMessage(message, type) {
        orderStatus.textContent = message;

        orderStatus.className =
            'order-status' + (type ? ' ' + type : '');
    }

    function updateButton() {
        const purchaseUnavailable =
            isPreview ||
            placingOrder ||
            orderCompleted ||
            quotePending ||
            !validatedQuote;
        orderButton.disabled = purchaseUnavailable || getDelivery() === null;
        @if($isStorefront)
            if (sfCartButton) sfCartButton.disabled = purchaseUnavailable || sfAddingToCart;
        @endif
    }

    function updateSummary() {
        const qty = getQty();
        const delivery = getDelivery();

        summaryColor.textContent = getColor() || 'Not required';
        summarySize.textContent = getSize() || 'Not required';
        summaryQty.textContent = qty;

        summaryDelivery.textContent = freeDelivery ? 'ফ্রি (৳০)' : (delivery === null ? '—' : money(delivery));

        if (!validatedQuote) {
            summaryUnitPrice.textContent = '—';
            summarySubtotal.textContent = '—';
            summaryTotal.textContent = '—';
            return;
        }

        const subtotal = Number(validatedQuote.subtotal);

        summaryUnitPrice.textContent = money(
            validatedQuote.unit_price
        );

        summarySubtotal.textContent = money(subtotal);

        summaryTotal.textContent = delivery === null ? '—' : money(subtotal + delivery);
    }

    function showBasePrice() {
        heroPrice.textContent = money(basePrice);
        mobilePrice.textContent = money(basePrice);
        @if($isStorefront)
            showStorefrontDiscount(basePrice);
        @endif
    }

    function invalidateQuote(message, type) {
        validatedQuote = null;
        quotePending = false;

        showBasePrice();

        quoteMessage(message, type);
        updateSummary();
        updateButton();
    }

    async function refreshQuote() {
        const currentRequest = ++requestId;

        qtyInput.value = getQty();

        const qty = getQty();
        const color = getColor();
        const size = getSize();

        validatedQuote = null;
        quotePending = false;

        showBasePrice();
        updateSummary();
        updateButton();

        if ((colorInput && !color) || (sizeInput && !size)) {
            invalidateQuote(
                'প্রয়োজনীয় Color ও Size নির্বাচন করুন।',
                ''
            );
            return;
        }

        if (isPreview) {
            validatedQuote = {
                unit_price: basePrice,
                subtotal: basePrice * qty
            };

            quoteMessage(
                'Admin Preview: এটি আনুমানিক Price।',
                ''
            );

            updateSummary();
            updateButton();
            return;
        }

        quotePending = true;

        quoteMessage(
            'Product Price ও Stock যাচাই হচ্ছে...',
            ''
        );

        updateButton();

        const params = new URLSearchParams();

        params.set('qty', String(qty));

        if (color) params.set('color', color);
        if (size) params.set('size', size);

        try {
            const response = await fetch(
                quoteUrl + '?' + params.toString(),
                {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    },
                    cache: 'no-store'
                }
            );

            const payload = await response.json();

            if (currentRequest !== requestId) {
                return;
            }

            quotePending = false;

            if (!response.ok || !payload.success) {
                invalidateQuote(
                    payload.message || 'Product unavailable.',
                    'error'
                );
                return;
            }

            const data = payload.data || {};

            const unitPrice = Number(data.unit_price);
            const subtotal = Number(data.subtotal);

            if (
                !Number.isFinite(unitPrice) ||
                !Number.isFinite(subtotal) ||
                unitPrice < 0 ||
                subtotal < 0 ||
                (
                    data.qty !== undefined &&
                    Number(data.qty) !== qty
                )
            ) {
                invalidateQuote(
                    'Invalid Price Response.',
                    'error'
                );
                return;
            }

            validatedQuote = {
                unit_price: unitPrice,
                subtotal: subtotal
            };

            heroPrice.textContent = money(unitPrice);
            mobilePrice.textContent = money(unitPrice);
            @if($isStorefront)
                showStorefrontDiscount(unitPrice);
            @endif

            quoteMessage(
                @json($isStorefront ? 'In Stock' : 'Product Price ও Stock যাচাই হয়েছে।'),
                'success'
            );

            updateSummary();
            updateButton();

        } catch (error) {
            if (currentRequest !== requestId) {
                return;
            }

            invalidateQuote(
                'Price যাচাই করা যাচ্ছে না। আবার চেষ্টা করুন।',
                'error'
            );
        }
    }

    document.getElementById('qtyMinus')
        .addEventListener('click', function () {
            qtyInput.value = Math.max(1, getQty() - 1);
            refreshQuote();
        });

    document.getElementById('qtyPlus')
        .addEventListener('click', function () {
            qtyInput.value = Math.min(100, getQty() + 1);
            refreshQuote();
        });

    qtyInput.addEventListener('change', refreshQuote);

    if (colorInput) {
        colorInput.addEventListener('change', refreshQuote);
    }

    if (sizeInput) {
        sizeInput.addEventListener('change', refreshQuote);
    }

    deliveryArea?.addEventListener('change', function () {
        updateSummary();
        updateButton();
    });

    orderForm.addEventListener('input', scheduleIncompleteOrderCapture);
    orderForm.addEventListener('change', scheduleIncompleteOrderCapture);

    @if($isStorefront)
        @include('frontend.landing-pages.storefront-script')
    @endif

    let checkoutTracked = false;

    function trackBeginCheckout() {
        if (checkoutTracked) return;
        checkoutTracked = true;
        const qty = getQty();
        trackCommerce('begin_checkout', {
            currency: 'BDT',
            value: Number(basePrice) * qty + (getDelivery() ?? 0),
            items: [{ ...trackingItem, quantity: qty }]
        }, 'InitiateCheckout');
    }

    document.querySelectorAll(
        'a[href="#order-form"]'
    ).forEach(function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();

            trackBeginCheckout();

            document.getElementById('order-form')
                .scrollIntoView({
                    block: 'start'
                });
        });
    });

    function normalizePhone(value) {
        let phone = String(value || '')
            .replace(/[\s()-]/g, '');

        if (phone.startsWith('+880')) {
            phone = '0' + phone.substring(4);
        } else if (phone.startsWith('880')) {
            phone = '0' + phone.substring(3);
        }

        return phone;
    }

    async function placeOrder() {
        if (isPreview || placingOrder || orderCompleted) {
            return;
        }

        if (!validatedQuote || quotePending) {
            orderMessage(
                'প্রথমে Product Price যাচাই করুন।',
                'error'
            );
            return;
        }

        const nameField = document.getElementById('customerName');
        const phoneField = document.getElementById('customerPhone');
        const addressField = document.getElementById('customerAddress');

        const customerName = nameField.value.trim();
        const customerPhone = normalizePhone(phoneField.value);
        const customerAddress = addressField.value.trim();

        if (!customerName) {
            orderMessage('আপনার নাম লিখুন।', 'error');
            nameField.focus();
            return;
        }

        if (!/^01[0-9]{9}$/.test(customerPhone)) {
            orderMessage(
                'সঠিক ১১ সংখ্যার মোবাইল নম্বর দিন।',
                'error'
            );

            phoneField.focus();
            return;
        }

        const addressParts = customerAddress.toLowerCase().split(/[\s\p{Z},;،，।]+/u)
            .map(part => part.replace(/[^\p{L}\p{M}\p{N}]/gu, ''))
            .filter(part => /[\p{L}\p{N}]/u.test(part));
        if (!/\p{L}/u.test(customerAddress) || new Set(addressParts).size < 3) {
            orderMessage(document.getElementById('landingAddressHint').textContent, 'error');

            addressField.focus();
            return;
        }

        const delivery = getDelivery();
        if (delivery === null) {
            orderMessage('আপনার ডেলিভারি এরিয়া বেছে নিন।', 'error');
            deliveryArea.querySelector('input').focus();
            return;
        }

        const purchaseQuote = validatedQuote;
        const adVisit = window.masemartMetaAdVisit?.();
        const originalLabel = orderButton.textContent;
        trackBeginCheckout();

        placingOrder = true;

        updateButton();

        orderButton.textContent = 'অর্ডার প্রসেস হচ্ছে...';

        orderMessage(
            'আপনার অর্ডার যাচাই করা হচ্ছে...',
            ''
        );

        const requestData = {
            customer_name: customerName,
            customer_phone: customerPhone,
            customer_address: customerAddress,
            ...(adVisit && {meta_ad_visit: adVisit}),
            ...ga4CheckoutContext(),
            ...(!freeDelivery && { delivery_area: String(delivery) }),
            qty: getQty(),
            color: getColor() || null,
            size: getSize() || null,
            ...(incompleteCaptureAttempt && { capture_attempt: incompleteCaptureAttempt }),
            ...(incompleteOrderToken && { incomplete_order_token: incompleteOrderToken })
        };

        try {
            const { prepareCheckout } = await import('/js/checkout-guard.js?v=1');
            const proof = await prepareCheckout('landing_order', document.getElementById('landingCheckoutWidget'), orderForm.elements.checkout_website);
            const response = await fetch(orderUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                credentials: 'same-origin',
                body: JSON.stringify({ ...requestData, ...proof })
            });

            let payload;

            try {
                payload = await response.json();
            } catch (error) {
                throw new Error(
                    'Server Response পাওয়া যায়নি। Admin Orders যাচাই করুন।'
                );
            }

            if (!response.ok || !payload.success) {
                let message = payload.message ||
                    'Order could not be completed.';

                if (response.status === 429) {
                    message =
                        'অনেকবার চেষ্টা করা হয়েছে। কিছুক্ষণ অপেক্ষা করুন।';
                }

                if (payload.errors) {
                    const errors = Object.values(payload.errors);
                    const first = errors[0];

                    if (Array.isArray(first) && first.length) {
                        message = first[0];
                    }
                }

                throw new Error(message);
            }

            orderCompleted = true;
            validatedQuote = null;

            const orderNumber = String(payload.data?.order_id || '');
            const purchaseTotal = Number(
                payload.data?.total ??
                Number(purchaseQuote.subtotal) + delivery
            );

            document.getElementById('checkoutContent')
                .style.display = 'none';

            document.getElementById('thankYou')
                .style.display = 'block';

            document.getElementById('successOrderId')
                .textContent = orderNumber;

            if (orderNumber) {
                const trackOrder = document.getElementById('landingTrackOrder');
                const trackUrl = new URL(trackOrder.href);
                trackUrl.searchParams.set('order', orderNumber);
                trackOrder.href = trackUrl.toString();
            }

            document.getElementById('successTotal')
                .textContent = money(purchaseTotal);

            document.getElementById('mobileOrderBar')
                .style.display = 'none';

            const headerOrder = document.getElementById('sfHeaderOrder');
            if (headerOrder) headerOrder.hidden = true;

            document.getElementById('order-form')
                .scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });

        } catch (error) {
            orderMessage(
                error.message || 'Order failed.',
                'error'
            );

        } finally {
            placingOrder = false;

            if (!orderCompleted) {
                orderButton.textContent = originalLabel;
            }

            updateButton();
        }
    }

    orderForm.addEventListener('submit', (event) => {
        event.preventDefault();
        placeOrder();
    });

    const countdown = document.getElementById('countdown');

    if (countdown) {
        const deadline = new Date(
            countdown.dataset.deadline
        ).getTime();

        const counters = countdown.querySelectorAll(
            '[data-counter]'
        );

        const expired = document.getElementById('offerExpired');

        function renderCountdown() {
            if (!Number.isFinite(deadline)) {
                countdown.style.display = 'none';
                return true;
            }

            const remaining = Math.max(
                0,
                Math.floor((deadline - Date.now()) / 1000)
            );

            const values = [
                Math.floor(remaining / 86400),
                Math.floor((remaining % 86400) / 3600),
                Math.floor((remaining % 3600) / 60),
                remaining % 60
            ];

            values.forEach(function (value, index) {
                if (counters[index]) {
                    counters[index].textContent =
                        String(value).padStart(2, '0');
                }
            });

            if (remaining === 0) {
                countdown.style.display = 'none';

                if (expired) {
                    expired.style.display = 'block';
                }

                return true;
            }

            return false;
        }

        if (!renderCountdown()) {
            const interval = setInterval(function () {
                if (renderCountdown()) {
                    clearInterval(interval);
                }
            }, 1000);
        }
    }

    showBasePrice();
    updateSummary();
    updateButton();
    refreshQuote();
});
</script>

</body>
</html>
