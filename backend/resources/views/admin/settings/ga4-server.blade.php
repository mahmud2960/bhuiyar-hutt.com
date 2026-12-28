@extends('admin.master')

@section('content')
    <div class="page-wrapper">
        <div class="page-content">
            <div class="row justify-content-center">
                <div class="col-12">
                    <section class="card radius-10" aria-labelledby="ga4-server-title">
                        <div class="card-body p-4">
                            <h4 id="ga4-server-title"><i class="bx bx-line-chart" aria-hidden="true"></i> GA4 Server Tracking</h4>
                            <p class="text-muted">Send Purchase events directly from Laravel to the official Google Analytics Measurement Protocol. Browser GTM and Meta CAPI stay unchanged.</p>

                            @if (session('ga4ServerSuccess'))
                                <div class="alert alert-success" role="status">{{ session('ga4ServerSuccess') }}</div>
                            @endif
                            @error('ga4_server')
                                <div class="alert alert-danger" role="alert">{{ $message }}</div>
                            @enderror
                            @if (!$installed)
                                <div class="alert alert-warning" role="status">Import <code>ga4-server-tracking.sql</code> into the website database before saving.</div>
                            @endif
                            <p class="small {{ $secretSaved ? 'text-success' : 'text-muted' }}" role="status">
                                {{ $secretSaved ? 'API secret configured securely.' : 'No Measurement Protocol API secret configured.' }}
                            </p>
                            <div class="alert {{ $credentialsReady ? 'alert-success' : 'alert-secondary' }}" role="status">
                                <strong>{{ $credentialsReady ? 'Ready' : 'Not ready' }}</strong> —
                                {{ $credentialsReady ? 'New Purchase events can be sent directly to Google without Stape.' : 'Save an enabled Measurement ID and API secret to start server tracking.' }}
                            </div>

                            <form method="POST" action="{{ route('admin.ga4-server.update', [], false) }}" autocomplete="off">
                                @csrf
                                <fieldset @if (!$installed) disabled @endif>
                                    <div class="mb-3">
                                        <label for="ga4MeasurementId" class="form-label fw-bold">GA4 Measurement ID</label>
                                        <input type="text" name="measurement_id" id="ga4MeasurementId"
                                               class="form-control @error('measurement_id') is-invalid @enderror"
                                               maxlength="24" required value="{{ old('measurement_id', $measurementId) }}" placeholder="G-XXXXXXXXXX">
                                        @error('measurement_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="mb-3">
                                        <label for="ga4ApiSecret" class="form-label fw-bold">Measurement Protocol API Secret</label>
                                        <input type="password" name="ga4_api_secret" id="ga4ApiSecret"
                                               class="form-control @error('ga4_api_secret') is-invalid @enderror"
                                               maxlength="128" autocomplete="new-password" @if (!$secretSaved) required @endif>
                                        @error('ga4_api_secret')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <div class="form-text">Leave blank to keep the saved secret for the same Measurement ID.</div>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="ga4_enabled" value="1" id="ga4Enabled"
                                               data-saved-state="{{ $enabled ? 'enabled' : 'disabled' }}"
                                               aria-checked="{{ $enabled ? 'true' : 'false' }}"
                                               {{ $enabled ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold" for="ga4Enabled">Enable server-side GA4 Purchase</label>
                                        <span id="ga4EnabledState" class="badge ms-2 bg-{{ $enabled ? 'success' : 'secondary' }}">
                                            {{ $enabled ? 'Enabled' : 'Disabled' }}
                                        </span>
                                        <div class="form-text">When enabled, each newly created order is sent to GA4 as a server-side Purchase. Turn it off to stop new server Purchase events.</div>
                                    </div>
                                    <button type="submit" class="btn btn-primary"><i class="bx bx-save" aria-hidden="true"></i> Save GA4 Settings</button>
                                </fieldset>
                            </form>
                        </div>
                    </section>

                    @if ($installed)
                        @php
                            $trackingCards = [
                                ['Sent', (int) ($summary['sent'] ?? 0), 'success'],
                                ['Pending', (int) ($summary['pending'] ?? 0), 'warning'],
                                ['Failed', (int) ($summary['failed'] ?? 0), 'danger'],
                                ['Missing Client ID', (int) ($summary['missing_client'] ?? 0), 'secondary'],
                            ];
                        @endphp
                        <div class="row g-3 my-1">
                            @foreach ($trackingCards as [$label, $total, $color])
                                <div class="col-6 col-lg-3">
                                    <div class="card radius-10 h-100"><div class="card-body">
                                        <div class="small text-muted">{{ $label }}</div>
                                        <div class="h3 mb-0 text-{{ $color }}">{{ $total }}</div>
                                    </div></div>
                                </div>
                            @endforeach
                        </div>

                        <section class="card radius-10" aria-labelledby="ga4-events-title">
                            <div class="card-body p-0">
                                <div class="p-4 pb-2">
                                    <h5 id="ga4-events-title" class="mb-1">Server Purchase Events</h5>
                                    <p class="text-muted mb-0">Every server-side Purchase attempt is shown here. Secret and full Google identifiers are never displayed.</p>
                                </div>
                                <div class="table-responsive">
                                    <table class="table align-middle mb-0">
                                        <thead class="table-light"><tr>
                                            <th>Order</th><th>Customer</th><th>Source</th><th>Identity</th>
                                            <th>Status</th><th>Attempts</th><th>Google Response</th><th>Sent At</th><th>Action</th>
                                        </tr></thead>
                                        <tbody>
                                        @forelse ($events as $event)
                                            @php
                                                $statusClass = ['sent' => 'success', 'failed' => 'danger', 'processing' => 'info', 'pending' => 'warning', 'missing_client' => 'secondary'][$event->state] ?? 'secondary';
                                                $responseCode = $event->api_response['http_status'] ?? null;
                                                $phone = (string) optional($event->order)->phone;
                                                $maskedPhone = strlen($phone) >= 7 ? substr($phone, 0, 3) . '****' . substr($phone, -4) : '—';
                                            @endphp
                                            <tr>
                                                <td><strong>{{ optional($event->order)->orderId ?: '#' . $event->order_id }}</strong><br><small class="text-muted">৳{{ number_format((float) optional($event->order)->price, 2) }}</small></td>
                                                <td>{{ optional($event->order)->name ?: '—' }}<br><small class="text-muted">{{ $maskedPhone }}</small></td>
                                                <td><code>{{ $event->source_path }}</code></td>
                                                <td>
                                                    <span class="badge {{ $event->client_id ? 'bg-success' : 'bg-secondary' }}">Client {{ $event->client_id ? 'captured' : 'missing' }}</span>
                                                    <span class="badge {{ $event->session_id ? 'bg-success' : 'bg-light text-dark' }}">Session {{ $event->session_id ? 'captured' : 'missing' }}</span>
                                                </td>
                                                <td><span class="badge bg-{{ $statusClass }}">{{ ucwords(str_replace('_', ' ', $event->state)) }}</span></td>
                                                <td>{{ $event->attempts }}</td>
                                                <td>{{ $responseCode ? 'HTTP ' . $responseCode : ($event->api_response['error'] ?? '—') }}</td>
                                                <td>
                                                    @if ($event->sent_at)
                                                        {{ \Illuminate\Support\Carbon::createFromTimestamp($event->sent_at, config('app.timezone'))->format('d M Y, H:i') }}
                                                    @else — @endif
                                                </td>
                                                <td>
                                                    @if (in_array($event->state, ['failed', 'pending'], true) && $event->client_id)
                                                        <form method="POST" action="{{ route('admin.ga4-server.retry', $event->order_id, false) }}">
                                                            @csrf
                                                            <button class="btn btn-sm btn-outline-primary" type="submit" onclick="return confirm('Retry this GA4 Purchase?')">Retry</button>
                                                        </form>
                                                    @else — @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="9" class="text-center text-muted py-4">No server Purchase event has been recorded yet.</td></tr>
                                        @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                @if ($events && $events->hasPages())
                                    <div class="p-3">{{ $events->links() }}</div>
                                @endif
                            </div>
                        </section>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        (() => {
            const toggle = document.getElementById('ga4Enabled');
            const state = document.getElementById('ga4EnabledState');
            if (!toggle || !state) return;

            const syncState = () => {
                toggle.setAttribute('aria-checked', toggle.checked ? 'true' : 'false');
                state.textContent = toggle.checked ? 'Enabled' : 'Disabled';
                state.classList.toggle('bg-success', toggle.checked);
                state.classList.toggle('bg-secondary', !toggle.checked);
            };

            toggle.addEventListener('change', syncState);
            syncState();
        })();
    </script>
@endpush
