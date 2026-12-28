@extends('admin.master')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="card radius-10 border-0 shadow-sm">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                    <span class="btn btn-warning rounded-circle" aria-hidden="true"><i class="bx bx-time-five me-0"></i></span>
                    <div class="me-auto">
                        <h4 class="mb-1">Incomplete Orders</h4>
                        <p class="text-muted mb-0">Customers who entered a valid name and phone but did not finish checkout.</p>
                    </div>
                    <span class="badge bg-warning text-dark fs-6">{{ number_format((int) ($counts['active'] ?? 0)) }} Active</span>
                </div>

                @if(session('incomplete_status'))
                    <div class="alert alert-success py-2">{{ session('incomplete_status') }}</div>
                @endif
                @if(session('incomplete_error'))
                    <div class="alert alert-danger py-2">{{ session('incomplete_error') }}</div>
                @endif

                <form method="GET" action="{{ route('admin.incomplete-orders.index') }}" class="row g-2 align-items-end mb-3">
                    <div class="col-12 col-lg-6">
                        <label for="incomplete-search" class="form-label fw-bold">Search</label>
                        <input id="incomplete-search" type="search" name="q" value="{{ $search }}" class="form-control" maxlength="255" placeholder="Name, phone or converted Order ID">
                    </div>
                    <div class="col-8 col-lg-3">
                        <label for="incomplete-status" class="form-label fw-bold">Status</label>
                        <select id="incomplete-status" name="status" class="form-select">
                            <option value="active" @if($status === 'active') selected @endif>Active ({{ number_format((int) ($counts['active'] ?? 0)) }})</option>
                            <option value="converted" @if($status === 'converted') selected @endif>Converted ({{ number_format((int) ($counts['converted'] ?? 0)) }})</option>
                            <option value="dismissed" @if($status === 'dismissed') selected @endif>Dismissed ({{ number_format((int) ($counts['dismissed'] ?? 0)) }})</option>
                            <option value="all" @if($status === 'all') selected @endif>All</option>
                        </select>
                    </div>
                    <div class="col-4 col-lg-3 d-flex gap-2">
                        <button class="btn btn-primary flex-grow-1" type="submit">Filter</button>
                        @if($search !== '' || $status !== 'active')
                            <a class="btn btn-outline-secondary" href="{{ route('admin.incomplete-orders.index') }}">Clear</a>
                        @endif
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Customer</th>
                                <th>Product</th>
                                <th>Source</th>
                                <th>Estimated Total</th>
                                <th>Last Activity</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($drafts as $draft)
                            @php($firstItem = collect($draft->items)->first())
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $draft->name }}</div>
                                    <a href="tel:{{ $draft->phone }}" class="text-success fw-semibold">{{ $draft->phone }}</a>
                                    @if($draft->address)<div class="small text-muted mt-1" style="max-width:260px">{{ \Illuminate\Support\Str::limit($draft->address, 70) }}</div>@endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2" style="min-width:240px">
                                        @if(!empty($firstItem['product_image']))
                                            <img src="{{ $firstItem['product_image'] }}" alt="" width="48" height="48" class="rounded border" style="object-fit:cover">
                                        @endif
                                        <div>
                                            <div class="fw-semibold">{{ $firstItem['product_name'] ?? 'Product' }}</div>
                                            <div class="small text-muted">
                                                Qty {{ $firstItem['qty'] ?? 1 }}
                                                @if(!empty($firstItem['color'])) · {{ $firstItem['color'] }} @endif
                                                @if(!empty($firstItem['size'])) · {{ $firstItem['size'] }} @endif
                                                @if(count($draft->items ?? []) > 1) · +{{ count($draft->items) - 1 }} more @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $draft->source === 'landing_page' ? 'info' : 'primary' }}">
                                        {{ $draft->source === 'landing_page' ? 'Landing Page' : 'Checkout' }}
                                    </span>
                                    @if($draft->source_path)<div class="small text-muted mt-1" title="{{ $draft->source_path }}">{{ \Illuminate\Support\Str::limit($draft->source_path, 32) }}</div>@endif
                                </td>
                                <td class="fw-bold">{{ $draft->estimated_total !== null ? '৳'.number_format($draft->estimated_total, 2) : '—' }}</td>
                                <td>
                                    <div>{{ optional($draft->last_activity_at)->format('d M Y, h:i A') ?: '—' }}</div>
                                    @if($draft->last_activity_at)<div class="small text-muted">{{ $draft->last_activity_at->diffForHumans() }}</div>@endif
                                </td>
                                <td>
                                    @if($draft->status === 'active')
                                        <span class="badge bg-warning text-dark">Incomplete</span>
                                    @elseif($draft->status === 'converted')
                                        <span class="badge bg-success">Converted</span>
                                        @if($draft->order)<div class="mt-1"><a href="{{ route('customer.products.order.view', $draft->order_id) }}">{{ $draft->order->orderId }}</a></div>@endif
                                    @else
                                        <span class="badge bg-secondary">Dismissed</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if($draft->status === 'active')
                                        <a href="{{ route('admin.incomplete-orders.edit', $draft) }}" class="btn btn-sm btn-primary"><i class="bx bx-cart-add"></i> Create Order</a>
                                        <form method="POST" action="{{ route('admin.incomplete-orders.dismiss', $draft) }}" class="d-inline" onsubmit="return confirm('Dismiss this incomplete order?');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">Dismiss</button>
                                        </form>
                                    @elseif($draft->order)
                                        <a href="{{ route('customer.products.order.view', $draft->order_id) }}" class="btn btn-sm btn-outline-primary">View Order</a>
                                    @else
                                        <a href="{{ route('admin.incomplete-orders.edit', $draft) }}" class="btn btn-sm btn-outline-secondary">View</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-5">No incomplete orders found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">{{ $drafts->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
