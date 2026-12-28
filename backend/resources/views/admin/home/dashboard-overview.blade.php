@php
    $money = fn ($amount) => '৳ ' . number_format($amount, $amount == floor($amount) ? 0 : 2);
    $metrics = [
        ['Total Orders', number_format($overview['orders']), 'bx-cart', 'purple', 'Orders placed', url('/all-orders')],
        ['Total Sales', $money($overview['totalCodAmount']), 'bx-wallet', 'blue', 'All-time COD · All statuses', url('/all-orders')],
        ['Total Products', number_format($overview['products']), 'bx-package', 'green', 'Across the catalogue', route('products.index')],
        ['Total Customers', number_format($overview['customers']), 'bx-group', 'amber', 'Unique order phone numbers', '#recent-orders'],
        ['Delivery Rate', number_format($overview['deliveryRate'], 1) . '%', 'bx-trending-up', 'pink', 'Orders marked delivered', '#order-status-overview'],
    ];
    $quickActions = [
        ['Add Product', 'bx-package', 'purple', route('admin.products.create')],
        ['Create Category', 'bx-category', 'blue', route('categories.create')],
        ['Manage Orders', 'bx-cart', 'green', url('/all-orders')],
        ['Update Stock', 'bx-box', 'amber', route('products.stock')],
        ['Create Offer', 'bx-purchase-tag', 'pink', url('/offer/products/create')],
        ['Manual Order', 'bx-edit', 'blue', url('/order/add-manually')],
    ];
    $badgeTones = [
        'delivered' => 'green', 'pending' => 'amber', 'pending payment' => 'amber',
        'cancel' => 'pink', 'return' => 'purple', 'hold' => 'amber',
        'complete' => 'blue', 'paid' => 'blue',
    ];
    $series = $overview['series'];
    $maximum = max(1, $series->max('amount'));
    $step = pow(10, floor(log10($maximum)));
    $axisMax = ceil($maximum / $step) * $step;
    $points = $series->map(fn ($point, $i) => sprintf('%.2F,%.2F', 5 + $i * 590 / ($series->count() - 1), 144 - $point['amount'] * 134 / $axisMax));
    $stops = [];
    $position = 0;
    foreach ($overview['statuses'] as $status) {
        if ($status['count'] > 0) {
            $end = $position + 100 * $status['count'] / $overview['orders'];
            $stops[] = sprintf('%s %.5F%% %.5F%%', $status['color'], $position, $end);
            $position = $end;
        }
    }
    $donut = $stops ? 'conic-gradient(' . implode(', ', $stops) . ')' : '#e8e4f6';
@endphp

