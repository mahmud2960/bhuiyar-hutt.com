@extends('admin.master')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <a href="{{ route('admin.incomplete-orders.index') }}" class="btn btn-outline-secondary"><i class="bx bx-arrow-back"></i> Back</a>
            <div>
                <h4 class="mb-0">Review Incomplete Order</h4>
                <small class="text-muted">The final price and stock will be recalculated from the current product data.</small>
            </div>
        </div>

        @if(session('incomplete_error'))
            <div class="alert alert-danger">{{ session('incomplete_error') }}</div>
        @endif

        @if($incompleteOrder->status !== 'active')
            <div class="alert alert-info">This record is {{ $incompleteOrder->status }} and cannot create another order.</div>
        @endif

        <form method="POST" action="{{ route('admin.incomplete-orders.convert', $incompleteOrder) }}">
            @csrf
            <div class="row g-3">
                <div class="col-12 col-xl-5">
                    <div class="card radius-10 h-100">
                        <div class="card-body">
                            <h5 class="mb-3">Customer Details</h5>
                            <div class="mb-3">
                                <label for="draft-name" class="form-label fw-bold">Customer Name *</label>
                                <input id="draft-name" name="customer_name" value="{{ old('customer_name', $incompleteOrder->name) }}" class="form-control @error('customer_name') is-invalid @enderror" maxlength="255" required>
                                @error('customer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="draft-phone" class="form-label fw-bold">Phone Number *</label>
                                <input id="draft-phone" name="customer_phone" value="{{ old('customer_phone', $incompleteOrder->phone) }}" class="form-control @error('customer_phone') is-invalid @enderror" maxlength="11" pattern="01[3-9][0-9]{8}" required>
                                @error('customer_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="draft-address" class="form-label fw-bold">Full Address *</label>
                                <textarea id="draft-address" name="customer_address" rows="5" maxlength="2000" class="form-control @error('customer_address') is-invalid @enderror" required>{{ old('customer_address', $incompleteOrder->address) }}</textarea>
                                @error('customer_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div>
                                <label for="draft-delivery" class="form-label fw-bold">Delivery Area *</label>
                                <select id="draft-delivery" name="delivery_area" class="form-select @error('delivery_area') is-invalid @enderror" required>
                                    <option value="60" @if((string)old('delivery_area', $incompleteOrder->delivery_area ?: 60) === '60') selected @endif>Inside Dhaka — ৳60</option>
                                    <option value="120" @if((string)old('delivery_area', $incompleteOrder->delivery_area) === '120') selected @endif>Outside Dhaka — ৳120</option>
                                </select>
                                @if($incompleteOrder->landingPage && $incompleteOrder->landingPage->hasFreeDelivery())
                                    <div class="form-text text-success">This landing page has free delivery; the created order will use ৳0.</div>
                                @endif
                                @error('delivery_area')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-xl-7">
                    <div class="card radius-10 h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                <div>
                                    <h5 class="mb-1">Products</h5>
                                    <div class="small text-muted">Source: {{ $incompleteOrder->source === 'landing_page' ? 'Landing Page' : 'Website Checkout' }}</div>
                                </div>
                                <span class="badge bg-warning text-dark">Incomplete</span>
                            </div>

                            @forelse($incompleteOrder->items ?? [] as $index => $item)
                                <div class="border rounded p-3 mb-3 d-flex gap-3 align-items-center">
                                    @if(!empty($item['product_image']))
                                        <img src="{{ $item['product_image'] }}" alt="" width="72" height="72" class="rounded border" style="object-fit:cover">
                                    @endif
                                    <div class="flex-grow-1">
                                        <div class="fw-bold">{{ $item['product_name'] ?? ('Product #'.($item['product_id'] ?? '')) }}</div>
                                        <div class="small text-muted mt-1">
                                            @if(!empty($item['color'])) Color: {{ $item['color'] }} @endif
                                            @if(!empty($item['size'])) <span class="ms-2">Size: {{ $item['size'] }}</span> @endif
                                        </div>
                                    </div>
                                    <div style="width:100px">
                                        <label class="form-label small fw-bold" for="draft-qty-{{ $index }}">Quantity</label>
                                        <input id="draft-qty-{{ $index }}" type="number" name="quantities[{{ $index }}]" value="{{ old('quantities.'.$index, $item['qty'] ?? 1) }}" min="1" max="100" class="form-control @error('quantities.'.$index) is-invalid @enderror" required>
                                    </div>
                                </div>
                            @empty
                                <div class="alert alert-danger">No product was captured for this record.</div>
                            @endforelse

                            <dl class="row mb-0 border-top pt-3">
                                <dt class="col-5">Captured total</dt>
                                <dd class="col-7 text-end fw-bold">{{ $incompleteOrder->estimated_total !== null ? '৳'.number_format($incompleteOrder->estimated_total, 2) : '—' }}</dd>
                                <dt class="col-5">Last activity</dt>
                                <dd class="col-7 text-end">{{ optional($incompleteOrder->last_activity_at)->format('d M Y, h:i A') ?: '—' }}</dd>
                            </dl>

                            @if($incompleteOrder->status === 'active' && count($incompleteOrder->items ?? []))
                                <button type="submit" class="btn btn-success w-100 mt-4 py-2" onclick="return confirm('Create a real order from this incomplete checkout?');">
                                    <i class="bx bx-check-circle"></i> Create Order Now
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
