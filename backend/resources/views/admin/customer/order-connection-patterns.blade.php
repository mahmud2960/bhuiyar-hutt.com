@php
    $ipPattern = $entry->ip === null ? null : $ipPatterns->get($entry->ip);
    $devicePattern = $entry->device_id === null ? null : $devicePatterns->get($entry->device_id);
@endphp
<div class="d-flex flex-column align-items-start gap-1 small">
    @if (($ipPattern->order_count ?? 0) > 1)
        <a class="text-nowrap" href="{{ route('admin.order-ip-logs', ['q' => $entry->ip]) }}">Same IP: {{ $ipPattern->order_count }} orders</a>
    @endif
    @if (($ipPattern->device_count ?? 0) > 1)
        <span class="badge bg-warning text-dark">Same IP: {{ $ipPattern->device_count }} different browsers</span>
    @endif
    @if ($entry->device_id !== null)
        <a class="text-nowrap" href="{{ route('admin.order-ip-logs', ['tab' => 'devices', 'device' => $entry->device_id]) }}"
           aria-label="IP history for browser ending in {{ substr($entry->device_id, -8) }}">
            @if (($devicePattern->order_count ?? 0) > 1)
                Same browser: {{ $devicePattern->order_count }} orders
            @else
                Browser history
            @endif
            <code>…{{ substr($entry->device_id, -8) }}</code>
        </a>
    @else
        <span class="text-muted">No Browser ID logged</span>
    @endif
    @if (($devicePattern->ip_count ?? 0) > 1)
        <span class="badge bg-info text-dark">Same browser: {{ $devicePattern->ip_count }} different IPs</span>
    @endif
</div>
