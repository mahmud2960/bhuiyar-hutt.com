@php
    $ga4Record = $order->relationLoaded('ga4Purchase') ? $order->getRelation('ga4Purchase') : null;
    $ga4State = $ga4Record?->state ?: 'not_recorded';
    $ga4Labels = [
        'sent' => 'Sent', 'failed' => 'Failed', 'processing' => 'Processing',
        'pending' => 'Pending', 'missing_client' => 'Missing Client ID', 'not_recorded' => 'Not Recorded',
    ];
    $ga4Styles = [
        'sent' => 'bg-success', 'failed' => 'bg-danger', 'processing' => 'bg-info text-dark',
        'pending' => 'bg-warning text-dark', 'missing_client' => 'bg-secondary', 'not_recorded' => 'bg-light text-dark',
    ];
@endphp
<div class="d-flex align-items-center justify-content-between gap-1" title="Full details are available in GA4 Server Tracking settings.">
    <small class="text-muted">GA4</small>
    <span class="badge {{ $ga4Styles[$ga4State] ?? 'bg-secondary' }}">{{ $ga4Labels[$ga4State] ?? ucfirst($ga4State) }}</span>
</div>
