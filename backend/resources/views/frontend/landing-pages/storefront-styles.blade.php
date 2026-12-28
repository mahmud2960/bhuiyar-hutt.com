<style>
    .sf-symbols { position:absolute; width:0; height:0; pointer-events:none; }
    .sf-icon { width:18px; height:18px; fill:none; stroke:currentColor; stroke-width:1.7; stroke-linecap:round; stroke-linejoin:round; flex:none; }
    .sf-header, .sf-hero, .sf-description { --sf-line:#e6e6e9; --sf-red:#d61729; }
    .sf-header .container, .sf-hero .container, .sf-description { width:min(1240px, calc(100% - 40px)); }
    .sf-header { color:#111; box-shadow:0 2px 8px #15152108; border-bottom-color:var(--sf-line); }
    .sf-header-row { display:grid; grid-template-columns:1fr minmax(220px, 430px) 1fr; align-items:center; gap:20px; min-height:76px; }
    .sf-brand { width:fit-content; font-size:24px; font-weight:900; letter-spacing:-.07em; }
    .sf-brand-top, .sf-header-order { display:none; }
    .sf-search { display:flex; align-items:center; padding-inline-start:14px; gap:6px; border:1px solid var(--sf-line); border-radius:999px; background:#f5f5f5; }
    .sf-search .sf-icon { color:#72727a; }
    .sf-search input { padding:8px 0; width:100%; min-width:0; border:0; background:transparent; color:#111; font-size:14px; }
    .sf-search button { flex:none; cursor:pointer; padding:9px 17px; border:0; border-radius:999px; background:#111; color:#fff; font-size:13px; font-weight:700; }
    .sf-header-actions { display:flex; justify-content:flex-end; gap:20px; }
    .sf-header-actions a { position:relative; display:grid; justify-items:center; gap:2px; white-space:nowrap; font-size:13px; }
    .sf-cart-count { position:absolute; inset:-5px 0 auto auto; background:#d61729; color:#fff; border-radius:999px; padding:0 4px; min-width:15px; text-align:center; font-size:10px; }
    .sf-nav { display:flex; justify-content:center; gap:28px; border-top:1px solid var(--sf-line); padding:10px 16px; font-size:14px; font-weight:700; }
    .sf-nav a:hover, .sf-header-actions a:hover { text-decoration:underline; }
    .sf-hero { padding:28px 0 0; }
    .sf-hero-grid { gap:28px; }
    .sf-gallery { min-width:0; }
    .sf-stage { position:relative; display:grid; place-items:center; aspect-ratio:1; overflow:hidden; background:#fafafa; border:1px solid var(--sf-line); border-radius:16px; }
    .sf-stage img { position:absolute; inset:0; width:100%; height:100%; object-fit:contain; background:#fff; }
    .sf-placeholder { padding:1rem; color:var(--muted); text-align:center; }
    .sf-thumbnails { display:flex; gap:8px; overflow-x:auto; padding:4px 3px 6px; margin:8px -3px 0; }
    .sf-thumbnails button { flex:0 0 auto; padding:0; border:2px solid var(--sf-line); border-radius:9px; background:#fff; cursor:pointer; overflow:hidden; }
    .sf-thumbnails button[aria-pressed="true"] { border-color:#111; }
    .sf-thumbnails img { width:clamp(48px, 7vw, 64px); height:auto; aspect-ratio:1; object-fit:contain; }
    .sf-product h1 { color:#191923; margin:0 0 12px; font-size:clamp(25px, 3vw, 36px); font-weight:850; letter-spacing:-.035em; line-height:1.2; }
    .sf-subtitle, .sf-sku { color:var(--muted); margin:0 0 12px; }
    .sf-sku { font-size:13px; }
    .sf-sku strong { color:#29292d; }
    .sf-price-line { display:flex; flex-wrap:wrap; gap:10px; align-items:center; padding-top:12px; border-top:1px solid var(--sf-line); }
    .sf-price-line strong { font-size:clamp(28px, 3vw, 36px); color:var(--sf-red); font-weight:850; line-height:1.25; }
    .sf-price-line s { color:#68686f; }
    #sfDiscount { color:#bd1425; background:#fff0f1; border-radius:999px; font-size:12px; font-weight:750; padding:2px 9px; }
    .sf-product .quote-status { min-height:0; margin:10px 0 15px; }
    .sf-product .quote-status.success { color:#237707; font-weight:700; }
    .sf-product .quote-status.success::before { content:""; display:inline-block; width:8px; height:8px; margin-right:7px; border-radius:50%; background:#3fa811; }
    .sf-product .option-grid { margin-top:0; }
    .sf-product .qty-box { border-radius:8px; }
    .sf-product .qty-box button { color:#333; min-height:46px; }
    .sf-product .qty-box input { background:#fff; min-height:46px; }
    .sf-actions { display:grid; gap:8px; margin-top:16px; }
    .sf-action { width:100%; min-height:50px; display:flex; justify-content:center; align-items:center; gap:8px; padding:10px; border-radius:8px; border:1px solid transparent; font-size:14px; font-weight:750; text-align:center; }
    .sf-action:hover:not(:disabled) { filter:brightness(.95); }
    .sf-outline { background:#fff; border-color:#dddde1; color:#191923; cursor:pointer; }
    .sf-outline:disabled { opacity:.55; cursor:not-allowed; }
    .sf-buy { background:#080808; color:#fff; }
    .sf-social { display:grid; gap:8px; grid-template-columns:repeat(2,minmax(0,1fr)); }
    .sf-whatsapp { color:#062a15; background:#25d366; }
    .sf-messenger { color:#fff; background:#006fd9; }
    .sf-phone { color:#191923; background:#f0f1f2; }
    .sf-cart-status { font-size:13px; margin:0; }
    .sf-cart-status:empty { display:none; }
    .sf-cart-status a { text-decoration:underline; font-weight:700; }
    .sf-video-section { max-width:720px; margin:64px auto 0; }
    .sf-video { border-radius:9px; background:#171717; }
    #sfPlayVideo { position:absolute; inset:0; display:grid; place-items:center; width:100%; border:0; padding:0; cursor:pointer; background:transparent; }
    #sfPlayVideo img { width:100%; height:100%; object-fit:contain; opacity:.72; }
    .sf-play { position:absolute; display:grid; place-items:center; width:56px; height:56px; border-radius:50%; color:#fff; background:#111c; padding-left:3px; }
    .sf-description { margin:56px auto; }
    .sf-description > h2 { margin:0 0 28px; border-bottom:1px solid var(--sf-line); font-size:15px; }
    .sf-description > h2 span { display:inline-block; padding:0 0 12px; border-bottom:2px solid #111; }
    .sf-copy { color:#424244; line-height:1.85; overflow-wrap:anywhere; }
    .sf-copy h2, .sf-copy h3, .sf-copy h4 { line-height:1.35; margin:1.3em 0 .35em; }
    .sf-copy p, .sf-copy ul, .sf-copy ol { margin:.45em 0 1em; }
    .sf-copy ul, .sf-copy ol { padding-inline-start:1.3em; }
    .sf-copy li + li { margin-top:.35em; }
    .sf-header ~ main #order-form, .sf-header ~ main #landing-offer { scroll-margin-top:155px; }
    .sf-header :focus-visible, .sf-hero :focus-visible, .sf-video :focus-visible { outline:2px solid #065cab; outline-offset:2px; }
    #sfPlayVideo:focus-visible { outline-offset:-4px; }
    .sf-header [hidden], .sf-hero [hidden] { display:none; }
    @media(max-width:900px) {
        .sf-hero-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:20px; }
    }
    @media(max-width:650px) {
        .sf-header .container, .sf-hero .container, .sf-description { width:calc(100% - 28px); }
        .sf-header-row { grid-template-columns:minmax(0, 1fr) auto; gap:8px 12px; min-height:0; padding:8px 0; }
        .sf-brand-home { display:none; }
        .sf-brand-top { display:inline-flex; align-items:center; min-height:44px; font-size:clamp(19px, 5.5vw, 24px); }
        .sf-header-order { display:inline-flex; }
        .sf-search { grid-row:2; grid-column:1/-1; }
        .sf-header-actions { gap:15px; }
        .sf-nav { padding:7px 12px; gap:clamp(9px,3.5vw,20px); flex-wrap:wrap; }
        .sf-header ~ main #order-form, .sf-header ~ main #landing-offer { scroll-margin-top:165px; }
        .sf-hero { padding-top:16px; }
        .sf-hero-grid { grid-template-columns:1fr; }
        .sf-stage { border-radius:12px; }
        .sf-video-section, .sf-description { margin-top:36px; }
        .sf-description { margin-bottom:36px; }
    }
    @media(prefers-reduced-motion:reduce) {
        html { scroll-behavior:auto; }
    }
</style>
