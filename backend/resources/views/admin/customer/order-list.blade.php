@extends('admin.master')

@include('admin.includes.action-css')

@push('style')
<style>
    .orders-card {
        overflow: hidden;
    }
    .orders-card .card-body { padding: 0; }
    .orders-heading {
        padding: 24px 26px 18px;
        color: #fff;
    }
    .orders-heading-icon {
        width: 48px;
        height: 48px;
        border-radius: 15px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(255,255,255,.14);
        font-size: 25px;
    }
    .orders-heading p { color: rgba(255,255,255,.7); }
    .orders-filters {
        padding: 20px 26px;
        border-bottom: 1px solid var(--mm-glass-border);
    }
    .orders-filters .form-label {
        color: #475569;
        font-size: 12px;
        font-weight: 800;
        letter-spacing: .05em;
        text-transform: uppercase;
        margin-bottom: 7px;
    }
    .orders-filters .form-control,
    .orders-filters .form-select,
    .orders-filters .btn { min-height: 42px; }
    .orders-content { padding: 20px 18px 22px; }
    .orders-bulk-actions { margin-bottom: 16px; }
    .orders-table-wrap {
        overflow-x: auto;
        border: 1px solid var(--mm-glass-border);
        border-radius: 16px;
    }
    .orders-table {
        min-width: 1320px;
        margin: 0;
    }
    .orders-table thead th {
        padding: 14px 12px;
        color: #334155;
        font-size: 12px;
        font-weight: 800;
        letter-spacing: .035em;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .orders-table tbody td {
        padding: 15px 12px;
        border-color: #edf1f6;
        color: #334155;
        font-size: 13px;
        line-height: 1.55;
        vertical-align: middle;
    }
    .orders-product-image {
        width: 54px;
        height: 54px;
        object-fit: contain;
        padding: 4px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #fff;
    }
    .order-code { color: #0f172a; font-size: 15px; font-weight: 800; }
    .customer-phone { color: #16a34a; font-weight: 700; }
    .order-date { white-space: nowrap; font-weight: 600; color: #64748b; }
    .fraud-check-btn,
    .order-edit-btn {
        border: 0;
        border-radius: 10px;
        padding: 8px 13px;
        font-weight: 800;
        white-space: nowrap;
    }
    .fraud-check-btn { box-shadow: 0 6px 14px rgba(245,158,11,.2); }
    .order-edit-btn { box-shadow: 0 6px 14px rgba(6,182,212,.18); }
    .orders-pagination { padding: 18px 6px 0; }
    .orders-table input[type="checkbox"] {
        width: 17px;
        height: 17px;
        accent-color: #2563eb;
    }
    .action-dropdown-link { border-color: #cbd5e1; border-radius: 10px; white-space: nowrap; }
    @media (max-width: 767px) {
        .orders-heading, .orders-filters { padding: 18px; }
        .orders-content { padding: 14px 10px 18px; }
        .orders-heading-icon { width: 42px; height: 42px; }
    }
</style>
@endpush

@section('content')
    <div class="page-wrapper">
        <div class="page-content">
            <div class="row">
                <div class="col orders-page-column">
                    <div class="card orders-card mb-0">
                        <div class="card-body">
                            <div class="orders-heading d-flex align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="orders-heading-icon"><i class="bx bx-cart-alt"></i></span>
                                    <div>
                                        <h4 class="mb-1 text-white">All Orders</h4>
                                        <p class="mb-0">Search, review and manage customer orders</p>
                                    </div>
                                </div>
                                <span class="badge bg-light text-primary rounded-pill px-3 py-2">
                                    {{ $all_orders->total() }} {{ \Illuminate\Support\Str::plural('Order', $all_orders->total()) }}
                                </span>
                            </div>

                            <div class="orders-filters orders-mobile-filters">
                                <div class="row g-3 align-items-end">
                                    <div class="col-lg-4">
                                        <form action="{{ url('/all-orders') }}" method="GET">
                                            @foreach (['user_id', 'from', 'to'] as $filter)
                                                @if (is_scalar(request($filter)) && request()->filled($filter))
                                                    <input type="hidden" name="{{ $filter }}" value="{{ request($filter) }}">
                                                @endif
                                            @endforeach
                                            <label class="form-label" for="orderSearch">Order Search</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0"><i class="bx bx-search"></i></span>
                                                <input type="text" id="orderSearch" name="search" class="form-control border-start-0"
                                                       value="{{ is_string(request('search')) ? request('search') : '' }}" placeholder="Name, phone, order ID, address, or product">
                                                <button type="submit" class="btn btn-primary">Search</button>
                                            </div>
                                        </form>
                                    </div>
                                    <div class="col-12 order-mobile-panel-heading">
                                        <button type="button" class="order-panel-toggle" data-order-panel-toggle data-start-open="{{ request()->filled('from') || request()->filled('to') || request()->filled('user_id') ? 'true' : 'false' }}" aria-controls="all-order-user-filter all-order-date-filter" aria-expanded="false" hidden>
                                            <i class="bx bx-filter-alt" aria-hidden="true"></i> Filters <i class="bx bx-chevron-down" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                    <div id="all-order-user-filter" class="col-lg-3">
                                        @if (session('name') == 'admin')
                                        <form action="{{ url('/all-orders')}}" method="get" class="user-form">
                                            @foreach (['search', 'from', 'to'] as $filter)
                                                @if (is_scalar(request($filter)) && request()->filled($filter))
                                                    <input type="hidden" name="{{ $filter }}" value="{{ request($filter) }}">
                                                @endif
                                            @endforeach
                                            <label class="form-label" for="orderUser">Assigned User</label>
                                            <div class="input-group">
                                                <select name="user_id" id="orderUser" class="form-select">
                                                    <option selected disabled>Select user</option>
                                                    @foreach ($users as $user)
                                                        <option value="{{ $user->id }}" {{ (string) request('user_id') === (string) $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="btn btn-dark">Filter</button>
                                            </div>
                                        </form>
                                        @endif
                                    </div>
                                    <div id="all-order-date-filter" class="col-lg-5">
                                        <form method="GET" action="{{ url('/all-orders') }}">
                                            @foreach (['search', 'user_id'] as $filter)
                                                @if (is_scalar(request($filter)) && request()->filled($filter))
                                                    <input type="hidden" name="{{ $filter }}" value="{{ request($filter) }}">
                                                @endif
                                            @endforeach
                                            <label class="form-label">Order Date Range</label>
                                            <div class="input-group orders-date-inputs">
                                                <span class="input-group-text bg-white">From</span>
                                                <input type="date" class="form-control" name="from" value="{{ request('from') }}" aria-label="From date">
                                                <span class="input-group-text bg-white">To</span>
                                                <input type="date" class="form-control" name="to" value="{{ request('to') }}" aria-label="To date">
                                                <button type="submit" class="btn btn-info gap-1" aria-label="Filter orders by date"><i class="bx bx-filter-alt" aria-hidden="true"></i><span class="order-date-filter-text d-none">Filter by date</span></button>
                                                <a href="{{ url('/all-orders') }}" class="btn btn-outline-danger d-flex align-items-center">Clear</a>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="orders-content">
                            <form action="{{ url('/order/update') }}" method="post">
                                @csrf
                                @if ($type == 'allOrders')
                                <button type="button" class="order-panel-toggle order-bulk-toggle" data-order-panel-toggle aria-controls="all-order-bulk-actions" aria-expanded="false" hidden>
                                    <i class="bx bx-list-check" aria-hidden="true"></i> Bulk actions <i class="bx bx-chevron-down" aria-hidden="true"></i>
                                </button>
                                <div id="all-order-bulk-actions" class="orders-bulk-actions">
                                    @include('admin.includes.action-button')
                                </div>
                                @endif
                                <p class="order-scroll-hint" id="all-order-scroll-hint"><i class="bx bx-move-horizontal" aria-hidden="true"></i> Swipe left to see more columns</p>
                                <div class="orders-table-wrap orders-mobile-wrap" role="region" aria-label="Scrollable all orders table" aria-describedby="all-order-scroll-hint" tabindex="0">
                                    <table class="table orders-table orders-mobile-table align-middle mb-0" role="table" aria-label="All orders">
                                        <thead class="table-light" role="rowgroup">
                                            <tr role="row">
                                                <th role="columnheader">Select</th>
                                                <th role="columnheader" class="order-table-desktop-meta">SL</th>
                                                <th role="columnheader" class="order-table-desktop-meta">DS Order?</th>
                                                <th role="columnheader">Image</th>
                                                <th role="columnheader">Order ID</th>
                                                <th role="columnheader">Customer</th>
                                                <th role="columnheader">Product</th>
                                                <th role="columnheader">Total</th>
                                                <th role="columnheader">Fraud Checker</th>
                                                <th role="columnheader">Status</th>
                                                <th role="columnheader">Date</th>
                                                <th role="columnheader">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody role="rowgroup">

                                                @forelse ($all_orders as $order)
                                                    <tr role="row">
                                                        <td role="cell" data-order-cell="select">
                                                            @if($order->order_status != null)
                                                                <label class="order-select-hit"><input type="checkbox" name="id[]" id="id{{ $order->id }}" value="{{ $order->id }}" aria-label="Select order {{ $order->orderId }}" /></label>
                                                            @endif
                                                        </td>
                                                        <td role="cell" data-order-cell="serial" data-label="#">{{ $loop->index+1 }}</td>
                                                        <td role="cell" data-order-cell="ds" data-label="Dropshipping">
                                                            @if ($order->is_dropshipping==true)
                                                                <span class="badge rounded-pill bg-success">Yes</span>
                                                            @else
                                                                <span class="badge rounded-pill bg-warning">No</span>
                                                            @endif
                                                        </td>
                                                        <td role="cell" data-order-cell="image">
                                                            @include('admin.customer.partials.order-thumbnail', ['order' => $order])
                                                        </td>

                                                        <td role="cell" data-order-cell="id">
                                                            <span class="order-brand-line"><span class="badge bg-info text-dark mb-1">{{ $siteName }}</span><br/></span>
                                                            <span class="order-code">{{ $order->orderId ?? 'No order id found' }}</span><br/>
                                                            <span class="badge rounded-pill bg-primary my-1">{{ $order->order_type }}</span><br/>
                                                            @if ($order->is_dropshipping)
                                                                <span class="badge rounded-pill bg-success mb-1">Dropshipping Order</span><br />
                                                            @endif
                                                            <small class="text-muted">{{ $order->created_at->diffForHumans() }}</small>
                                                        </td>
                                                        <td role="cell" data-order-cell="customer" data-label="Customer">
                                                            <strong class="text-dark">{{ $order->name?? 'No name found' }}</strong><br/>
                                                            <span class="customer-phone">{{ $order->phone?? 'No phone found' }}</span><br/>
                                                            <span class="text-muted">{{ \Illuminate\Support\Str::limit($order->address ?? 'No address found', 70) }}</span><br/>
                                                            <span class="badge rounded-pill mt-1 {{ $order->customer_type == 'Old Customer' ? 'bg-danger' : 'bg-success' }}">{{ $order->customer_type }}</span>
                                                        </td>
                                                        <td role="cell" data-order-cell="product" data-label="Product">
                                                            @forelse ($order->orderDetails as $details)
                                                                {{ $order->qty?? ' ' }}X {{ $details->product?->name }}<br/>
                                                                {{ 'Size: ' . $details->size?? '' }} | {{ 'Color: ' . $details->color?? '' }}
                                                            @empty
                                                                <span class="text-muted">No product details</span>
                                                            @endforelse
                                                        </td>
                                                        <td role="cell" data-order-cell="total" data-label="Total">
                                                            <b>Amount :</b> {{ $order->price }} Tk. <br/>
                                                            <b>Delivery :</b> {{ $order->area }} Tk.
                                                        </td>
                                                        <td role="cell" data-order-cell="fraud" data-label="Fraud Checker">
                                                            @include('admin.customer.partials.fraud-check-button', ['order' => $order])
                                                        </td>
                                                        <td role="cell" data-order-cell="status" data-label="Status">
                                                            @include('admin.customer.partials.order-status', ['order' => $order, 'guidedStatus' => true])
                                                        </td>
                                                        <td role="cell" data-order-cell="date" data-label="Date"><span class="order-date">{{ date('d-m-Y', strtotime($order->created_at)) }}</span></td>
                                                        <td role="cell" data-order-cell="edit">
                                                            @if ($order->is_dropshipping == true)
                                                            <a href="{{ url('/dropshipping-order/view/' . $order->id) }}" class="btn btn-sm btn-info order-edit-btn"><i class="bx bx-edit-alt"></i> Edit</a>
                                                            @else
                                                            <a href="{{ url('/order/view/' . $order->id) }}" class="btn btn-sm btn-info order-edit-btn"><i class="bx bx-edit-alt"></i> Edit</a>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr class="orders-empty" role="row"><td colspan="12" role="cell">No orders found.</td></tr>
                                                @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                <div class="orders-pagination">{{$all_orders->links()}}</div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('admin.customer.partials.fraud-check-dialog')
@endsection

@push('script')
<script src="{{ asset('backend/assets/js/admin-order-layout.js') }}?v=3" defer></script>
@include('admin.includes.action-button-js')
<script>
    function selects(){
        var selec=document.getElementsByName('id[]');
        console.log(selec);
        for(var i=0; i<selec.length; i++){
            if(selec[i].type == 'checkbox')
                selec[i].checked=true;
        }
    }
    function deSelect(){
        var selec=document.getElementsByName('id[]');
        for(var i=0; i<selec.length; i++){
            if(selec[i].type == 'checkbox')
                selec[i].checked=false;

        }
    }

</script>
@endpush
