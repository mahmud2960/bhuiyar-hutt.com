<button
    type="button"
    class="btn btn-sm btn-warning fraud-check-btn"
    data-url="{{ route('orders.fraud-check', $order, false) }}"
    data-phone="{{ $order->phone }}" @if (blank($order->phone)) disabled @endif
>
    <i class="bx bx-shield-quarter" aria-hidden="true"></i> Fraud Check
</button>
