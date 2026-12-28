@extends('admin.master')

@section('content')
    <div class="page-wrapper">
        <div class="page-content">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card radius-10 mb-0">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center mb-4">
                                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center me-3"
                                     style="width: 48px; height: 48px; font-size: 25px;">
                                    <i class="bx bx-package"></i>
                                </div>
                                <div>
                                    <h4 class="mb-1">Steadfast API</h4>
                                    <p class="text-muted mb-0">Configure the credentials used to send orders to Steadfast.</p>
                                </div>
                            </div>

                            @if (session('success'))
                                <div class="alert alert-success">{{ session('success') }}</div>
                            @endif

                            @if ($errors->any())
                                <div class="alert alert-danger">
                                    @foreach ($errors->all() as $error)
                                        <div>{{ $error }}</div>
                                    @endforeach
                                </div>
                            @endif

                            @if ($maskedApiKey && $maskedSecretKey)
                                <div class="alert alert-info">
                                    <div class="d-flex align-items-center mb-1">
                                        <i class="bx bx-check-circle fs-4 me-2"></i>
                                        <strong>Steadfast credentials are configured</strong>
                                    </div>
                                    <div class="small font-monospace">API Key: {{ $maskedApiKey }}</div>
                                    <div class="small font-monospace">Secret Key: {{ $maskedSecretKey }}</div>
                                </div>
                            @else
                                <div class="alert alert-warning">
                                    Steadfast credentials are not configured yet. Enter both keys below.
                                </div>
                            @endif

                            <form action="{{ route('admin.steadfast.store') }}" method="POST" autocomplete="off">
                                @csrf
                                <div class="mb-3">
                                    <label for="steadfastApiKey" class="form-label fw-bold">API Key</label>
                                    <div class="input-group">
                                        <input type="password" name="api_key" id="steadfastApiKey"
                                               class="form-control @error('api_key') is-invalid @enderror"
                                               placeholder="Enter Steadfast API key" minlength="8" maxlength="500"
                                               required autocomplete="new-password">
                                        <button class="btn btn-outline-secondary credential-toggle" type="button"
                                                data-target="steadfastApiKey" aria-label="Show or hide API key">
                                            <i class="bx bx-show"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="steadfastSecretKey" class="form-label fw-bold">Secret Key</label>
                                    <div class="input-group">
                                        <input type="password" name="secret_key" id="steadfastSecretKey"
                                               class="form-control @error('secret_key') is-invalid @enderror"
                                               placeholder="Enter Steadfast Secret key" minlength="8" maxlength="500"
                                               required autocomplete="new-password">
                                        <button class="btn btn-outline-secondary credential-toggle" type="button"
                                                data-target="steadfastSecretKey" aria-label="Show or hide Secret key">
                                            <i class="bx bx-show"></i>
                                        </button>
                                    </div>
                                </div>

                                <p class="small text-muted">
                                    Both credentials are encrypted before storage. Enter both values whenever you replace the credentials.
                                </p>

                                <button type="submit" class="btn btn-success">
                                    <i class="bx bx-save me-1"></i> Save Steadfast Credentials
                                </button>
                            </form>
                            <div class="border rounded p-3 mt-4">
                                <h5>Automatic Delivery Updates</h5>
                                <p class="text-muted mb-2">Register this callback with Steadfast. Set the same private Bearer token there and in the hosting <code>STEADFAST_BEARER_TOKEN</code> setting.</p>
                                <p class="mb-2 text-break"><code>{{ route('webhooks.steadfast.order-status') }}</code></p>
                                <span class="badge {{ strlen((string) config('services.steadfast.webhook_token')) >= 32 ? 'bg-success' : 'bg-secondary' }}">
                                    {{ strlen((string) config('services.steadfast.webhook_token')) >= 32 ? 'Webhook token configured' : 'Webhook token not configured' }}
                                </span>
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
        document.querySelectorAll('.credential-toggle').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = document.getElementById(button.dataset.target);
                const icon = button.querySelector('i');
                const showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                icon.className = showing ? 'bx bx-show' : 'bx bx-hide';
            });
        });
    </script>
@endpush
