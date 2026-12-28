@extends('admin.master')

@include('admin.includes.action-css')

@section('content')
    <div class="page-wrapper">
        <div class="page-content">
            <div class="row">
                <div class="col orders-page-column">
                    <div class="card radius-10 mb-0">
                        <div class="card-body orders-pending-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <div>
                                        <h5 class="mb-1">{{ request()->is('today-pending') ? 'Today’s Pending Orders' : 'Pending Orders' }}</h5>
                                    </div>
                                </div>
                                <div class="col-md-4"></div>
                                <div class="col-md-4">
                                    <form action="{{ url('/order/pending') }}" method="GET">
                                        @csrf
                                        <div class="input-group mb-3">
                                            <input type="text" name="search" class="form-control" aria-label="Order ID or customer phone"
                                                placeholder="Order ID or phone" value="{{ request('search') }}">
                                            <button type="submit"
                                                class="input-group-text bg-primary text-white">Search</button>
                                            <a href="{{ url('/order/pending') }}"
                                                class="input-group-text bg-danger text-white">Clear</a>
                                        </div>
                                    </form>
                                </div>
                            </div>


                                <button type="button" class="order-panel-toggle mb-3" data-order-panel-toggle data-start-open="{{ request()->filled('from') || request()->filled('to') || request()->filled('user_id') ? 'true' : 'false' }}" aria-controls="pending-order-filters" aria-expanded="false" hidden>
                                    <i class="bx bx-filter-alt" aria-hidden="true"></i> Filters <i class="bx bx-chevron-down" aria-hidden="true"></i>
                                </button>
                                <div id="pending-order-filters" class="row orders-mobile-filters">
                                    <div class="col-md-4">
                                        @if (session('name') == 'admin')
                                        <form action="{{ url('/order/pending')}}" method="get" class="user-form form-group mb-3">
                                            @csrf
                                            <div class="input-group">
                                                <select name="user_id" class="form-select" aria-label="Assigned user">
                                                    <option selected disabled>-- Select User --</option>
                                                    @foreach ($users as $user)
                                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="btn btn-danger">Filter</button>
                                            </div>
                                        </form>
                                        @endif
                                    </div>
                                    <div class="col-md-8">
                                        <form method="GET" action="{{ url('/order/pending') }}"
                                            class="form-inline mb-3">
                                            @csrf
                                            <div class="input-group orders-date-inputs mb-3">
                                                <span class="input-group-text bg-gradient-blues">From</span>
                                                <input type="date" class="form-control" name="from"
                                                    value="{{ request('from') }}" aria-label="From date">
                                                <span class="input-group-text bg-gradient-burning">To</span>
                                                <input type="date" class="form-control" name="to"
                                                    value="{{ request('to') }}" aria-label="To date">
                                                <button type="submit" class="btn btn-sm btn-info"><i
                                                        class="fa fa-search"></i> Search</button>
                                                <a href="{{ url('/order/pending') }}" class="btn btn-sm btn-danger"><i
                                                        class="fa fa-search"></i> Clear</a>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                            <form action="{{ url('/order/update') }}" method="post">
                                @csrf
                                <button type="button" class="order-panel-toggle order-bulk-toggle" data-order-panel-toggle aria-controls="pending-order-bulk-actions" aria-expanded="false" hidden>
                                    <i class="bx bx-list-check" aria-hidden="true"></i> Bulk actions <i class="bx bx-chevron-down" aria-hidden="true"></i>
                                </button>
                                <div id="pending-order-bulk-actions" class="orders-bulk-actions mb-3">
                                    @include('admin.includes.action-button')
                                </div>
                                <p class="order-scroll-hint" id="pending-order-scroll-hint"><i class="bx bx-move-horizontal" aria-hidden="true"></i> Swipe left to see more columns</p>
                                <div class="orders-mobile-wrap orders-pending-wrap" role="region" aria-label="Scrollable pending orders table" aria-describedby="pending-order-scroll-hint" tabindex="0">
                                    <table class="table table-striped table-hover orders-mobile-table orders-pending-table align-middle mb-0" role="table" aria-label="Pending orders">
                                        <thead class="table-light" role="rowgroup">
                                            <tr role="row">
                                                <th role="columnheader" width="5%">Select</th>
                                                <th role="columnheader" width="5%" class="order-table-desktop-meta">SL</th>
                                                <th role="columnheader" width="5%" class="order-table-desktop-meta">DS Order?</th>
                                                <th role="columnheader" class="order-pending-image">Image</th>
                                                <th role="columnheader" width="15%">Order ID</th>
                                                <th role="columnheader" width="15%">Customer</th>
                                                <th role="columnheader" width="15%">Product</th>
                                                <th role="columnheader" width="20%">Total</th>
                                                <th role="columnheader">Fraud Checker</th>
                                                <th role="columnheader" width="5%">Status</th>
                                                <th role="columnheader" width="10%">Date</th>
                                                <th role="columnheader" width="20%">Users</th>
                                                <th role="columnheader" width="10%">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody role="rowgroup">
                                            @forelse ($orders as $order)
                                                <tr role="row">
                                                    <td role="cell" data-order-cell="select">
                                                        @if($order->order_status != null)
                                                            <label class="order-select-hit"><input type="checkbox" name="id[]" id="id{{ $order->id }}" value="{{ $order->id }}" aria-label="Select order {{ $order->orderId }}" /></label>
                                                        @endif
                                                    </td>
                                                    <td role="cell" data-order-cell="serial" data-label="#">{{ $loop->index + 1 }}</td>
                                                    <td role="cell" data-order-cell="ds" data-label="Dropshipping">
                                                        @if ($order->is_dropshipping==true)
                                                            <span class="badge rounded-pill bg-success">Yes</span>
                                                        @else
                                                            <span class="badge rounded-pill bg-warning">No</span>
                                                        @endif
                                                    </td>
                                                    <td role="cell" class="order-pending-image" data-order-cell="image">
                                                        @include('admin.customer.partials.order-thumbnail', ['order' => $order])
                                                    </td>
                                                    <td role="cell" data-order-cell="id">
                                                        <span class="order-brand-line"><span class="badge bg-info text-dark">{{ $siteName }}</span><br /></span>
                                                        <span
                                                            style="font-size: 16px; font-weight:600;">{{ $order->orderId ?? 'No order id found' }}</span><br />
                                                        <span
                                                            class="badge rounded-pill bg-primary">{{ $order->order_type }}</span>
                                                        <br />
                                                        @if ($order->is_dropshipping)
                                                            <span class="badge rounded-pill bg-success mb-1">Dropshipping Order</span><br />
                                                        @endif
                                                        {{ $order->created_at->diffForHumans() }}
                                                    </td>
                                                    <td role="cell" data-order-cell="customer" data-label="Customer">
                                                        {{ $order->name ?? 'No name found' }}<br />
                                                        <span
                                                            style="color: green">{{ $order->phone ?? 'No phone found' }}</span><br />
                                                        {{ \Illuminate\Support\Str::limit($order->address ?? 'No address found', 70) }} <br />
                                                        <span
                                                            class="badge rounded-pill {{ $order->customer_type == 'Old Customer' ? 'bg-danger' : 'bg-success' }}">{{ $order->customer_type }}</span>
                                                        <br />
                                                    </td>
                                                    <td role="cell" data-order-cell="product" data-label="Product">
                                                        @forelse ($order->orderDetails as $details)
                                                            {{ $order->qty ?? 'No name found' }}X
                                                            {{ $details->product?->name }}<br />
                                                            {{ 'Size: ' . $details->size?? '' }} | {{ 'Color: ' . $details->color?? '' }}
                                                        @empty
                                                            <span class="text-muted">No product details</span>
                                                        @endforelse
                                                    </td>
                                                    <td role="cell" data-order-cell="total" data-label="Total">
                                                        <b>Amount :</b> {{ $order->price }} Tk. <br />
                                                        <b>Delivery :</b> {{ $order->area }} Tk.
                                                    </td>
                                                    <td role="cell" data-order-cell="fraud" data-label="Fraud Checker">@include('admin.customer.partials.fraud-check-button', ['order' => $order])</td>
                                                    <td role="cell" data-order-cell="status" data-label="Status">
                                                        @include('admin.customer.partials.order-status', ['order' => $order, 'guidedStatus' => true])
                                                    </td>
                                                    <td role="cell" data-order-cell="date" data-label="Date">{{ date('d-m-Y', strtotime($order->created_at)) }}</td>
                                                    <td role="cell" data-order-cell="user" data-label="Assigned User">{{ Str::ucfirst($order->admin?->name) ?: '—' }}</td>
                                                    <td role="cell" data-order-cell="edit">
                                                        @if ($order->is_dropshipping == true)
                                                        <a href="{{ url('/dropshipping-order/view/' . $order->id) }}" class="btn btn-sm btn-info">Edit</a>
                                                        @else
                                                        <a href="{{ url('/order/view/' . $order->id) }}" class="btn btn-sm btn-info">Edit</a>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr class="orders-empty" role="row"><td colspan="13" role="cell">No pending orders found.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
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
    <script>
        function addclass() {
            var element = document.getElementById("user");
            element.classList.toggle("show");
        }

        $('.action-dropdown-link').click(function(event) {
            event.stopPropagation();
            let thisList = $(this).closest('.action-dropdown-menu');
            $('.action-dropdown-menu').not(thisList).removeClass('active');
            thisList.toggleClass('active');
        });
        $(".action-dropdown-menu").on("click", function(event) {
            event.stopPropagation();
        });

        $(document).on("click", function() {
            $(".action-dropdown-menu").removeClass('active');
        });
    </script>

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
