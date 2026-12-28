<aside class="summary-card card" aria-label="Order Summary">
    <h3>Order Summary</h3>

    <div class="summary-row" @if($isNeon) hidden @endif>
        <span>Product</span>
        <strong>{{ $product->name }}</strong>
    </div>

    <div class="summary-row" @if($isNeon && $colors->isEmpty()) hidden @endif>
        <span>Selected Color</span>
        <strong id="summaryColor">—</strong>
    </div>

    <div class="summary-row" @if($isNeon && $sizes->isEmpty()) hidden @endif>
        <span>Selected Size</span>
        <strong id="summarySize">—</strong>
    </div>

    <div class="summary-row" @if($isNeon) hidden @endif>
        <span>Quantity</span>
        <strong id="summaryQty">1</strong>
    </div>

    <div class="summary-row" @if($isNeon) hidden @endif>
        <span>Unit Price</span>
        <strong id="summaryUnitPrice">—</strong>
    </div>

    <div class="summary-row">
        <span>{{ $isNeon ? 'পণ্যের মূল্য' : 'Subtotal' }}</span>
        <strong id="summarySubtotal">—</strong>
    </div>

    <div class="summary-row">
        <span>{{ $isNeon ? 'ডেলিভারি চার্জ' : 'Delivery Charge' }}</span>
        <strong id="summaryDelivery">{{ $freeDelivery ? 'ফ্রি (৳০)' : '—' }}</strong>
    </div>

    <div class="summary-row total">
        <span>{{ $isNeon ? ($freeDelivery ? 'মোট' : 'মোট (ডেলিভারি চার্জসহ)') : 'Total' }}</span>
        <strong id="summaryTotal" aria-live="polite">—</strong>
    </div>

    @unless($isNeon)
        <div class="summary-row">
            <span>Payment</span>
            <strong>Cash on Delivery</strong>
        </div>
    @endunless
</aside>
