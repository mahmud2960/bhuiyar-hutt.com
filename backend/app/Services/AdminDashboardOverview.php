<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class AdminDashboardOverview
{
    public const PERIODS = [7, 30, 90];

    private const SALE_STATUSES = ['delivered', 'paid'];

    private const STATUSES = [
        ['label' => 'Delivered', 'tone' => 'green', 'color' => '#20b88c', 'keys' => ['delivered']],
        ['label' => 'Pending', 'tone' => 'amber', 'color' => '#f6bb3e', 'keys' => ['pending', 'pending payment']],
        ['label' => 'Processing', 'tone' => 'blue', 'color' => '#59a5fa', 'keys' => ['complete', 'schedule delivery', 'customer confirm', 'pending invoice', 'paid']],
        ['label' => 'Cancelled', 'tone' => 'pink', 'color' => '#f16da0', 'keys' => ['cancel']],
        ['label' => 'Returned', 'tone' => 'purple', 'color' => '#9568ef', 'keys' => ['return', 'request return']],
        ['label' => 'Other', 'tone' => 'slate', 'color' => '#a3acc4', 'keys' => []],
    ];

    public function build(int $days): array
    {
        $days = in_array($days, self::PERIODS, true) ? $days : 30;
        $today = now()->toImmutable()->startOfDay();
        $start = $today->subDays($days - 1);
        $active = Order::query()->where('is_deleted', false);
        $period = (clone $active)->where('created_at', '>=', $start)->where('created_at', '<', $today->addDay());

        $summary = (clone $period)->selectRaw("COUNT(*) AS orders, COUNT(DISTINCT NULLIF(TRIM(phone), '')) AS customers")->first();
        $count = (int) $summary->orders;
        $statusCounts = (clone $period)->selectRaw('order_status, COUNT(*) AS total')
            ->groupBy('order_status')->pluck('total', 'order_status');
        $statuses = collect(self::STATUSES)->map(function ($status) use ($statusCounts) {
            $status['count'] = $statusCounts->only($status['keys'])->sum();

            return $status;
        });
        $otherCount = $count - $statuses->sum('count');
        $statuses = $statuses->map(fn ($status) => $status['tone'] === 'slate'
            ? array_replace($status, ['count' => $otherCount])
            : $status);

        $sales = (clone $period)->whereIn('order_status', self::SALE_STATUSES);
        $daily = (clone $sales)->selectRaw('DATE(created_at) AS day, SUM(price) AS amount')
            ->groupByRaw('DATE(created_at)')->pluck('amount', 'day');
        $series = collect(range(0, $days - 1))->map(function ($offset) use ($start, $daily) {
            $date = $start->addDays($offset);

            return ['label' => $date->format('d M'), 'amount' => (float) ($daily[$date->toDateString()] ?? 0)];
        });

        $topProducts = DB::table('order_details')
            ->joinSub((clone $sales)->select('id'), 'sales_orders', 'sales_orders.id', '=', 'order_details.order_id')
            ->join('products', 'products.id', '=', 'order_details.product_id')
            ->select('products.id', 'products.name', 'products.image')
            ->selectRaw('SUM(order_details.qty) AS units')
            ->groupBy('products.id', 'products.name', 'products.image')
            ->orderByDesc('units')->orderBy('products.id')->limit(4)->get();

        return [
            'days' => $days,
            'orders' => $count,
            'pendingOrders' => (clone $active)->where('order_status', 'pending')->count(),
            'customers' => (int) $summary->customers,
            'products' => Product::count(),
            // Online checkout stores the full COD total, including any delivery charge, in price.
            'totalCodAmount' => (float) (clone $active)
                ->whereIn('order_type', ['Website', 'landing_page'])
                ->where('payment_type', 'cod')
                ->sum('price'),
            'revenue' => (float) $series->sum('amount'),
            'deliveryRate' => $count ? $statuses->first()['count'] / $count * 100 : 0,
            'series' => $series,
            'statuses' => $statuses->filter(fn ($status) => $status['count'] || $status['tone'] !== 'slate'),
            'recent' => (clone $active)->latest()->orderByDesc('id')->limit(5)
                ->get(['id', 'orderId', 'name', 'price', 'payment_type', 'order_status', 'created_at']),
            'topProducts' => $topProducts,
        ];
    }
}
