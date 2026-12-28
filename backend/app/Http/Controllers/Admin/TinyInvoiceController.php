<?php

namespace App\Http\Controllers\Admin;

use App\Support\SiteBrand;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class TinyInvoiceController extends Controller
{
    /**
     * Restrict the initial module to the main admin.
     */
    private function authorizeAdmin(): void
    {
        abort_unless(session('name') === 'admin', 403);
    }

    /**
     * Base query for non-deleted orders.
     */
    private function orderQuery()
    {
        return Order::query()
            ->where(function ($query) {
                $query->where('is_deleted', 0)
                    ->orWhereNull('is_deleted');
            });
    }

    /**
     * Orders with an existing Steadfast consignment.
     */
    private function steadfastQuery($query)
    {
        return $query
            ->where('courier_name', 'Steadfast')
            ->whereNotNull('consignmentId')
            ->where('consignmentId', '!=', '')
            ->where('consignmentId', '!=', '0');
    }

    /**
     * Tiny Invoice dashboard.
     */
    public function index(Request $request)
    {
        $this->authorizeAdmin();

        $request->validate([
            'search' => 'nullable|string|max:150',
            'status' => 'nullable|string|max:100',
            'courier' => 'nullable|string|max:100',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
            'consignment' => 'nullable|in:sent,pending',
        ]);

        $baseQuery = $this->orderQuery();

        $totalOrders = (clone $baseQuery)->count();

        $steadfastOrders = $this->steadfastQuery(
            clone $baseQuery
        )->count();

        $pendingOrders = (clone $baseQuery)
            ->where(function ($query) {
                $query->whereNull('consignmentId')
                    ->orWhere('consignmentId', '')
                    ->orWhere('consignmentId', '0');
            })
            ->count();

        $query = (clone $baseQuery)
            ->with(['orderDetails.product']);

        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('orderId', 'like', '%' . $search . '%')
                    ->orWhere('name', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%')
                    ->orWhere('consignmentId', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('status')) {
            $query->where(
                'order_status',
                $request->input('status')
            );
        }

        if ($request->filled('courier')) {
            $query->where(
                'courier_name',
                $request->input('courier')
            );
        }

        if ($request->filled('from')) {
            $query->whereDate(
                'created_at',
                '>=',
                $request->input('from')
            );
        }

        if ($request->filled('to')) {
            $query->whereDate(
                'created_at',
                '<=',
                $request->input('to')
            );
        }

        if ($request->input('consignment') === 'sent') {
            $this->steadfastQuery($query);
        }

        if ($request->input('consignment') === 'pending') {
            $query->where(function ($q) {
                $q->whereNull('consignmentId')
                    ->orWhere('consignmentId', '')
                    ->orWhere('consignmentId', '0');
            });
        }

        $orders = $query
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $statuses = (clone $baseQuery)
            ->whereNotNull('order_status')
            ->where('order_status', '!=', '')
            ->distinct()
            ->orderBy('order_status')
            ->pluck('order_status');

        $couriers = (clone $baseQuery)
            ->whereNotNull('courier_name')
            ->where('courier_name', '!=', '')
            ->distinct()
            ->orderBy('courier_name')
            ->pluck('courier_name');

        return response()->view(
            'admin.tiny-invoice.index',
            compact(
                'orders',
                'totalOrders',
                'steadfastOrders',
                'pendingOrders',
                'statuses',
                'couriers'
            )
        )->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
    }

    /**
     * Single invoice preview.
     */
    public function preview($id)
    {
        $this->authorizeAdmin();

        $order = $this->orderQuery()
            ->with(['orderDetails.product'])
            ->findOrFail($id);

        $invoices = collect([
            $this->prepareInvoice($order)
        ]);

        return response()->view(
            'admin.tiny-invoice.preview',
            compact('invoices')
        )->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
    }

    /**
     * Bulk invoice preview.
     *
     * This method does not update order status.
     */
    public function bulkPreview(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:50',
            'ids.*' => 'required|integer|min:1|distinct',
        ]);

        $ids = $validated['ids'];

        $orders = $this->orderQuery()
            ->with(['orderDetails.product'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        abort_if(
            $orders->count() !== count($ids),
            404,
            'One or more selected orders are unavailable.'
        );

        $invoices = collect($ids)->map(function ($id) use ($orders) {
            return $this->prepareInvoice($orders->get($id));
        });

        return response()->view(
            'admin.tiny-invoice.preview',
            compact('invoices')
        )->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
    }

    /**
     * Prepare invoice data without modifying the database.
     */
    private function prepareInvoice(Order $order): array
    {
        $items = $order->orderDetails->map(function ($detail) {

            $quantity = (int) $detail->qty;
            $unitPrice = (float) $detail->price;

            return [
                'name' => optional($detail->product)->name
                    ?? 'Product not found',

                'quantity' => $quantity,

                'unit_price' => $unitPrice,

                'total' => $quantity * $unitPrice,

                'size' => $detail->size ?: null,

                'color' => $detail->color ?: null,
            ];
        })->values();

        $subtotal = $items->sum('total');

        $isSteadfast = strcasecmp(
            trim((string) $order->courier_name),
            'Steadfast'
        ) === 0;

        $consignmentId = trim(
            (string) $order->consignmentId
        );

        $hasConsignment = $consignmentId !== ''
            && $consignmentId !== '0';

        /*
         * Match the COD calculation used by the existing
         * Steadfast submission function.
         *
         * This is based on the current order price.
         * It is not a live courier-confirmed COD amount.
         */
        $codAmount = $isSteadfast
            ? (int) $order->price
            : null;

        return [
            'id' => $order->id,

            'order_id' => $order->orderId,

            'company_name' => SiteBrand::name(),

            'website' => parse_url(SiteBrand::url(), PHP_URL_HOST) ?: SiteBrand::url(),

            'customer_name' => $order->name,

            'customer_phone' => $order->phone,

            'customer_address' => $order->address,

            'order_date' => $order->created_at
                ? $order->created_at->format('d M Y, h:i A')
                : null,

            'order_status' => $order->order_status,

            'payment_type' => $order->payment_type,

            'items' => $items,

            'subtotal' => $subtotal,

            'discount' => (float) ($order->discount ?? 0),

            'delivery_charge' => (float) ($order->area ?? 0),

            'advance' => (float) ($order->advance ?? 0),

            'total' => (float) $order->price,

            'cod_amount' => $codAmount,

            'courier_name' => $order->courier_name
                ?: 'Not Assigned',

            'consignment_id' => $hasConsignment
                ? $consignmentId
                : null,

            'tracking_code' => null,

            'is_steadfast' => $isSteadfast,

            'is_sent_to_steadfast' => $isSteadfast
                && $hasConsignment,

            'footer' => 'Thank you for shopping with '.SiteBrand::name().'!',
        ];
    }
}
