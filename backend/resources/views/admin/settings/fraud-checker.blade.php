@extends('admin.master')

@section('content')
    <div class="page-wrapper">
        <div class="page-content">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card radius-10 mb-0">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center mb-4">
                                <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center me-3"
                                     style="width: 48px; height: 48px; font-size: 25px;">
                                    <i class="bx bx-shield-quarter"></i>
                                </div>
                                <div>
                                    <h4 class="mb-1">Fraud Checker</h4>
                                    <p class="text-muted mb-0">Save the API key used on the All Orders page.</p>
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

                            @if ($maskedKey)
                                <div class="alert alert-info d-flex align-items-center">
                                    <i class="bx bx-check-circle fs-4 me-2"></i>
                                    <div>
                                        <strong>API key is configured</strong><br>
                                        <span class="font-monospace">{{ $maskedKey }}</span>
                                    </div>
                                </div>
                            @else
                                <div class="alert alert-warning">
                                    No API key is configured yet. Fraud checking will remain unavailable until you save one.
                                </div>
                            @endif

                            <form action="{{ route('admin.fraud-checker.store') }}" method="POST" autocomplete="off">
                                @csrf
                                <div class="mb-3">
                                    <label for="fraudCheckerApiKey" class="form-label fw-bold">API Key</label>
                                    <div class="input-group">
                                        <input
                                            type="password"
                                            name="api_key"
                                            id="fraudCheckerApiKey"
                                            class="form-control @error('api_key') is-invalid @enderror"
                                            placeholder="Enter your Fraud Checker API key"
                                            minlength="8"
                                            maxlength="500"
                                            required
                                            autocomplete="new-password"
                                        >
                                        <button class="btn btn-outline-secondary" type="button" id="toggleFraudCheckerKey">
                                            <i class="bx bx-show" id="toggleFraudCheckerKeyIcon"></i>
                                            <span class="visually-hidden">Show or hide API key</span>
                                        </button>
                                    </div>
                                    <div class="form-text">
                                        For security, the saved key is encrypted and cannot be displayed again. Enter a new key here to replace it.
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-success">
                                    <i class="bx bx-save me-1"></i> Save API Key
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        (function () {
            const input = document.getElementById('fraudCheckerApiKey');
            const button = document.getElementById('toggleFraudCheckerKey');
            const icon = document.getElementById('toggleFraudCheckerKeyIcon');

            button.addEventListener('click', function () {
                const showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                icon.className = showing ? 'bx bx-show' : 'bx bx-hide';
            });
        })();
    </script>
@endpush