<section class="mm-overview" aria-labelledby="dashboard-heading">
    <header class="mm-overview-heading">
        <div>
            <p class="mm-overview-kicker">{{ $siteName }} Dashboard</p>
            <h1 id="dashboard-heading">Welcome back, Admin <span aria-hidden="true">👋</span></h1>
            <p>Here’s what’s happening with your {{ $siteName }} store.</p>
        </div>
        <div class="mm-overview-tools">
            <a class="mm-overview-pending mm-tone-amber" href="{{ url('/order/pending') }}">
                <i class="bx bx-time-five" aria-hidden="true"></i>
                Pending Orders <strong>{{ number_format($overview['pendingOrders']) }}</strong>
            </a>
            <form class="mm-overview-search" method="GET" action="{{ route('admin.dashboard') }}#manage-orders" role="search">
                <i class="bx bx-search" aria-hidden="true"></i>
                <input name="search" type="search" aria-label="Search orders by order ID or phone" placeholder="Search order ID or phone…" value="{{ request('search') }}">
                <input type="hidden" name="chart_days" value="{{ $overview['days'] }}">
                <button type="submit">Search</button>
            </form>
        </div>
    </header>

    <div class="mm-overview-metrics" aria-label="Store metrics">
        @foreach ($metrics as [$label, $value, $icon, $tone, $caption, $link])
            <a class="mm-overview-metric mm-tone-{{ $tone }}" href="{{ $link }}">
                <span class="mm-overview-icon"><i class="bx {{ $icon }}" aria-hidden="true"></i></span>
                <span class="mm-metric-copy"><span>{{ $label }}</span><strong>{{ $value }}</strong></span>
                <small>{{ $caption }}</small>
            </a>
        @endforeach
    </div>

    <div class="mm-overview-grid">
        <section class="mm-overview-panel mm-sales-panel" id="sales-overview" aria-labelledby="sales-heading">
            <div class="mm-panel-heading">
                <span class="mm-overview-icon mm-tone-purple"><i class="bx bx-line-chart" aria-hidden="true"></i></span>
                <div><h2 id="sales-heading">Sales Overview</h2><p>Delivered or paid orders by order date, including delivery charges</p></div>
                <details class="mm-overview-period">
                    <summary>Last {{ $overview['days'] }} days</summary>
                    <div>
                        @foreach (\App\Services\AdminDashboardOverview::PERIODS as $days)
                            <a href="{{ request()->fullUrlWithQuery(['chart_days' => $days]) }}" @if ($days === $overview['days']) aria-current="true" @endif>Last {{ $days }} days</a>
                        @endforeach
                    </div>
                </details>
            </div>

            <div class="mm-sales-chart">
                <div class="mm-sales-axis" aria-hidden="true">
                    @for ($tick = 4; $tick >= 0; $tick--)
                        <span>{{ $money($axisMax * $tick / 4) }}</span>
                    @endfor
                </div>
                <svg viewBox="0 0 600 150" preserveAspectRatio="none" role="img" aria-label="Daily sales chart. Total for this period: {{ $money($overview['revenue']) }}.">
                    <defs>
                        <linearGradient id="mm-sales-fill" x2="0" y2="1">
                            <stop stop-color="#9961f8" stop-opacity=".42" />
                            <stop offset="1" stop-color="#a98aff" stop-opacity=".04" />
                        </linearGradient>
                    </defs>
                    @foreach ([10, 43.5, 77, 110.5, 144] as $line)
                        <line x1="0" x2="600" y1="{{ $line }}" y2="{{ $line }}" stroke="#e5dcf7" />
                    @endforeach
                    <polygon points="5,144 {{ $points->implode(' ') }} 595,144" fill="url(#mm-sales-fill)" />
                    <polyline points="{{ $points->implode(' ') }}" fill="none" stroke="#8542e7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                    @foreach ($points as $i => $point)
                        @php([$x, $y] = explode(',', $point))
                        <circle cx="{{ $x }}" cy="{{ $y }}" r="7" fill="transparent" class="mm-sales-hit"><title>{{ $series[$i]['label'] }}: {{ $money($series[$i]['amount']) }}</title></circle>
                    @endforeach
                </svg>
                <div class="mm-sales-dates" aria-hidden="true">
                    @foreach (array_unique([0, (int) floor($series->count() / 4), (int) floor($series->count() / 2), (int) floor($series->count() * .75), $series->count() - 1]) as $i)
                        <span>{{ $series[$i]['label'] }}</span>
                    @endforeach
                </div>
            </div>
            @if (!$overview['revenue'])
                <p class="mm-panel-note">No delivered or paid sales in this period.</p>
            @endif
        </section>

        <section class="mm-overview-panel" id="order-status-overview" aria-labelledby="status-heading">
            <div class="mm-panel-heading">
                <span class="mm-overview-icon mm-tone-purple"><i class="bx bx-doughnut-chart" aria-hidden="true"></i></span>
                <div><h2 id="status-heading">Orders by Status</h2><p>Last {{ $overview['days'] }} days</p></div>
            </div>
            <div class="mm-status-layout">
                <div class="mm-status-ring" style="--mm-status-fill: {{ $donut }};">
                    <div><strong>{{ number_format($overview['orders']) }}</strong><small>Total Orders</small></div>
                </div>
                <ul class="mm-status-list">
                    @foreach ($overview['statuses'] as $status)
                        <li><span class="mm-status-dot" style="--mm-status-color: {{ $status['color'] }};"></span><span>{{ $status['label'] }}</span><strong>{{ number_format($status['count']) }}</strong></li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="mm-overview-panel" id="recent-orders" aria-labelledby="recent-heading">
            <div class="mm-panel-heading">
                <span class="mm-overview-icon mm-tone-purple"><i class="bx bx-cart" aria-hidden="true"></i></span>
                <div><h2 id="recent-heading">Recent Orders</h2></div>
                <a class="mm-panel-link" href="{{ url('/all-orders') }}">View all <i class="bx bx-right-arrow-alt" aria-hidden="true"></i></a>
            </div>
            <div class="mm-recent-scroll" tabindex="0" role="region" aria-label="Recent orders table">
                <table class="mm-recent-table">
                    <thead><tr><th scope="col">Order ID</th><th scope="col">Customer</th><th scope="col">Amount</th><th scope="col">Payment</th><th scope="col">Status</th><th scope="col">Date</th></tr></thead>
                    <tbody>
                        @forelse ($overview['recent'] as $order)
                            @php($tone = $badgeTones[$order->order_status] ?? 'slate')
                            @php($label = \App\Support\OrderStatus::label($order->order_status))
                            <tr>
                                <th scope="row"><a href="{{ route('customer.products.order.view', $order->id) }}">{{ $order->orderId }}</a></th>
                                <td>{{ $order->name }}</td><td>{{ $money($order->price ?? 0) }}</td>
                                <td>{{ strtolower($order->payment_type ?? '') === 'cod' ? 'Cash on Delivery' : ($order->payment_type ?: '—') }}</td>
                                <td><span class="mm-order-chip mm-tone-{{ $tone }}">{{ $label }}</span></td>
                                <td>{{ $order->created_at?->format('d M') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="mm-panel-note">No orders yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="mm-overview-panel" aria-labelledby="top-products-heading">
            <div class="mm-panel-heading">
                <span class="mm-overview-icon mm-tone-purple"><i class="bx bx-trophy" aria-hidden="true"></i></span>
                <div><h2 id="top-products-heading">Top Selling Products</h2><p>Units sold in the last {{ $overview['days'] }} days</p></div>
            </div>
            <ol class="mm-top-products">
                @forelse ($overview['topProducts'] as $product)
                    <li>
                        <span class="mm-product-thumb">
                            @if ($product->image)
                                <img src="{{ url('/product/images/' . ltrim($product->image, '/')) }}" alt="" loading="lazy" width="40" height="40">
                            @else
                                <i class="bx bx-package" aria-hidden="true"></i>
                            @endif
                        </span>
                        <span class="mm-product-name">{{ $product->name }}</span>
                        <strong>{{ number_format($product->units) }} sold</strong>
                    </li>
                @empty
                    <li class="mm-panel-note">No products sold in this period.</li>
                @endforelse
            </ol>
        </section>
    </div>

    <section class="mm-overview-panel" aria-labelledby="quick-actions-heading">
        <div class="mm-panel-heading">
            <span class="mm-overview-icon mm-tone-purple"><i class="bx bx-bolt-circle" aria-hidden="true"></i></span>
            <div><h2 id="quick-actions-heading">Quick Actions</h2></div>
        </div>
        <div class="mm-quick-actions">
            @foreach ($quickActions as [$label, $icon, $tone, $url])
                <a class="mm-tone-{{ $tone }}" href="{{ $url }}"><i class="bx {{ $icon }}" aria-hidden="true"></i> {{ $label }}</a>
            @endforeach
        </div>
    </section>
</section>
