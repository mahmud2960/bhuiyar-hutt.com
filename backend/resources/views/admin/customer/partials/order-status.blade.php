@php($currentStatus = strtolower(trim((string) $order->order_status)) ?: 'pending')
@php($statusOptions = \App\Support\OrderStatus::editableOptions())
@if ($order->is_deleted)
    <span>{{ \App\Support\OrderStatus::label($currentStatus) }}</span>
@else
    @if (!empty($guidedStatus))
        <div class="order-status-dropdown" data-order-status-dropdown hidden>
            <button type="button" class="order-status-trigger" data-current-status="{{ $currentStatus }}"
                    aria-expanded="false" aria-controls="order-status-options-{{ $order->id }}"
                    aria-label="Change status for order {{ $order->orderId }}: {{ \App\Support\OrderStatus::label($currentStatus) }}">
                <span class="order-status-current">{{ \App\Support\OrderStatus::label($currentStatus) }}</span>
                <span class="order-status-edit">Change <i class="bx bx-chevron-down" aria-hidden="true"></i></span>
            </button>
            <ul id="order-status-options-{{ $order->id }}" class="order-status-options" popover="manual" hidden
                aria-label="New status for order {{ $order->orderId }}">
                @foreach ($statusOptions as $value => $label)
                    <li><button type="button" data-status-option="{{ $value }}" @disabled($currentStatus === $value)>{{ $label }}</button></li>
                @endforeach
            </ul>
        </div>
    @endif
    <select class="form-select form-select-sm order-glass-select order-row-status" aria-label="Status for order {{ $order->orderId }}"
            data-order-status-url="{{ route('admin.orders.status.update', $order, false) }}"
            data-current-status="{{ $currentStatus }}"
            data-hold-url="{{ route('admin.orders.status.reason', [$order, 'hold'], false) }}"
            data-cancel-url="{{ route('admin.orders.status.reason', [$order, 'cancel'], false) }}">
        @unless (isset($statusOptions[$currentStatus]))
            <option value="{{ $currentStatus }}" selected disabled>{{ \App\Support\OrderStatus::label($currentStatus) }}</option>
        @endunless
        @foreach ($statusOptions as $value => $label)
            <option value="{{ $value }}" @if ($currentStatus === $value) selected @endif>{{ $label }}</option>
        @endforeach
    </select>
    @once
        @push('script')
            <form id="admin-order-status-form" method="post" hidden>
                @csrf
                <input name="status" type="hidden">
            </form>
            <script>
                document.addEventListener('change', function (event) {
                    const select = event.target;
                    if (!select.matches('select[data-order-status-url]') || !select.value || select.value === select.dataset.currentStatus) return;
                    const status = select.value;
                    select.value = select.dataset.currentStatus;
                    const reasonUrl = {hold: select.dataset.holdUrl, cancel: select.dataset.cancelUrl}[status];
                    if (reasonUrl) {
                        window.location.assign(reasonUrl);
                        return;
                    }
                    const form = document.getElementById('admin-order-status-form');
                    form.action = select.dataset.orderStatusUrl;
                    form.elements.namedItem('status').value = status;
                    form.submit();
                });
            </script>
        @endpush
    @endonce
@endif
@include('admin.customer.partials.order-meta-purchase', ['order' => $order])
