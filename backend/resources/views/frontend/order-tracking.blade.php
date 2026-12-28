<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Track Your Order | {{ $siteName }}</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;color:#191715;font:1rem/1.6 system-ui,sans-serif}
        a{color:#9c3600;text-underline-offset:3px}
        :focus-visible{outline:3px solid #bd4907;outline-offset:3px}
        .wrap{width:min(100% - 32px,760px);margin-inline:auto}
        main{padding-block:clamp(20px,4vw,48px) 24px}
        .intro{margin-bottom:24px}
        .eyebrow{display:block;color:#a03900;font-size:.78rem;font-weight:800;letter-spacing:.16em}
        h1,h2,h3,p{margin:0}
        h1{font-size:clamp(1.8rem,5vw,2.75rem);line-height:1.28;margin:6px 0 8px;letter-spacing:-.02em}
        h2{font-size:1.25rem;line-height:1.4}
        h3{font-size:1rem}
        .muted{color:#605950}
        .card{background:white;border:1px solid #ebe3da;border-radius:20px;padding:clamp(16px,4vw,28px);box-shadow:0 8px 26px #35200808}
        .notice{background:#fff4e7;border:1px solid #f5d2ae;border-radius:12px;color:#703007;padding:12px 16px;margin-bottom:16px}
        label{display:block;font-weight:700;margin-bottom:6px}
        input{display:block;width:100%;min-height:48px;padding:10px 12px;border:1px solid #cfc6bd;border-radius:10px;background:white;color:inherit;font:inherit}
        .form-fields{display:grid;gap:18px}
        .pair{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
        .actions{display:flex;align-items:center;flex-wrap:wrap;gap:10px}
        .btn{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:9px 16px;border:1px solid #ddd1c7;border-radius:10px;background:white;color:#563c2a;font:inherit;font-weight:750;text-decoration:none;cursor:pointer}
        .btn:hover{background:#fbf3ec}
        .primary{background:#ac3900;color:white;border-color:#ac3900}
        .primary:hover{background:#8f2d00}
        .result-actions{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px}
        .order{margin-bottom:12px}
        .order-head{display:flex;justify-content:space-between;gap:12px;align-items:start;flex-wrap:wrap}
        .order-head h2{overflow-wrap:anywhere}
        .status{display:inline-block;padding:5px 11px;border-radius:999px;background:#f0f3f0;color:#274b36;font-size:.875rem;font-weight:750}
        .label{font-size:.875rem;color:#605950}
        .customer-details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:16px 0 0;padding-top:14px;border-top:1px solid #ebe3da}
        .customer-details dd{margin:2px 0 0;font-weight:650;overflow-wrap:anywhere}
        .courier{border-top:1px solid #ebe3da;margin-top:16px;padding-top:14px}
        .courier p{margin-top:4px}
        .events{list-style:none;padding:0 0 0 10px;margin:12px 0 8px}
        .events li{position:relative;border-left:2px solid #f1d6bf;padding:0 0 12px 13px;overflow-wrap:anywhere}
        .events li::before{content:'';position:absolute;left:-5px;top:.5em;width:8px;height:8px;border-radius:50%;background:#b34200}
        .events li:last-child{padding-bottom:0}
        .events small{display:block;color:#605950}
        .pagination{display:flex;gap:10px;margin-top:18px}
        .gap{margin-top:10px}
        @media(max-width:540px){.pair{grid-template-columns:1fr}.form-fields .primary{width:100%}.actions{gap:8px}}
    </style>
</head>
<body>
    <main class="wrap">
        <div class="intro">
            <span class="eyebrow">ORDER TRACKING</span>
            <h1>Track Your Order</h1>
            <p class="muted">Check your order status and see the latest courier updates.</p>
        </div>
        @if (session('tracking_notice'))
            <p class="notice" role="status">{{ session('tracking_notice') }}</p>
        @endif

        @if ($orders !== null)
            @php
                $descriptions = [
                    'pending' => 'Order received',
                    'pending payment' => 'Awaiting payment',
                    'hold' => 'Order on hold',
                    'complete' => 'Order processed',
                    'cancel' => 'Order cancelled',
                    'return' => 'Order returned',
                ];
            @endphp
            <div class="result-actions">
                <p class="muted">{{ $fromSms ? 'Order details' : 'Search results' }}</p>
                <div class="actions">
                    @if ($fromSms)
                        <a class="btn" href="{{ route('orders.track.form', [], false) }}">Refresh updates</a>
                    @elseif ($showDetails)
                        <a class="btn" href="{{ $orders->url($orders->currentPage()) }}">Refresh updates</a>
                    @else
                        <a class="btn" href="#tracking-search">Find full details</a>
                    @endif
                    <form method="post" action="{{ route('orders.track.reset', [], false) }}">
                        @csrf
                        <button type="submit" class="btn">New search</button>
                    </form>
                </div>
            </div>
            @if (! $showDetails && $orders->isNotEmpty())
                <p class="notice">Showing the status of the most recent matching orders. Customers can share the same name. For full details, enter the mobile number along with the order ID or full name.</p>
            @endif
            @forelse ($orders as $order)
                @php($courier = $showDetails ? ($couriers[$order->id] ?? null) : null)
                <article class="card order">
                    <div class="order-head">
                        <div>
                            <p class="label">Order / Invoice ID</p>
                            @if ($showDetails)
                                <h2>{{ $order->orderId }}</h2>
                            @else
                                <h2>{{ preg_match('/\A[A-Za-z0-9_-]{3,}[0-9]{2}\z/', (string) $order->orderId) ? '••••' . substr($order->orderId, -2) : 'Hidden for privacy' }}</h2>
                            @endif
                            @if ($showDetails && $order->created_at)
                                <p class="label">{{ $order->created_at->format('d M Y') }}</p>
                            @endif
                        </div>
                        <div>
                            <p class="label">{{ $siteName }} order status</p>
                            @php($status = strtolower(trim((string) $order->order_status)) ?: 'pending')
                            <span class="status">{{ \App\Support\OrderStatus::label($status) }}</span>
                            @if (isset($descriptions[$status]))
                                <p class="label">{{ $descriptions[$status] }}</p>
                            @endif
                        </div>
                    </div>
                    @if ($fromSms)
                        <dl class="customer-details">
                            <div><dt class="label">Customer name</dt><dd>{{ $order->name }}</dd></div>
                            <div><dt class="label">Mobile number</dt><dd>{{ $order->phone }}</dd></div>
                        </dl>
                    @endif
                    @if ($courier)
                        <section class="courier">
                            <h3>Steadfast Courier</h3>
                            <p class="label">Consignment ID: <strong>{{ $courier['id'] }}</strong></p>
                            @if ($courier['code'])
                                <p class="label">Tracking code: <strong>{{ $courier['code'] }}</strong></p>
                            @endif
                            @if ($courier['status'])
                                <p><strong>{{ $courier['status'] }}</strong></p>
                            @endif
                            @if ($courier['events'])
                                <ol class="events" aria-label="Steadfast tracking updates">
                                    @foreach ($courier['events'] as $event)
                                        <li>{{ $event['text'] }}@if ($event['at'])<small>{{ $event['at'] }}</small>@endif</li>
                                    @endforeach
                                </ol>
                            @elseif ($courier['status'])
                                <p class="muted">Detailed tracking history is not available yet.</p>
                            @else
                                <p class="muted">Courier updates are temporarily unavailable. Please try again later.</p>
                            @endif
                            <p class="gap"><a href="https://steadfast.com.bd/tracking" target="_blank" rel="noopener noreferrer">Track on the Steadfast website</a></p>
                        </section>
                    @endif
                </article>
            @empty
                <section class="card">
                    <h2>No matching orders found</h2>
                    <p class="muted gap">Check the details you entered when placing your order and try again.</p>
                </section>
            @endforelse
            @if ($showDetails && ! $fromSms && ($orders->previousPageUrl() || $orders->hasMorePages()))
                <nav class="pagination" aria-label="Order results pages">
                    @if ($orders->previousPageUrl())<a class="btn" href="{{ $orders->previousPageUrl() }}">Previous page</a>@endif
                    @if ($orders->hasMorePages())<a class="btn" href="{{ $orders->nextPageUrl() }}">Next page</a>@endif
                </nav>
            @endif
        @endif
        @if ($orders === null || ! $showDetails || $orders->isEmpty())
            <form method="post" action="{{ route('orders.track.search', [], false) }}" class="card form-fields{{ $orders !== null ? ' gap' : '' }}" id="tracking-search">
                @csrf
                <p class="muted" id="tracking-search-help">Search using the mobile number or full name on your order. For full details, enter the mobile number along with your order ID or full name.</p>
                <div>
                    <label for="tracking-phone">Mobile number</label>
                    <input id="tracking-phone" name="phone" type="tel" autocomplete="tel" maxlength="32" placeholder="01XXXXXXXXX" aria-describedby="tracking-search-help">
                </div>
                <div class="pair">
                    <div>
                        <label for="tracking-invoice">Order / Invoice ID</label>
                        <input id="tracking-invoice" name="invoice" value="{{ $prefillInvoice }}" type="text" maxlength="64" placeholder="e.g. MSM0000" autocomplete="off">
                    </div>
                    <div>
                        <label for="tracking-name">Full name</label>
                        <input id="tracking-name" name="name" type="text" maxlength="100" autocomplete="name" placeholder="Name used to place the order">
                    </div>
                </div>
                <div><button class="btn primary" type="submit">Find Order</button></div>
            </form>
        @endif
    </main>
</body>
</html>
