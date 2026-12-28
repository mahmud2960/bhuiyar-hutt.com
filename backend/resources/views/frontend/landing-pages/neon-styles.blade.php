<style>
    .neon-landing {
        --accent:#56ceff;
        --border:#28313f;
        --neon-cta:linear-gradient(112deg,#2056dd,#107dbe);
        --neon-text:linear-gradient(100deg,#ad84ff,#6d9bff 55%,#51ddff);
        color-scheme:dark;
        background:
            radial-gradient(ellipse at 95% 0%,#18356865,transparent 40rem),
            radial-gradient(ellipse at 14% 44%,#14346a30,transparent 38rem),
            linear-gradient(#7d9bbe09 1px,transparent 1px),
            linear-gradient(90deg,#7d9bbe09 1px,transparent 1px),
            var(--bg);
        background-size:auto,auto,56px 56px,56px 56px,auto;
    }
    .neon-landing .container { width:min(1136px,calc(100% - 48px)); }
    .neon-landing .header { background:none; border:0; padding:15px 0 8px; pointer-events:none; }
    .neon-landing .header-inner {
        min-height:60px; padding:7px 10px 7px 24px;
        background:#10141eee; backdrop-filter:blur(14px); border:1px solid var(--border);
        border-radius:999px; pointer-events:auto;
    }
    .neon-landing .logo { color:#f3f6ff; letter-spacing:.12em; font-weight:900; }
    .neon-landing .logo span { color:#56ceff; }
    .neon-landing .btn {
        border:1px solid #80b7ff55; color:#fff; background:var(--neon-cta);
        border-radius:999px; box-shadow:0 12px 34px #1c64ed38;
    }
    .neon-landing .header .btn { padding:8px 22px; box-shadow:none; }
    .neon-hero { padding:clamp(34px,5vw,74px) 0 clamp(44px,7vw,96px); }
    .neon-hero-grid {
        display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.04fr);
        grid-template-areas:"intro media" "actions media" "notes media";
        align-content:start; grid-template-rows:auto auto 1fr; gap:18px clamp(24px,5vw,64px);
    }
    .neon-details .hero-grid { align-items:center; gap:clamp(24px,6vw,76px); }
    .neon-copy { grid-area:intro; min-width:0; overflow-wrap:anywhere; }
    .neon-hero-actions { grid-area:actions; display:flex; align-items:center; flex-wrap:wrap; gap:12px; min-width:0; }
    .neon-hero-media { grid-area:media; align-self:start; }
    .neon-hero-notes { grid-area:notes; align-self:start; min-width:0; overflow-wrap:anywhere; }
    .neon-pill {
        display:inline-flex; align-items:center; gap:9px; padding:6px 15px;
        border:1px solid #2b9bc978; border-radius:999px; color:#6bd6ff; background:#0b2332;
        font-size:13px; font-weight:700;
    }
    .neon-pill span { width:8px; height:8px; border-radius:50%; background:#50ccff; box-shadow:0 0 0 4px #50ccff35; }
    .neon-copy h1 { margin:14px 0 0; font-size:clamp(34px,4.5vw,60px); line-height:1.18; text-wrap:balance; }
    .neon-price strong, .neon-details h2 span, .neon-landing .section-head h2 span {
        color:#67beff; background:var(--neon-text); background-clip:text; -webkit-background-clip:text; -webkit-text-fill-color:transparent;
    }
    .neon-lead { margin:0 0 8px; font-size:clamp(16px,1.7vw,20px); font-weight:700; line-height:1.55; }
    .neon-intro { margin:0; font-size:clamp(14px,1.4vw,17px); white-space:pre-line; }
    .neon-intro, .neon-detail-copy { color:var(--muted); line-height:1.8; }
    .neon-price {
        display:flex; flex-direction:column; align-items:flex-start; gap:3px;
        padding:8px 14px; border:1px solid var(--border); border-radius:14px; background:#ffffff07;
    }
    .neon-price strong { font-size:clamp(23px,3vw,35px); line-height:1.12; }
    .neon-price > span { color:var(--muted); font-size:12px; }
    .neon-hero .neon-cta { display:inline-flex; justify-content:center; min-height:48px; padding:10px 19px; gap:8px; }
    .neon-chips { display:flex; flex-wrap:wrap; gap:8px; margin:14px 0 0; padding:0; list-style:none; }
    .neon-chips li { padding:4px 12px; border:1px solid var(--border); border-radius:999px; color:var(--muted); background:#ffffff07; font-size:13px; }
    .neon-media { min-width:0; overflow:hidden; background:#111827; border:1px solid #75c3ff45; border-radius:clamp(18px,3vw,36px); box-shadow:0 18px 70px #0009,0 0 25px #3a82f627; }
    .neon-media img { width:100%; aspect-ratio:1; object-fit:contain; }
    .neon-media .video { border-radius:0; }
    .neon-hero-media .video { aspect-ratio:16/10; }
    .neon-video-cover { position:absolute; inset:0; display:grid; place-items:center; background:radial-gradient(ellipse at center,#183952,#0d1521 75%); }
    .neon-video-cover::after { content:""; position:absolute; inset:0; background:linear-gradient(transparent 45%,#08122155); }
    .neon-video-cover:focus-visible { outline-offset:-5px; }
    .neon-video-cover img { position:absolute; inset:0; width:100%; height:100%; aspect-ratio:auto; object-fit:contain; }
    .neon-video-label { z-index:1; display:inline-flex; align-items:center; gap:7px; min-height:48px; padding:10px 17px; border:1px solid #9de0ff; border-radius:999px; background:#101e33f2; color:#fff; box-shadow:0 7px 24px #0008; font-size:14px; font-weight:750; }
    .neon-video-cover:hover .neon-video-label { background:#193b61; }
    .neon-placeholder { display:grid; place-items:center; min-height:220px; color:var(--muted); }
    .neon-landing .section { padding-top:clamp(42px,7vw,90px); padding-bottom:clamp(52px,8vw,108px); border-color:#ffffff08; }
    .neon-landing .eyebrow { color:#56ceff; }
    .neon-landing .section-head { margin-bottom:clamp(25px,5vw,53px); }
    .neon-landing .section-head h2, .neon-details h2 { font-size:clamp(30px,4vw,47px); line-height:1.2; }
    .neon-landing .feature-grid { grid-template-columns:repeat(4,minmax(0,1fr)); gap:18px; }
    .neon-landing .feature { padding:24px; background:linear-gradient(145deg,#1c2430bd,#1016208c); }
    .neon-landing .feature:hover { border-color:#48c4ff98; box-shadow:0 12px 40px #0e5de92a; }
    .neon-feature-icon { display:grid; place-items:center; width:48px; height:48px; margin-bottom:15px; border:1px solid #3889ce85; border-radius:15px; background:#173455; color:#70d7ff; font-size:23px; }
    .neon-details h2 { margin:12px 0 18px; }
    .neon-detail-copy { overflow-wrap:anywhere; }
    .neon-specs dl { max-width:760px; margin:0 auto; padding:12px clamp(14px,3vw,30px); }
    .neon-specs dl > div { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.7fr); gap:12px; padding:16px 8px; border-bottom:1px solid var(--border); overflow-wrap:anywhere; }
    .neon-specs dl > div:last-child { border:0; }
    .neon-specs dt { color:var(--muted); }
    .neon-specs dd { margin:0; text-align:end; font-weight:700; }
    .neon-landing .order-section { scroll-margin-top:95px; padding-bottom:115px; }
    .neon-landing .checkout-grid { max-width:645px; margin:auto; grid-template-columns:minmax(0,1fr); }
    .neon-landing .checkout-card { padding:clamp(18px,4vw,36px); border:1px solid #54c4ff66; box-shadow:0 20px 68px #0007; }
    .neon-order-options .option-grid { margin:0 0 12px; }
    .neon-order-options .option-grid:empty { display:none; }
    .neon-order-options .quote-status { margin-bottom:0; }
    .neon-payment { display:flex; gap:12px; align-items:center; margin-top:18px; padding:13px 16px; background:#102333; border:1px solid #50c8ff; border-radius:15px; }
    .neon-payment > span { color:#54ceff; font-size:22px; }
    .neon-payment small { display:block; color:var(--muted); }
    .neon-landing .summary-card { position:static; padding:8px 0 0; margin-top:13px; border:0; box-shadow:none; background:none; }
    .neon-landing .summary-card h3 { font-size:16px; margin-bottom:0; }
    .neon-landing .summary-row[hidden] { display:none; }
    .neon-landing .summary-row { gap:8px; padding:8px 0; }
    .neon-landing .summary-row.total span { color:var(--text); }
    .neon-landing .error { color:#ff9292; }
    .neon-landing .success { color:#72d89d; }
    .neon-landing :focus-visible { outline:2px solid #61d6ff; outline-offset:3px; }
    @media(max-width:960px) {
        .neon-landing .feature-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
    }
    @media(max-width:700px) {
        .neon-hero-grid { grid-template-columns:minmax(0,1fr); grid-template-areas:"intro" "actions" "media" "notes"; grid-template-rows:auto; gap:15px; }
        .neon-hero { padding:18px 0 42px; }
        .neon-copy h1 { font-size:clamp(27px,7vw,40px); line-height:1.25; }
        .neon-hero-actions { display:grid; grid-template-columns:minmax(0,auto) minmax(0,1fr); gap:8px; }
        .neon-hero .neon-cta { padding-inline:11px; white-space:normal; font-size:14px; }
        .neon-hero-media > img { aspect-ratio:4/3; }
    }
    @media(max-width:650px) {
        .neon-landing .container { width:calc(100% - 28px); }
        .neon-landing .header { padding-top:8px; }
        .neon-landing .header-inner { min-height:54px; padding-inline-start:16px; }
        .neon-landing .header .btn { padding-inline:13px; min-height:44px; }
        .neon-landing .feature { padding:14px; }
    }
    @media(max-width:350px) { .neon-hero-actions { grid-template-columns:1fr; } }
    @media(max-width:370px) { .neon-landing .feature-grid { grid-template-columns:1fr; } }
</style>
