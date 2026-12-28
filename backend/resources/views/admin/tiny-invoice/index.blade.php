@extends('admin.master')

@section('content')

<style>
    .tiny-invoice-page {
        --ti-primary: #2563eb;
        --ti-success: #16a34a;
        --ti-warning: #d97706;
        --ti-purple: #9333ea;
        --ti-border: #e5e7eb;
    }

    .ti-card {
        background: #fff;
        border: 1px solid var(--ti-border);
        border-radius: 12px;
        box-shadow: 0 3px 12px rgba(0,0,0,.04);
    }

    .ti-stat-card {
        padding: 20px;
        height: 100%;
    }

    .ti-stat-label {
        color: #64748b;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 10px;
    }

    .ti-stat-number {
        font-size: 30px;
        font-weight: 700;
        line-height: 1.2;
    }

    .ti-stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 25px;
    }

    .ti-blue {
        color: #2563eb;
        background: #eff6ff;
    }

    .ti-green {
        color: #16a34a;
        background: #f0fdf4;
    }

    .ti-orange {
        color: #d97706;
        background: #fffbeb;
    }

    .ti-purple {
        color: #9333ea;
        background: #faf5ff;
    }

    .ti-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        padding: 14px 12px;
        border-bottom: 1px solid #e2e8f0;
    }

    .ti-table td {
        vertical-align: middle;
        padding: 14px 12px;
        font-size: 13px;
    }

    .ti-order-id {
        color: #2563eb;
        font-weight: 700;
        white-space: nowrap;
    }

    .ti-customer-name {
        font-weight: 600;
        color: #1e293b;
    }

    .ti-address {
        max-width: 220px;
        min-width: 150px;
        font-size: 12px;
        color: #64748b;
        overflow-wrap: anywhere;
    }

    .ti-product-list {
        min-width: 180px;
        max-width: 270px;
    }

    .ti-product-item {
        padding-bottom: 6px;
        margin-bottom: 6px;
        border-bottom: 1px dashed #e5e7eb;
        overflow-wrap: anywhere;
    }

    .ti-product-item:last-child {
        border-bottom: 0;
        padding-bottom: 0;
        margin-bottom: 0;
    }

    .ti-badge {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
    }

    .ti-consignment {
        font-size: 15px;
        font-weight: 700;
        color: #15803d;
    }

    .ti-amount {
        font-weight: 700;
        font-size: 15px;
        white-space: nowrap;
    }

    .ti-checkbox {
        width: 17px;
        height: 17px;
        cursor: pointer;
    }

    .ti-selected-row {
        background: #eff6ff !important;
    }

    .ti-filter-label {
        font-size: 12px;
        font-weight: 600;
        color: #475569;
        margin-bottom: 6px;
    }

    .ti-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .ti-pagination nav {
        margin-bottom: 0;
    }

    .ti-pagination svg {
        width: 18px;
        height: 18px;
    }

    .ti-empty {
        padding: 55px 15px !important;
        text-align: center;
        color: #64748b;
    }

    @media (max-width: 767px) {
        .ti-stat-card {
            padding: 15px;
        }

        .ti-stat-number {
            font-size: 24px;
        }

        .ti-stat-icon {
            width: 38px;
            height: 38px;
            font-size: 20px;
        }
    }
</style>

