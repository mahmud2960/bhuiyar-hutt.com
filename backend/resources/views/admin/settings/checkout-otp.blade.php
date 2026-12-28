@extends('admin.master')

@section('content')
    <div class="page-wrapper">
        <div class="page-content">
            <div class="row justify-content-center">
                <div class="col-xl-9">
                    <div class="card border-0 radius-10 overflow-hidden" style="box-shadow: 0 18px 45px rgba(15,23,42,.1);">
                        <div class="card-body p-0">
                            <div class="p-4 text-white" style="background: linear-gradient(135deg,#0f172a,#1d4ed8);">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="d-flex align-items-center justify-content-center rounded-3"
                                         style="width:52px;height:52px;background:rgba(255,255,255,.14);font-size:27px;">
                                        <i class="bx bx-message-square-check"></i>
                                    </div>
                                    <div>
                                        <h4 class="mb-1 text-white">Checkout OTP Verification</h4>
                                        <p class="mb-0 text-white-50">Verify customer phone numbers through BulkSMSBD before placing orders.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="p-4">
                                @if (session('success'))
                                    <div class="alert alert-success"><i class="bx bx-check-circle me-1"></i>{{ session('success') }}</div>
                                @endif

                                @if ($errors->any())
                                    <div class="alert alert-danger">
                                        @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                                    </div>
                                @endif

                                <form action="{{ route('admin.checkout-otp.store') }}" method="POST" autocomplete="off">
                                    @csrf

                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 rounded-3 border p-3 mb-4 bg-light">
                                        <div>
                                            <h6 class="mb-1">Require OTP Before Order</h6>
                                            <p class="text-muted small mb-0">When OFF, checkout works exactly as it does now.</p>
                                        </div>
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input" type="checkbox" role="switch" name="enabled" value="1"
                                                   id="otpEnabled" style="width:3.2rem;height:1.6rem;"
                                                   {{ old('enabled', $enabled) ? 'checked' : '' }}>
                                            <label class="form-check-label fw-bold ms-2" for="otpEnabled" id="otpStatusLabel">
                                                {{ old('enabled', $enabled) ? 'Enabled' : 'Disabled' }}
                                            </label>
                                        </div>
                                    </div>

                                    @if ($maskedApiKey)
                                        <div class="alert alert-info py-2">
                                            <i class="bx bx-lock-alt me-1"></i>
                                            Saved API key: <span class="font-monospace">{{ $maskedApiKey }}</span>
                                        </div>
                                    @endif

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="bulkSmsApiKey" class="form-label fw-bold">BulkSMSBD API Key</label>
                                            <div class="input-group">
                                                <input type="password" name="api_key" id="bulkSmsApiKey" class="form-control"
                                                       placeholder="{{ $maskedApiKey ? 'Leave blank to keep saved key' : 'Enter API key' }}"
                                                       minlength="8" maxlength="500" autocomplete="new-password">
                                                <button class="btn btn-outline-secondary credential-toggle" type="button" data-target="bulkSmsApiKey">
                                                    <i class="bx bx-show"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="bulkSmsSenderId" class="form-label fw-bold">Sender ID</label>
                                            <input type="text" name="sender_id" id="bulkSmsSenderId" class="form-control"
                                                   value="{{ old('sender_id', optional($setting)->sender_id) }}"
                                                   placeholder="Approved BulkSMSBD Sender ID" maxlength="100">
                                        </div>

                                        <div class="col-12">
                                            <label for="otpMessageTemplate" class="form-label fw-bold">OTP Message</label>
                                            <textarea name="message_template" id="otpMessageTemplate" rows="3" class="form-control" maxlength="320" required>{{ old('message_template', optional($setting)->message_template ?: 'Your '.$siteName.' order verification OTP is {otp}. It expires in 5 minutes.') }}</textarea>
                                            <div class="form-text">Keep <code>{otp}</code> in the message. It will be replaced with the 6-digit code.</div>
                                        </div>
                                    </div>

                                    <div class="rounded-3 border bg-light p-3 mt-4">
                                        <div class="row g-3 text-center">
                                            <div class="col-md-4"><strong>6 digits</strong><div class="small text-muted">OTP length</div></div>
                                            <div class="col-md-4"><strong>5 minutes</strong><div class="small text-muted">Expiry time</div></div>
                                            <div class="col-md-4"><strong>60 seconds</strong><div class="small text-muted">Resend wait</div></div>
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-primary px-4 py-2 mt-4">
                                        <i class="bx bx-save me-1"></i> Save OTP Settings
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
<script>
    const otpEnabled = document.getElementById('otpEnabled');
    const otpStatusLabel = document.getElementById('otpStatusLabel');
    otpEnabled.addEventListener('change', function () {
        otpStatusLabel.textContent = otpEnabled.checked ? 'Enabled' : 'Disabled';
    });

    // Use the same public configuration endpoint as checkout so the admin
    // switch always displays the actual status enforced for customer orders.
    fetch('{{ url('/api/checkout/otp-config') }}', {
        headers: { 'Accept': 'application/json' },
        cache: 'no-store'
    })
        .then(function (response) { return response.json(); })
        .then(function (response) {
            if (response && response.success && response.data) {
                otpEnabled.checked = Boolean(response.data.enabled);
                otpStatusLabel.textContent = otpEnabled.checked ? 'Enabled' : 'Disabled';
            }
        })
        .catch(function () {
            // Keep the server-rendered status if the live check is unavailable.
        });

    document.querySelectorAll('.credential-toggle').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.getElementById(button.dataset.target);
            const icon = button.querySelector('i');
            const visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            icon.className = visible ? 'bx bx-show' : 'bx bx-hide';
        });
    });
</script>
@endpush
