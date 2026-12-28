@extends('admin.master')

@include('admin.includes.action-css')

@push('style')
    @if (session('name') === 'admin')
        <link rel="stylesheet" href="{{ asset('backend/assets/css/admin-dashboard.css') }}?v=3">
    @endif
@endpush

@section('content')
<style>
    :root{
        --mm-primary:#6c5ce7;
        --mm-dark:#111827;
        --mm-muted:#6b7280;
        --mm-soft:#f4f7fb;
    }
    .mm-title-card{color:#fff; position:relative; overflow:hidden;}
    .mm-title-card:before,.mm-title-card:after{content:"";position:absolute;border-radius:50%;background:rgba(255,255,255,.08);pointer-events:none;}
    .mm-title-card:before{width:190px;height:190px;right:13%;top:-125px;}
    .mm-title-card:after{width:130px;height:130px;right:-35px;bottom:-75px;}
    .mm-title-card .card-body{position:relative;z-index:1;}
    .mm-title-card h3,.mm-title-card h5,.mm-title-card p{color:#fff!important;}
    .mm-dashboard-mark{width:56px;height:56px;border-radius:17px;display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.16);font-size:29px;box-shadow:inset 0 1px 0 rgba(255,255,255,.18);}
    .mm-date-pill{padding:11px 16px;border-radius:15px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.14);backdrop-filter:blur(8px);min-width:155px;}
    .mm-date-pill p{font-size:11px;text-transform:uppercase;letter-spacing:.1em;font-weight:800;}
    .mm-section-heading{display:flex;align-items:center;justify-content:space-between;gap:14px;margin:5px 2px 16px;}
    .mm-section-heading h5{font-size:17px;font-weight:850;color:#172033;margin:0;}
    .mm-section-heading p{font-size:13px;color:var(--mm-glass-muted);margin:3px 0 0;}
    .mm-section-heading-icon{width:38px;height:38px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:#e0e7ff;color:#4338ca;font-size:20px;}
    .mm-stat-link{text-decoration:none; color:inherit; display:block; height:100%;}
    .mm-stat-card{--mm-stat-tone:103,111,176; --mm-stat-ink:#3d4774; min-height:124px; height:100%; transition:box-shadow .2s ease, transform .2s ease;}
    .mm-stat-link:hover .mm-stat-card,.mm-stat-link:focus-visible .mm-stat-card{transform:translateY(-3px); box-shadow:0 15px 32px rgba(37,46,93,.16);}
    .mm-stat-card .card-body{padding:20px; gap:12px;}
    .mm-stat-title{font-size:12px; font-weight:800; margin-bottom:10px; text-transform:uppercase; letter-spacing:.65px;}
    .mm-stat-number{font-size:31px; font-weight:900; margin:0; line-height:1; letter-spacing:-.04em;}
    .mm-icon-box{width:52px; height:52px; border-radius:16px; display:flex; align-items:center; justify-content:center; font-size:26px;}
    .g-blue{--mm-stat-tone:108,119,221; --mm-stat-ink:#363b93;}
    .g-green{--mm-stat-tone:57,171,125; --mm-stat-ink:#165c44;}
    .g-orange{--mm-stat-tone:227,166,68; --mm-stat-ink:#774707;}
    .g-red{--mm-stat-tone:222,106,116; --mm-stat-ink:#8a2a42;}
    .g-purple{--mm-stat-tone:153,110,224; --mm-stat-ink:#5b3491;}
    .g-pink{--mm-stat-tone:206,112,166; --mm-stat-ink:#833d6b;}
    .g-dark{--mm-stat-tone:104,122,159; --mm-stat-ink:#344864;}
    .g-cyan{--mm-stat-tone:63,161,194; --mm-stat-ink:#1a586e;}
    .mm-filter-card .card-body{padding:20px 22px;}
    .mm-section-title{font-weight:800; color:var(--mm-dark); margin-bottom:4px;}
    .mm-section-subtitle{color:var(--mm-muted); font-size:13px;}
    .mm-form-control{min-height:44px;}
    .mm-btn{border-radius:12px!important; font-weight:750; padding:10px 16px; border:0;}
    .mm-filter-label{font-size:11px;font-weight:850;color:#64748b;text-transform:uppercase;letter-spacing:.06em;margin-bottom:7px;}
    .table{border-collapse:separate; border-spacing:0 8px;}
    .table thead th{font-size:12px; text-transform:uppercase; letter-spacing:.4px;}
    .table tbody tr{background:rgba(255,255,255,.58); box-shadow:0 4px 12px rgba(15,23,42,.05);}
    .table tbody td{vertical-align:middle;}
    .table tbody td:first-child{border-left:1px solid #f3f4f6; border-radius:14px 0 0 14px;}
    .table tbody td:last-child{border-right:1px solid #f3f4f6; border-radius:0 14px 14px 0;}
    .mm-action-btn{border-radius:999px; padding:6px 14px; font-weight:700;}
    .badge{font-weight:700;}
    @media(max-width:767px){
        .page-content{padding-left:14px!important;padding-right:14px!important;}
        .mm-title-card .card-body{padding:20px!important;}
        .mm-title-card h3{font-size:21px;}
        .mm-date-pill{width:100%;text-align:left!important;}
        .mm-stat-card{min-height:112px;}
        .mm-section-heading{align-items:flex-start;}
    }
    @media(prefers-reduced-motion:reduce){
        .mm-stat-link:hover .mm-stat-card,.mm-stat-link:focus-visible .mm-stat-card{transform:none;}
    }
</style>

<div class="page-wrapper">
    <div class="page-content">

        @if (session('name') == 'admin')
            @include('admin.home.dashboard-overview', ['overview' => $overview])

            <details class="mm-dashboard-reports" @if(request()->filled('order_from') || request()->filled('order_to')) open @endif>
                <summary><i class="bx bx-bar-chart-alt-2" aria-hidden="true"></i> Detailed order reports</summary>

            @php
                $todayCards = [
                    ['url'=>'/today-orders','title'=>"Today's Order",'count'=>\App\Models\Order::whereDate('created_at', \Illuminate\Support\Carbon::today())->where('is_deleted', '!=', true)->count(),'icon'=>'bx-cart','color'=>'g-blue'],
                    ['url'=>'/today-manual','title'=>'Today Manual','count'=>\App\Models\Order::whereDate('created_at', \Illuminate\Support\Carbon::today())->where('order_type', 'Manual')->where('is_deleted', '!=', true)->count(),'icon'=>'bx-edit','color'=>'g-purple'],
                    ['url'=>'/today-pending','title'=>'Today Pending','count'=>\App\Models\Order::whereDate('updated_at', \Illuminate\Support\Carbon::today())->where('order_status', 'pending')->where('is_deleted', '!=', true)->count(),'icon'=>'bx-time-five','color'=>'g-orange'],
                    ['url'=>'/order/pending-payment','title'=>'Pending Payment','count'=>\App\Models\Order::where('order_status', 'pending payment')->where('is_deleted', '!=', true)->count(),'icon'=>'bx-credit-card','color'=>'g-cyan'],
                    ['url'=>'/today-delivered','title'=>'Today Delivered','count'=>\App\Models\Order::whereDate('updated_at', \Illuminate\Support\Carbon::today())->where('order_status', 'delivered')->where('pathao_order_status', null)->where('is_deleted', '!=', true)->count(),'icon'=>'bx-package','color'=>'g-green'],
                    ['url'=>'/today-cancel','title'=>'Today Cancel','count'=>\App\Models\Order::whereDate('updated_at', \Illuminate\Support\Carbon::today())->where('order_status', 'cancel')->where('is_deleted', '!=', true)->count(),'icon'=>'bx-x-circle','color'=>'g-red'],
                    ['url'=>'/today-hold','title'=>'Today Hold','count'=>\App\Models\Order::whereDate('updated_at', \Illuminate\Support\Carbon::today())->where('order_status', 'hold')->where('is_deleted', '!=', true)->count(),'icon'=>'bx-pause-circle','color'=>'g-pink'],
                ];
            @endphp

            <div class="mm-section-heading">
                <div class="d-flex align-items-center gap-3">
                    <span class="mm-section-heading-icon"><i class="bx bx-pulse"></i></span>
                    <div>
                        <h5>Today's Overview</h5>
                        <p>Live order activity for today</p>
                    </div>
                </div>
            </div>

            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4 mb-4">
                @foreach($todayCards as $card)
                    <div class="col">
                        <a href="{{ url($card['url']) }}" class="mm-stat-link">
                            <div class="card mm-stat-card {{ $card['color'] }}">
                                <div class="card-body d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="mm-stat-title">{{ $card['title'] }}</p>
                                        <h2 class="mm-stat-number">{{ $card['count'] }}</h2>
                                    </div>
                                    <div class="mm-icon-box"><i class='bx {{ $card['icon'] }}'></i></div>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>

            <div class="card mm-filter-card mb-4">
                <div class="card-body">
                    <form method="GET" action="{{ url('/admin/dashboard') }}">
                        @csrf
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label mm-filter-label">Order From</label>
                                <input type="date" class="form-control mm-form-control" name="order_from" value="{{ request('order_from') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label mm-filter-label">Order To</label>
                                <input type="date" class="form-control mm-form-control" name="order_to" value="{{ request('order_to') }}">
                            </div>
                            <div class="col-md-4 d-flex gap-2">
                                <button type="submit" class="btn btn-primary mm-btn flex-fill"><i class="bx bx-search-alt me-1"></i> Search</button>
                                <a href="{{ url('/admin/dashboard') }}" class="btn btn-outline-danger mm-btn flex-fill border d-flex align-items-center justify-content-center"><i class="bx bx-reset me-1"></i> Clear</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            @php
                $allCards = [
                    ['url'=>'/all-orders','title'=>'Total Orders Of '.$siteName,'count'=>\App\Models\Order::where('is_deleted', '!=', true)->count(),'icon'=>'bx-cart-alt','color'=>'g-dark'],
                    ['url'=>'/all-website-orders','title'=>'Website Orders','count'=>\App\Models\Order::where('order_type', 'Website')->where('is_deleted', '!=', true)->count(),'icon'=>'bx-globe','color'=>'g-blue'],
                    ['url'=>'/all-manual-orders','title'=>'Manual Orders','count'=>\App\Models\Order::where('order_type', 'Manual')->where('is_deleted', '!=', true)->count(),'icon'=>'bx-edit-alt','color'=>'g-purple'],
                    ['url'=>'/order/pending','title'=>'Pending','count'=>$pendingOrder,'icon'=>'bx-time','color'=>'g-orange'],
                    ['url'=>'/order/pending-payment','title'=>'Pending Payment','count'=>$pendingPayment,'icon'=>'bx-money','color'=>'g-cyan'],
                    ['url'=>'/order/hold','title'=>'On Hold','count'=>$onHold,'icon'=>'bx-pause','color'=>'g-pink'],
                    ['url'=>'#','title'=>'Schedule Delivery','count'=>$scheduleDelivery,'icon'=>'bx-calendar','color'=>'g-blue'],
                    ['url'=>'/order/cancel','title'=>'Cancelled','count'=>$cancelledOrder,'icon'=>'bx-x','color'=>'g-red'],
                    ['url'=>'/invoice','title'=>'Pending Invoice','count'=>$completedOrder,'icon'=>'bx-receipt','color'=>'g-purple'],
                    ['url'=>'/order/delivery','title'=>'Delivered','count'=>$delivered,'icon'=>'bx-check-circle','color'=>'g-green'],
                    ['url'=>'#','title'=>'Completed','count'=>$pathaoCompletedOrder,'icon'=>'bx-badge-check','color'=>'g-green'],
                    ['url'=>'#','title'=>'Stock Out','count'=>$stockOut,'icon'=>'bx-error','color'=>'g-red'],
                    ['url'=>'#','title'=>'Customer Confirmed','count'=>$customerConfirm,'icon'=>'bx-user-check','color'=>'g-cyan'],
                    ['url'=>'#','title'=>'Request to Return','count'=>$requestReturn,'icon'=>'bx-rotate-left','color'=>'g-orange'],
                    ['url'=>'#','title'=>'Paid','count'=>$paid,'icon'=>'bx-wallet','color'=>'g-green'],
                    ['url'=>'/order/return/list','title'=>'Return','count'=>$return,'icon'=>'bx-undo','color'=>'g-pink'],
                    ['url'=>'/order/damage/list','title'=>'Damage','count'=>$damage,'icon'=>'bx-shield-x','color'=>'g-red'],
                ];
            @endphp

            <div class="mm-section-heading mt-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="mm-section-heading-icon"><i class="bx bx-bar-chart-alt-2"></i></span>
                    <div>
                        <h5>Overall Order Summary</h5>
                        <p>Complete order status and performance snapshot</p>
                    </div>
                </div>
            </div>

            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4 mb-5">
                @foreach($allCards as $card)
                    <div class="col">
                        <a href="{{ url($card['url']) }}" class="mm-stat-link">
                            <div class="card mm-stat-card {{ $card['color'] }}">
                                <div class="card-body d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="mm-stat-title">{{ $card['title'] }}</p>
                                        <h2 class="mm-stat-number">{{ $card['count'] }}</h2>
                                    </div>
                                    <div class="mm-icon-box"><i class='bx {{ $card['icon'] }}'></i></div>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>

            </details>

            <div class="card mm-table-card mb-5" id="manage-orders">
                <div class="card-body p-4">
                    <div class="row align-items-center mb-3 g-3">
                        <div class="col-md-4">
                            <h5 class="mm-section-title">Customer Orders</h5>
                            <p class="mm-section-subtitle mb-0">Manage latest customer orders</p>
                        </div>
                        <div class="col-md-4"></div>
                        <div class="col-md-4">
                            <form action="{{ url('/admin/dashboard') }}" method="GET">
                                @csrf
                                <div class="input-group">
                                    <input type="text" name="search" class="form-control mm-form-control" placeholder="Search order ID or phone...">
                                    <button type="submit" class="btn btn-primary mm-btn">Search</button>
                                    <a href="{{ url('/admin/dashboard') }}" class="btn btn-danger mm-btn">Clear</a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <form action="{{ url('/admin/dashboard') }}" method="get">
                                @csrf
                                <div class="input-group">
                                    <select name="user_id" class="form-control mm-form-control">
                                        <option selected disabled>-- Select User --</option>
                                        @foreach ($users as $user)
                                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-danger mm-btn">Filter</button>
                                </div>
                            </form>
                        </div>
                        <div class="col-md-8">
                            <form method="GET" action="{{ url('/admin/dashboard') }}">
                                @csrf
                                <div class="input-group">
                                    <span class="input-group-text">From</span>
                                    <input type="date" class="form-control" name="from">
                                    <span class="input-group-text">To</span>
                                    <input type="date" class="form-control" name="to">
                                    <button type="submit" class="btn btn-info text-white mm-btn">Search</button>
                                    <a href="{{ url('/admin/dashboard') }}" class="btn btn-danger mm-btn">Clear</a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <form action="{{ url('/order/update') }}" method="post">
                        @csrf
                        @include('admin.includes.action-button')
                        <div class="table-responsive mt-3">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Select</th><th>SL</th><th>Order ID</th><th>Customer</th><th>Product</th><th>Total</th><th>Status</th><th>Date</th><th>Users</th><th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($orders as $key => $order)
                                        <tr>
                                            <td>@if ($order->order_status != null)<input type="checkbox" name="id[]" id="id{{ $order->id }}" value="{{ $order->id }}" />@endif</td>
                                            <td>{{ $loop->index + 1 }}</td>
                                            <td>
                                                <span class="badge bg-info text-dark">{{ $siteName }}</span><br>
                                                <strong>{{ $order->orderId ?? 'No order id found' }}</strong><br>
                                                <span class="badge rounded-pill bg-primary">{{ $order->order_type }}</span><br>
                                                <small class="text-muted">{{ $order->created_at->diffForHumans() }}</small>
                                            </td>
                                            <td>
                                                <strong>{{ $order->name ?? 'No name found' }}</strong><br>
                                                <span class="text-success">{{ $order->phone ?? 'No phone found' }}</span><br>
                                                <small>{{ substr($order->address, 0, 70) ?? 'No address found' }}</small><br>
                                                <span class="badge rounded-pill {{ $order->customer_type == 'Old Customer' ? 'bg-danger' : 'bg-success' }}">{{ $order->customer_type }}</span>
                                            </td>
                                            <td>
                                                @foreach ($order->orderDetails as $details)
                                                    {{ $details->qty ?? $order->qty ?? '' }}X {{ $details->product?->name }}<br>
                                                    <small>{{ 'Size: ' . ($details->size ?? '') }} | {{ 'Color: ' . ($details->color ?? '') }}</small><br>
                                                @endforeach
                                            </td>
                                            <td><b>Amount:</b> {{ $order->price }} Tk.<br><b>Delivery:</b> {{ $order->area }} Tk.</td>
                                            <td>
                                                @include('admin.customer.partials.order-status', ['order' => $order])
                                            </td>
                                            <td>{{ date('d-m-Y', strtotime($order->created_at)) }}</td>
                                            <td>{{ Str::ucfirst($order->admin?->name) }}</td>
                                            <td><a href="{{ url('/order/view/' . $order->id) }}" class="btn btn-sm btn-info text-white mm-action-btn">Ektu dekhi</a></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card mm-table-card mb-5">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-3">
                        <div>
                            <h5 class="mm-section-title">Product Reports</h5>
                            <p class="mm-section-subtitle mb-0">Product sales and price summary</p>
                        </div>
                        <form method="GET" action="{{ url('/admin/dashboard') }}" class="d-flex gap-2 flex-wrap">
                            @csrf
                            <input type="date" class="form-control mm-form-control" name="product_from">
                            <input type="date" class="form-control mm-form-control" name="product_to">
                            <button type="submit" class="btn btn-info text-white mm-btn">Search</button>
                            <a href="{{ url('/admin/dashboard') }}" class="btn btn-danger mm-btn">Clear</a>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>SL</th><th>Product Name</th><th>Quantity</th><th>Purchase Price</th><th>Sale Price</th></tr></thead>
                            <tbody>
                                @foreach ($products as $key => $product)
                                    <tr>
                                        <td>{{ $loop->index + 1 }}</td>
                                        <td><strong>{{ $product->name }}</strong></td>
                                        <td>@php $quantity = 0; @endphp @foreach ($product->orderDetails as $details) @php $quantity += $details->qty; @endphp @endforeach {{ $quantity }}</td>
                                        <td>{{ $product->buy_price }}</td>
                                        <td>{{ $product->regular_price }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card mm-table-card">
                <div class="card-body p-4">
                    <h5 class="mm-section-title">Recent Updates</h5>
                    <p class="mm-section-subtitle">Latest notification messages</p>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>SL</th><th>Notification Message</th><th>Time</th></tr></thead>
                            <tbody>
                                @foreach ($notifications as $key => $notification)
                                    <tr>
                                        <td>{{ $loop->index + 1 }}</td>
                                        <td>{{ $notification->message }}</td>
                                        <td>{{ $notification->created_at->diffForHumans() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $notifications->links() }}</div>
                </div>
            </div>

        @else
            <div class="card mm-title-card mb-4">
                <div class="card-body p-4">
                    <h3 class="fw-bold mb-1">Welcome {{ session('name') }}</h3>
                    <p class="mb-0 opacity-75">Your monthly and daily performance summary</p>
                </div>
            </div>

            @php
                $employeeCards = [
                    ['title'=>'Total Order','count'=>\App\Models\Order::where('employee_id', session('id'))->whereMonth('created_at', \Illuminate\Support\Carbon::now()->month)->count(),'icon'=>'bx-cart','color'=>'g-blue'],
                    ['title'=>'Monthly Performance','count'=>$monthlyPerformance.'%','icon'=>'bx-line-chart','color'=>'g-green'],
                    ['title'=>'Rank','count'=>$specificEmployeeRank ?? 'No rank yet','icon'=>'bx-trophy','color'=>'g-orange'],
                    ['title'=>'Today Order','count'=>\App\Models\Order::where('employee_id', session('id'))->whereDate('created_at', \Illuminate\Support\Carbon::today())->count(),'icon'=>'bx-calendar-check','color'=>'g-purple'],
                    ['title'=>'Total Pending','count'=>\App\Models\Order::where('employee_id', session('id'))->where('order_status', 'pending')->whereMonth('created_at', \Illuminate\Support\Carbon::now()->month)->count(),'icon'=>'bx-time','color'=>'g-orange'],
                    ['title'=>'Today Pending','count'=>\App\Models\Order::where('employee_id', session('id'))->where('order_status', 'pending')->whereDate('created_at', \Illuminate\Support\Carbon::today())->count(),'icon'=>'bx-time-five','color'=>'g-cyan'],
                    ['title'=>'Total Hold','count'=>\App\Models\Order::where('employee_id', session('id'))->where('order_status', 'hold')->whereMonth('updated_at', \Illuminate\Support\Carbon::now()->month)->count(),'icon'=>'bx-pause','color'=>'g-pink'],
                    ['title'=>'Today Hold','count'=>\App\Models\Order::where('employee_id', session('id'))->where('order_status', 'hold')->whereDate('updated_at', \Illuminate\Support\Carbon::today())->count(),'icon'=>'bx-pause-circle','color'=>'g-dark'],
                    ['title'=>'Total Canceled','count'=>\App\Models\Order::where('employee_id', session('id'))->where('order_status', 'cancel')->whereMonth('updated_at', \Illuminate\Support\Carbon::now()->month)->count(),'icon'=>'bx-x-circle','color'=>'g-red'],
                    ['title'=>'Today Canceled','count'=>\App\Models\Order::where('employee_id', session('id'))->where('order_status', 'cancel')->whereDate('updated_at', \Illuminate\Support\Carbon::today())->count(),'icon'=>'bx-x','color'=>'g-red'],
                    ['title'=>'Total Delivered','count'=>\App\Models\Order::where('employee_id', session('id'))->where('order_status', 'delivered')->whereMonth('updated_at', \Illuminate\Support\Carbon::now()->month)->count(),'icon'=>'bx-package','color'=>'g-green'],
                    ['title'=>'Today Delivered','count'=>\App\Models\Order::where('employee_id', session('id'))->where('order_status', 'delivered')->where('pathao_order_status', null)->whereDate('updated_at', \Illuminate\Support\Carbon::today())->count(),'icon'=>'bx-check-circle','color'=>'g-green'],
                    ['title'=>'Return','count'=>\App\Models\Order::where('employee_id', session('id'))->where('order_status', 'return')->whereMonth('updated_at', \Illuminate\Support\Carbon::now()->month)->count(),'icon'=>'bx-undo','color'=>'g-purple'],
                    ['title'=>'Damage','count'=>\App\Models\Order::where('employee_id', session('id'))->where('order_status', 'damage')->whereMonth('updated_at', \Illuminate\Support\Carbon::now()->month)->count(),'icon'=>'bx-shield-x','color'=>'g-red'],
                ];
            @endphp

            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4 mb-5">
                @foreach($employeeCards as $card)
                    <div class="col">
                        <div class="card mm-stat-card {{ $card['color'] }}">
                            <div class="card-body d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mm-stat-title">{{ $card['title'] }}</p>
                                    <h2 class="mm-stat-number">{{ $card['count'] }}</h2>
                                </div>
                                <div class="mm-icon-box"><i class='bx {{ $card['icon'] }}'></i></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="card mm-table-card">
                <div class="card-body p-4">
                    <h5 class="mm-section-title">My Orders</h5>
                    <form action="{{ url('/order/update') }}" method="post">
                        @csrf
                        @include('admin.includes.action-button')
                        <div class="table-responsive mt-3">
                            <table class="table align-middle mb-0">
                                <thead><tr><th>Select</th><th>SL</th><th>Order ID</th><th>Customer</th><th>Product</th><th>Total</th><th>Status</th><th>Date</th><th>Users</th><th>Actions</th></tr></thead>
                                <tbody>
                                    @foreach ($orders as $key => $order)
                                        <tr>
                                            <td>@if ($order->order_status != null)<input type="checkbox" name="id[]" id="id{{ $order->id }}" value="{{ $order->id }}" />@endif</td>
                                            <td>{{ $loop->index + 1 }}</td>
                                            <td><span class="badge bg-info text-dark">{{ $siteName }}</span><br><strong>{{ $order->orderId ?? 'No order id found' }}</strong><br><span class="badge rounded-pill bg-primary">{{ $order->order_type }}</span><br><small>{{ $order->created_at->diffForHumans() }}</small></td>
                                            <td><strong>{{ $order->name ?? 'No name found' }}</strong><br><span class="text-success">{{ $order->phone ?? 'No phone found' }}</span><br><small>{{ substr($order->address, 0, 70) ?? 'No address found' }}</small><br><span class="badge rounded-pill {{ $order->customer_type == 'Old Customer' ? 'bg-danger' : 'bg-success' }}">{{ $order->customer_type }}</span></td>
                                            <td>@foreach ($order->orderDetails as $details){{ $details->qty ?? $order->qty ?? '' }}X {{ $details->product?->name }}<br><small>{{ 'Size: ' . ($details->size ?? '') }} | {{ 'Color: ' . ($details->color ?? '') }}</small><br>@endforeach</td>
                                            <td><b>Amount:</b> {{ $order->price }} Tk.<br><b>Delivery:</b> {{ $order->area }} Tk.</td>
                                            <td><span class="badge bg-dark">{{ \App\Support\OrderStatus::label($order->order_status) }}</span></td>
                                            <td>{{ date('d-m-Y', strtotime($order->created_at)) }}</td>
                                            <td>{{ Str::ucfirst($order->admin?->name) }}</td>
                                            <td><a href="{{ url('/order/view/' . $order->id) }}" class="btn btn-sm btn-info text-white mm-action-btn">Ektu dekhi</a></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('script')
    @include('admin.includes.action-button-js')
    <script>
        function selects() {
            var selec = document.getElementsByName('id[]');
            for (var i = 0; i < selec.length; i++) {
                if (selec[i].type == 'checkbox') selec[i].checked = true;
            }
        }
        function deSelect() {
            var selec = document.getElementsByName('id[]');
            for (var i = 0; i < selec.length; i++) {
                if (selec[i].type == 'checkbox') selec[i].checked = false;
            }
        }
    </script>
@endpush