<div class="page-wrapper">
    <div class="page-content tiny-invoice-page">

    {{-- Page Heading --}}

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">

        <div class="d-flex align-items-center gap-3">

            <div class="ti-stat-icon ti-blue">
                <i class="bx bx-printer"></i>
            </div>

            <div>
                <h4 class="mb-1">Tiny Invoice</h4>

                <p class="text-muted mb-0">
                    Thermal Invoice Management System
                </p>
            </div>

        </div>

        <a href="{{ route('admin.tiny-invoice.index') }}"
           class="btn btn-outline-primary">

            <i class="bx bx-refresh"></i>
            Refresh

        </a>

    </div>

    {{-- Validation Errors --}}

    @if ($errors->any())

        <div class="alert alert-danger">

            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach

        </div>

    @endif

    {{-- Statistics --}}

    <div class="row g-3 mb-4">

        <div class="col-6 col-xl-3">

            <div class="ti-card ti-stat-card">

                <div class="d-flex justify-content-between align-items-center">

                    <div>
                        <div class="ti-stat-label">
                            Total Orders
                        </div>

                        <div class="ti-stat-number text-primary">
                            {{ number_format($totalOrders) }}
                        </div>
                    </div>

                    <div class="ti-stat-icon ti-blue">
                        <i class="bx bx-cart"></i>
                    </div>

                </div>

            </div>

        </div>

        <div class="col-6 col-xl-3">

            <div class="ti-card ti-stat-card">

                <div class="d-flex justify-content-between align-items-center">

                    <div>
                        <div class="ti-stat-label">
                            Steadfast Orders
                        </div>

                        <div class="ti-stat-number text-success">
                            {{ number_format($steadfastOrders) }}
                        </div>
                    </div>

                    <div class="ti-stat-icon ti-green">
                        <i class="bx bx-package"></i>
                    </div>

                </div>

            </div>

        </div>

        <div class="col-6 col-xl-3">

            <div class="ti-card ti-stat-card">

                <div class="d-flex justify-content-between align-items-center">

                    <div>
                        <div class="ti-stat-label">
                            Pending Consignment
                        </div>

                        <div class="ti-stat-number text-warning">
                            {{ number_format($pendingOrders) }}
                        </div>
                    </div>

                    <div class="ti-stat-icon ti-orange">
                        <i class="bx bx-time-five"></i>
                    </div>

                </div>

            </div>

        </div>

        <div class="col-6 col-xl-3">

            <div class="ti-card ti-stat-card">

                <div class="d-flex justify-content-between align-items-center">

                    <div>
                        <div class="ti-stat-label">
                            Selected Orders
                        </div>

                        <div class="ti-stat-number"
                             id="selectedCount"
                             style="color:#9333ea;">

                            0

                        </div>
                    </div>

                    <div class="ti-stat-icon ti-purple">
                        <i class="bx bx-check-square"></i>
                    </div>

                </div>

            </div>

        </div>

    </div>

    {{-- Search and Filters --}}

    <div class="ti-card p-3 mb-4">

        <form method="GET"
              action="{{ route('admin.tiny-invoice.index') }}">

            <div class="row g-3">

                <div class="col-12 col-lg-4">

                    <label class="ti-filter-label">
                        Search Orders
                    </label>

                    <input type="text"
                           name="search"
                           class="form-control"
                           maxlength="150"
                           value="{{ request('search') }}"
                           placeholder="Order ID, name, phone, consignment">

                </div>

                <div class="col-6 col-lg-2">

                    <label class="ti-filter-label">
                        Order Status
                    </label>

                    <select name="status" class="form-select">

                        <option value="">All Status</option>

                        @foreach ($statuses as $status)

                            <option value="{{ $status }}"
                                {{ request('status') == $status ? 'selected' : '' }}>

                                {{ ucwords(str_replace('_', ' ', $status)) }}

                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="col-6 col-lg-2">

                    <label class="ti-filter-label">
                        Courier
                    </label>

                    <select name="courier" class="form-select">

                        <option value="">All Couriers</option>

                        @foreach ($couriers as $courier)

                            <option value="{{ $courier }}"
                                {{ request('courier') == $courier ? 'selected' : '' }}>

                                {{ $courier }}

                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="col-12 col-lg-4">

                    <label class="ti-filter-label">
                        Consignment Status
                    </label>

                    <select name="consignment" class="form-select">

                        <option value="">
                            All Consignments
                        </option>

                        <option value="sent"
                            {{ request('consignment') === 'sent' ? 'selected' : '' }}>

                            Sent to Steadfast

                        </option>

                        <option value="pending"
                            {{ request('consignment') === 'pending' ? 'selected' : '' }}>

                            No Consignment ID

                        </option>

                    </select>

                </div>

                <div class="col-6 col-lg-3">

                    <label class="ti-filter-label">
                        From Date
                    </label>

                    <input type="date"
                           name="from"
                           class="form-control"
                           value="{{ request('from') }}">

                </div>

                <div class="col-6 col-lg-3">

                    <label class="ti-filter-label">
                        To Date
                    </label>

                    <input type="date"
                           name="to"
                           class="form-control"
                           value="{{ request('to') }}">

                </div>

                <div class="col-12 col-lg-6 d-flex align-items-end gap-2">

                    <button type="submit"
                            class="btn btn-primary">

                        <i class="bx bx-search"></i>
                        Search & Filter

                    </button>

                    <a href="{{ route('admin.tiny-invoice.index') }}"
                       class="btn btn-outline-secondary">

                        <i class="bx bx-reset"></i>
                        Reset

                    </a>

                </div>

            </div>

        </form>

    </div>

    {{-- Printer Instructions --}}

    <div class="alert alert-info d-flex align-items-center gap-2 mb-4">

        <i class="bx bx-info-circle fs-4"></i>

        <div>
            Select orders and generate thermal invoices for your
            <strong>X5h-290F Tiny Printer.</strong>

            Generating invoices does not change order status
            or submit orders to a courier.
        </div>

    </div>

    {{-- Order Table --}}

    <div class="ti-card">

        <form method="POST"
              id="bulkInvoiceForm"
              action="{{ route('admin.tiny-invoice.bulk-preview') }}"
              target="_blank">

            @csrf

            <div class="p-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-3">

                <div>

                    <h5 class="mb-1">
                        Order List
                    </h5>

                    <small class="text-muted">

                        {{ number_format($orders->total()) }}
                        matching orders

                    </small>

                </div>

                <div class="d-flex gap-2 flex-wrap">

                    <button type="button"
                            id="clearSelection"
                            class="btn btn-outline-secondary">

                        Clear Selection

                    </button>

                    <button type="submit"
                            id="bulkGenerateButton"
                            class="btn btn-primary"
                            disabled>

                        <i class="bx bx-printer"></i>

                        Generate Selected

                        (<span id="buttonSelectedCount">0</span>)

                    </button>

                </div>

            </div>

            <div class="table-responsive">

                <table class="table ti-table mb-0">

                    <thead>

                        <tr>

                            <th>
                                <input type="checkbox"
                                       id="selectAllOrders"
                                       class="ti-checkbox"
                                       aria-label="Select all visible orders">
                            </th>

                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Products</th>
                            <th>Order Total</th>
                            <th>Status</th>
                            <th>Courier</th>
                            <th>Consignment ID</th>
                            <th>Tracking Code</th>
                            <th>Action</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($orders as $order)

                            @php

                                $consignmentId = trim(
                                    (string) $order->consignmentId
                                );

                                $hasConsignment =
                                    $consignmentId !== '' &&
                                    $consignmentId !== '0';

                                $isSteadfast = strcasecmp(
                                    trim((string) $order->courier_name),
                                    'Steadfast'
                                ) === 0;

                                $statusValue = strtolower(
                                    (string) $order->order_status
                                );

                                $statusClass = 'ti-blue';

                                if (in_array($statusValue, ['delivered', 'complete'])) {
                                    $statusClass = 'ti-green';
                                } elseif (in_array($statusValue, ['pending', 'hold'])) {
                                    $statusClass = 'ti-orange';
                                } elseif (in_array($statusValue, ['cancel', 'cancelled', 'return'])) {
                                    $statusClass = 'bg-danger text-white';
                                }

                            @endphp

                            <tr class="ti-order-row">

                                <td>

                                    <input type="checkbox"
                                           name="ids[]"
                                           value="{{ $order->id }}"
                                           class="ti-checkbox order-checkbox"
                                           aria-label="Select order {{ $order->orderId }}">

                                </td>

                                <td>

                                    <div class="ti-order-id">
                                        {{ $order->orderId }}
                                    </div>

                                    <small class="text-muted">

                                        {{ $order->created_at
                                            ? $order->created_at->format('d M Y')
                                            : 'N/A' }}

                                    </small>

                                </td>

                                <td>

                                    <div class="ti-customer-name">
                                        {{ $order->name }}
                                    </div>

                                    <div>
                                        {{ $order->phone }}
                                    </div>

                                    <div class="ti-address mt-1">
                                        {{ $order->address }}
                                    </div>

                                </td>

                                <td>

                                    <div class="ti-product-list">

                                        @forelse ($order->orderDetails as $detail)

                                            <div class="ti-product-item">

                                                <div class="fw-semibold">

                                                    {{ optional($detail->product)->name
                                                        ?? 'Product not found' }}

                                                </div>

                                                <small class="text-muted">

                                                    Qty: {{ $detail->qty }}

                                                    @if ($detail->color)
                                                        | Color: {{ $detail->color }}
                                                    @endif

                                                    @if ($detail->size)
                                                        | Size: {{ $detail->size }}
                                                    @endif

                                                </small>

                                            </div>

                                        @empty

                                            <span class="text-muted">
                                                No product details
                                            </span>

                                        @endforelse

                                    </div>

                                </td>

                                <td>

                                    <div class="ti-amount">

                                        ৳{{ number_format(
                                            (float) $order->price,
                                            2
                                        ) }}

                                    </div>

                                    <small class="text-muted">

                                        {{ $order->payment_type ?: 'N/A' }}

                                    </small>

                                </td>

                                <td>

                                    <span class="ti-badge {{ $statusClass }}">

                                        {{ \App\Support\OrderStatus::label($order->order_status) }}

                                    </span>

                                </td>

                                <td>

                                    @if ($isSteadfast)

                                        <span class="ti-badge ti-green">
                                            Steadfast
                                        </span>

                                    @else

                                        <span class="ti-badge ti-blue">

                                            {{ $order->courier_name
                                                ?: 'Not Assigned' }}

                                        </span>

                                    @endif

                                </td>

                                <td>

                                    @if ($hasConsignment)

                                        <div class="ti-consignment">

                                            {{ $consignmentId }}

                                        </div>

                                    @else

                                        <span class="ti-badge ti-orange">
                                            Not Available
                                        </span>

                                    @endif

                                </td>

                                <td>

                                    <small class="text-muted">
                                        Not Available
                                    </small>

                                </td>

                                <td>

                                    <a href="{{ route(
                                            'admin.tiny-invoice.preview',
                                            ['id' => $order->id]
                                        ) }}"
                                       class="btn btn-sm btn-outline-primary text-nowrap"
                                       target="_blank"
                                       rel="noopener noreferrer">

                                        <i class="bx bx-printer"></i>
                                        Invoice

                                    </a>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="10" class="ti-empty">

                                    <i class="bx bx-package"
                                       style="font-size:45px;"></i>

                                    <h5 class="mt-3">
                                        No Orders Found
                                    </h5>

                                    <p class="mb-0">
                                        Try changing your search or filters.
                                    </p>

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </form>

        {{-- Pagination --}}

        <div class="p-3 border-top ti-pagination">

            <small class="text-muted">

                Showing {{ $orders->firstItem() ?? 0 }}
                to {{ $orders->lastItem() ?? 0 }}
                of {{ number_format($orders->total()) }} orders

            </small>

            <div>

                {{ $orders->links() }}

            </div>

        </div>

    </div>

    <div class="text-muted text-center mt-4">

        <small>

            {{ $siteName }} Tiny Invoice System |
            Thermal Printer Module

        </small>

    </div>

