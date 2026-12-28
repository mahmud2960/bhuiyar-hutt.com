@php
    $metaRecord = $order->relationLoaded('metaPurchase') ? $order->getRelation('metaPurchase') : null;
    [$metaStatus, $metaReason, $metaCanSend] = \App\Services\MetaPurchaseSender::state($order, $metaRecord, $orderMetaCredentialsReady ?? null);
    $metaAdmin = request()->attributes->get('verified_admin')?->name === 'admin';
    $metaFeedback = session('orderMetaFeedback');
    $metaStyle = ['Sent Successfully' => 'bg-success', 'Processing' => 'bg-info text-dark', 'Failed' => 'bg-danger', 'Blocked' => 'bg-secondary'];
@endphp
<div class="mt-2 d-grid gap-1" style="min-width: 8rem; max-width: 13rem">
    <small class="text-muted">Meta Tracking Status</small>
    <span class="badge justify-self-start {{ $metaStyle[$metaStatus] ?? 'bg-light text-dark' }}">{{ $metaStatus }}</span>
    @if (($metaFeedback['orderId'] ?? null) === (int) $order->id)
        <small role="status" class="text-wrap {{ $metaFeedback['success'] ? 'text-success' : 'text-danger' }}">{{ $metaFeedback['message'] }}</small>
    @endif
    @if ($metaReason)
        <small class="text-muted text-wrap">{{ $metaReason }}</small>
    @endif
    @if ($metaRecord?->sent_at)
        <small><time datetime="{{ gmdate('c', $metaRecord->sent_at) }}">{{ \Illuminate\Support\Carbon::createFromTimestamp($metaRecord->sent_at, config('app.timezone'))->format('d M Y, H:i T') }}</time></small>
    @endif
    @include('admin.customer.partials.order-ga4-purchase', ['order' => $order])
    <button type="submit" form="order-meta-action-form" formaction="{{ route('admin.orders.meta.send', $order, false) }}"
            class="btn btn-sm btn-outline-primary" @if (!$metaCanSend || !$metaAdmin) disabled @endif
            onclick="return confirm('Have you verified that this is a genuine order? Confirm to send its Purchase event to Meta.')">
        {{ $metaStatus === 'Failed' && $metaCanSend ? 'Retry Send to Meta' : 'Send to Meta' }}
    </button>
    @if ($metaAdmin && $metaRecord && !in_array($metaStatus, ['Processing', 'Sent Successfully'], true))
        <button type="submit" form="order-meta-action-form" formaction="{{ route('admin.orders.meta.block', $order, false) }}"
                name="blocked" value="{{ $metaRecord->blocked_by ? '0' : '1' }}" class="btn btn-sm btn-outline-secondary"
                onclick="return confirm('Change the Meta block for this order?')">
            {{ $metaRecord->blocked_by ? 'Remove Meta Block' : 'Mark Fake / Block Meta' }}
        </button>
    @endif
</div>
@once
    @push('script')
        <form id="order-meta-action-form" method="post" hidden>@csrf</form>
    @endpush
@endonce
