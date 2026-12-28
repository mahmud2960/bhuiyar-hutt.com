@extends('admin.master')

@section('content')
    <div class="page-wrapper">
        <div class="page-content">
            <div class="card radius-10">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex align-items-start gap-3 mb-4">
                        <span class="btn btn-primary rounded-circle" aria-hidden="true"><i class="bx bx-message-square-detail me-0"></i></span>
                        <div>
                            <h4 class="mb-1">Order Confirmation SMS</h4>
                            <p class="text-muted mb-0">Send customers their order ID, cash-on-delivery total, and tracking link after a successful online order.</p>
                        </div>
                    </div>

                    @if (session('success'))
                        <div class="alert alert-success" role="status">{{ session('success') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @unless ($installed)
                        <div class="alert alert-warning" role="alert">Import <code>order-sms-settings.sql</code> before saving.</div>
                    @endunless

                    <div class="alert alert-{{ $credentialsReady ? 'info' : 'warning' }}">
                        {{ $credentialsReady ? 'BulkSMSBD credentials are saved.' : 'Save the BulkSMSBD API key and Sender ID before turning this on.' }}
                        Manage them in <a class="alert-link" href="{{ route('admin.checkout-otp') }}">Checkout OTP</a>.
                        Checkout OTP can stay off while order SMS is on.
                    </div>

                    <form method="POST" action="{{ route('admin.order-confirmation-sms.update') }}">
                        @csrf
                        @php
                            $enabledValue = optional($orderSmsSetting)->enabled;
                            $savedTemplate = optional($orderSmsSetting)->message_template ?? \App\Models\OrderSmsSetting::defaultTemplate();
                            $template = old('message_template', $savedTemplate);
                        @endphp
                        <fieldset @unless ($installed) disabled @endunless>
                            <div class="border rounded p-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                                <div>
                                    <label class="fw-bold" for="order-sms-enabled">Send Order Confirmation SMS</label>
                                    <div class="small text-muted">Applies to website and landing-page orders. Turning this off does not affect OTP.</div>
                                </div>
                                <select class="form-select w-auto" id="order-sms-enabled" name="enabled">
                                    <option value="0" {{ $enabledValue ? '' : 'selected' }}>Off</option>
                                    <option value="1" {{ $enabledValue ? 'selected' : '' }}>On</option>
                                </select>
                            </div>

                            <label class="form-label fw-bold" for="order-sms-template">SMS Template</label>
                            <textarea class="form-control" name="message_template" id="order-sms-template" rows="4" maxlength="320" required
                                aria-describedby="order-sms-placeholders">{{ is_string($template) ? $template : $savedTemplate }}</textarea>
                            <div class="form-text" id="order-sms-placeholders">
                                Keep <code>{order_id}</code> for the order number, <code>{cod_amount}</code> for the amount due including delivery,
                                and <code>{tracking_link}</code> for a private link to view that order without re-entering the phone number. The link expires after 30 days.
                            </div>

                            <button type="submit" class="btn btn-primary mt-4"><i class="bx bx-save me-1"></i>Save SMS Settings</button>
                        </fieldset>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