</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const selectAll = document.getElementById('selectAllOrders');

    const checkboxes = Array.from(
        document.querySelectorAll('.order-checkbox')
    );

    const selectedCount = document.getElementById('selectedCount');

    const buttonCount = document.getElementById(
        'buttonSelectedCount'
    );

    const generateButton = document.getElementById(
        'bulkGenerateButton'
    );

    const clearButton = document.getElementById(
        'clearSelection'
    );

    const bulkForm = document.getElementById(
        'bulkInvoiceForm'
    );

    function updateSelection() {

        const checked = checkboxes.filter(function (checkbox) {
            return checkbox.checked;
        });

        const count = checked.length;

        selectedCount.textContent = count;
        buttonCount.textContent = count;

        generateButton.disabled = count === 0;

        selectAll.disabled = checkboxes.length === 0;

        selectAll.checked =
            checkboxes.length > 0 &&
            count === checkboxes.length;

        selectAll.indeterminate =
            count > 0 &&
            count < checkboxes.length;

        checkboxes.forEach(function (checkbox) {

            const row = checkbox.closest('tr');

            if (row) {
                row.classList.toggle(
                    'ti-selected-row',
                    checkbox.checked
                );
            }

        });

    }

    selectAll.addEventListener('change', function () {

        checkboxes.forEach(function (checkbox) {
            checkbox.checked = selectAll.checked;
        });

        updateSelection();

    });

    checkboxes.forEach(function (checkbox) {

        checkbox.addEventListener(
            'change',
            updateSelection
        );

    });

    clearButton.addEventListener('click', function () {

        checkboxes.forEach(function (checkbox) {
            checkbox.checked = false;
        });

        updateSelection();

    });

    bulkForm.addEventListener('submit', function (event) {

        const count = checkboxes.filter(function (checkbox) {
            return checkbox.checked;
        }).length;

        if (count === 0) {

            event.preventDefault();

            alert('Please select at least one order.');

            return;

        }

        if (count > 50) {

            event.preventDefault();

            alert('You can generate a maximum of 50 invoices at a time.');

        }

    });

    updateSelection();

});
</script>

@endsection
